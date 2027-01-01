<?php

header("Content-Type: application/json; charset=utf-8");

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

$fullName = $data["full_name"] ?? "";
$phone = $data["phone_number"] ?? "";
$password = $data["password"] ?? "";

// Input Validation

if (
    !is_string($fullName) ||
    trim($fullName) === "" ||
    mb_strlen(trim($fullName)) > 120 ||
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
        "message" => "Invalid registration data"
    ]);

    exit;
}

try {

    require_once __DIR__ . "/../config/database.php";

    // Check Existing Phone Number

    $stmt = $pdo->prepare(
        "SELECT customer_id
         FROM customers
         WHERE phone_number = ?"
    );

    $stmt->execute([$phone]);

    if ($stmt->fetch()) {

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "Phone number already registered"
        ]);

        exit;
    }

    // Password Hashing

    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Create Customer

    $sql = "INSERT INTO customers
            (full_name, phone_number, password_hash)
            VALUES (?, ?, ?)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        trim($fullName),
        $phone,
        $passwordHash
    ]);

    http_response_code(201);

    echo json_encode([
        "success" => true,
        "message" => "Customer registered successfully",
        "customer_id" => (int) $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {

    if (($e->errorInfo[1] ?? null) == 1062) {

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "Phone number already registered"
        ]);

        exit;
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database operation failed"
    ]);
}