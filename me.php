<?php

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

session_start();

if ($_SERVER["REQUEST_METHOD"] !== "GET") {

    http_response_code(405);
    header("Allow: GET");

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

    $sql = "SELECT customer_id, full_name,
                   phone_number, created_at
            FROM customers
            WHERE customer_id = ?";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([$_SESSION["customer_id"]]);

    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {

        $_SESSION = [];
        session_destroy();

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Customer not found"
        ]);

        exit;
    }

    http_response_code(200);

    echo json_encode([
        "success" => true,
        "data" => $customer
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database operation failed"
    ]);
}