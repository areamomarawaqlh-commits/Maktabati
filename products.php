
<?php

header("Content-Type: application/json; charset=utf-8");

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    header("Allow: GET");

    echo json_encode([
        "success" => false,
        "message" => "Method not allowed"
    ]);
    exit;
}

try {
    require_once __DIR__ . "/../config/database.php";

    if (isset($_GET["product_id"])) {

        $product_id = filter_var(
            $_GET["product_id"],
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        if ($product_id === false) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "Invalid product ID"
            ]);
            exit;
        }

        $sql = "SELECT * FROM products
                WHERE product_id = ?
                AND is_active = 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            http_response_code(404);

            echo json_encode([
                "success" => false,
                "message" => "Product not found"
            ]);
            exit;
        }

        echo json_encode([
            "success" => true,
            "data" => [
                "product" => $product
            ]
        ], JSON_UNESCAPED_UNICODE);

    } else {

        $search = trim($_GET["search"] ?? "");

        if ($search !== "") {

            $sql = "SELECT * FROM products
                    WHERE is_active = 1
                    AND product_name LIKE ?";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(["%" . $search . "%"]);

        } else {

            $sql = "SELECT * FROM products
                    WHERE is_active = 1";

            $stmt = $pdo->query($sql);
        }

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "success" => true,
            "data" => [
                "products" => $products
            ]
        ], JSON_UNESCAPED_UNICODE);
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Failed to retrieve products"
    ]);
}
