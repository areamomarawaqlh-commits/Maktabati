<?php

header("Content-Type: application/json; charset=utf-8");

session_start();

// HTTP Method Validation

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);
    header("Allow: POST");

    echo json_encode([
        "success" => false,
        "message" => "Method not allowed"
    ]);

    exit;
}

// Content Type Validation

$contentType = explode(
    ";",
    $_SERVER["CONTENT_TYPE"] ?? ""
)[0];

if (strtolower(trim($contentType)) !== "application/json") {

    http_response_code(415);

    echo json_encode([
        "success" => false,
        "message" => "JSON required"
    ]);

    exit;
}

// Read JSON Data

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid JSON"
    ]);

    exit;
}

$phone = $data["phone_number"] ?? "";
$password = $data["password"] ?? "";

// Input Validation

if (
    !is_string($phone) ||
    !preg_match('/^07[789][0-9]{7}$/D', $phone) ||
    !is_string($password) ||
    strlen($password) < 8 ||
    strlen($password) > 72 ||
    strpos($password, "\0") !== false
) {

    http_response_code(422);

    echo json_encode([
        "success" => false,
        "message" => "Invalid login data"
    ]);

    exit;
}

try {

    require_once __DIR__ . "/../config/database.php";

    // Find Customer

    $sql = "SELECT customer_id, full_name,
                   phone_number, password_hash
            FROM customers
            WHERE phone_number = ?";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([$phone]);

    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verify Password

    if (!$customer ||
        !password_verify($password, $customer["password_hash"])) {

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Invalid phone number or password"
        ]);

        exit;
    }

    // Create Customer Session

    session_regenerate_id(true);

    $_SESSION = [];

    $_SESSION["customer_id"] = (int) $customer["customer_id"];
    $_SESSION["role"] = "customer";

    http_response_code(200);

    echo json_encode([
        "success" => true,
        "message" => "Login successful",
        "data" => [
            "customer_id" => (int) $customer["customer_id"],
            "full_name" => $customer["full_name"],
            "phone_number" => $customer["phone_number"],
            "role" => "customer"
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