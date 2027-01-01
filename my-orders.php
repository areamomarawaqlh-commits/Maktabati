
<?php

header("Content-Type: application/json; charset=utf-8");

session_start();

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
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

try {
    require_once __DIR__ . "/../config/database.php";

    $customer_id = (int) $_SESSION["customer_id"];

    $sql = "SELECT order_id, customer_id, order_date,
                   status, subtotal_jod, discount_jod,
                   final_total_jod, paid_at, completed_at
            FROM orders
            WHERE customer_id = ?
            ORDER BY order_date DESC, order_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$customer_id]);

    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $itemSql = "SELECT oi.order_item_id, oi.product_id,
                       p.product_name, oi.quantity,
                       oi.unit_price_jod, oi.line_total_jod
                FROM order_items oi
                JOIN products p
                ON oi.product_id = p.product_id
                WHERE oi.order_id = ?";

    $itemStmt = $pdo->prepare($itemSql);

    foreach ($orders as &$order) {
        $itemStmt->execute([$order["order_id"]]);

        $order["items"] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    unset($order);

    http_response_code(200);

    echo json_encode([
        "success" => true,
        "data" => [
            "orders" => $orders
        ]
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database operation failed"
    ]);
}
