
<?php

header("Content-Type: application/json; charset=utf-8");

session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Method not allowed"
    ]);

    exit;
}

if (
    !isset($_SESSION["customer_id"]) ||
    ($_SESSION["role"] ?? "") !== "customer"
) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Customer login required"
    ]);

    exit;
}

$customer_id = (int) $_SESSION["customer_id"];

$contentType = explode(";", $_SERVER["CONTENT_TYPE"] ?? "")[0];

if (strtolower(trim($contentType)) !== "application/json") {
    http_response_code(415);
    echo json_encode([
        "success" => false,
        "message" => "JSON required"
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid JSON"
    ]);
    exit;
}

$items = $data["items"] ?? null;
$reward_id = $data["reward_id"] ?? null;

if (
    !is_array($items) ||
    count($items) < 1 ||
    count($items) > 30 ||
    ($reward_id !== null && (!is_int($reward_id) || $reward_id < 1))
) {
    http_response_code(422);
    echo json_encode([
        "success" => false,
        "message" => "Invalid order data"
    ]);
    exit;
}

$quantities = [];

foreach ($items as $item) {
    if (
        !is_array($item) ||
        !isset($item["product_id"], $item["quantity"]) ||
        !is_int($item["product_id"]) ||
        $item["product_id"] < 1 ||
        !is_int($item["quantity"]) ||
        $item["quantity"] < 1 ||
        $item["quantity"] > 1000 ||
        isset($quantities[$item["product_id"]])
    ) {
        http_response_code(422);
        echo json_encode([
            "success" => false,
            "message" => "Invalid order items"
        ]);
        exit;
    }

    $quantities[$item["product_id"]] = $item["quantity"];
}

ksort($quantities);

try {
    require_once __DIR__ . "/../config/database.php";

    $pdo->beginTransaction();

    $findProduct = $pdo->prepare(
        "SELECT price_jod, stock_quantity
         FROM products
         WHERE product_id = ? AND is_active = 1
         FOR UPDATE"
    );

    $subtractStock = $pdo->prepare(
        "UPDATE products
         SET stock_quantity = stock_quantity - ?
         WHERE product_id = ? AND stock_quantity >= ?"
    );

    $orderLines = [];
    $subtotalCents = 0;

    foreach ($quantities as $productId => $quantity) {
        $findProduct->execute([$productId]);
        $product = $findProduct->fetch(PDO::FETCH_ASSOC);
        $findProduct->closeCursor();

        if (
            !$product ||
            (int) $product["stock_quantity"] < $quantity
        ) {
            throw new DomainException(
                "Product unavailable or insufficient stock"
            );
        }

        $priceCents = (int) round(
            (float) $product["price_jod"] * 100
        );

        $lineCents = $priceCents * $quantity;
        $subtotalCents += $lineCents;

        if ($subtotalCents > 999999999) {
            throw new DomainException("Order total is too large");
        }

        $orderLines[] = [
            $productId,
            $quantity,
            $priceCents,
            $lineCents
        ];
    }

    $discountCents = 0;

    if ($reward_id !== null) {
        $findReward = $pdo->prepare(
            "SELECT reward_id FROM rewards
             WHERE reward_id = ?
             AND customer_id = ?
             AND status = 'available'
             AND redeemed_order_id IS NULL
             FOR UPDATE"
        );

        $findReward->execute([$reward_id, $customer_id]);
        $reward = $findReward->fetch(PDO::FETCH_ASSOC);
        $findReward->closeCursor();

        if (!$reward) {
            throw new DomainException("Reward not available");
        }

        $discountCents = min(
            (int) round($subtotalCents * 0.10),
            200
        );
    }

    $totalCents = $subtotalCents - $discountCents;

    $newOrder = $pdo->prepare(
        "INSERT INTO orders
         (customer_id, order_date, status,
          subtotal_jod, discount_jod, final_total_jod,
          paid_at, completed_at)
         VALUES (?, NOW(), 'pending', ?, ?, ?, NULL, NULL)"
    );

    $newOrder->execute([
        $customer_id,
        number_format($subtotalCents / 100, 2, '.', ''),
        number_format($discountCents / 100, 2, '.', ''),
        number_format($totalCents / 100, 2, '.', '')
    ]);

    $order_id = (int) $pdo->lastInsertId();

    $newItem = $pdo->prepare(
        "INSERT INTO order_items
         (order_id, product_id, quantity,
          unit_price_jod, line_total_jod)
         VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($orderLines as $line) {
        $newItem->execute([
            $order_id,
            $line[0],
            $line[1],
            number_format($line[2] / 100, 2, '.', ''),
            number_format($line[3] / 100, 2, '.', '')
        ]);

        $subtractStock->execute([
            $line[1],
            $line[0],
            $line[1]
        ]);

        if ($subtractStock->rowCount() !== 1) {
            throw new DomainException("Insufficient stock");
        }
    }

    if ($reward_id !== null) {
        $useReward = $pdo->prepare(
            "UPDATE rewards
             SET status = 'redeemed',
                 redeemed_order_id = ?
             WHERE reward_id = ?
             AND customer_id = ?
             AND status = 'available'
             AND redeemed_order_id IS NULL"
        );

        $useReward->execute([
            $order_id,
            $reward_id,
            $customer_id
        ]);

        if ($useReward->rowCount() !== 1) {
            throw new DomainException("Reward not available");
        }
    }

    $pdo->commit();

    http_response_code(201);

    echo json_encode([
        "success" => true,
        "message" => "Order created successfully",
        "data" => [
            "order_id" => $order_id,
            "subtotal_jod" => number_format(
                $subtotalCents / 100, 2, '.', ''
            ),
            "discount_jod" => number_format(
                $discountCents / 100, 2, '.', ''
            ),
            "final_total_jod" => number_format(
                $totalCents / 100, 2, '.', ''
            ),
            "status" => "pending"
        ]
    ]);

} catch (DomainException $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(422);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database operation failed"
    ]);
}
