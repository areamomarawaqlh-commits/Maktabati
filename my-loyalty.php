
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

    $sql = "SELECT COALESCE(SUM(final_total_jod), 0)
            FROM orders
            WHERE customer_id = ?
            AND status = 'completed'
            AND paid_at IS NOT NULL";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$customer_id]);

    $totalSpent = (float) $stmt->fetchColumn();

    $spentCents = (int) round($totalSpent * 100);
    $thresholdCents = 2000;

    $progressCents = $spentCents % $thresholdCents;
    $remainingCents = $thresholdCents - $progressCents;

    $rewardSql = "SELECT reward_id, threshold_jod,
                         discount_percent, discount_cap_jod,
                         status, earned_at
                  FROM rewards
                  WHERE customer_id = ?
                  AND status = 'available'
                  ORDER BY earned_at DESC, reward_id DESC";

    $rewardStmt = $pdo->prepare($rewardSql);
    $rewardStmt->execute([$customer_id]);

    $availableRewards = $rewardStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "data" => [
            "threshold_jod" => "20.00",
            "progress_jod" => number_format(
                $progressCents / 100, 2, ".", ""
            ),
            "remaining_jod" => number_format(
                $remainingCents / 100, 2, ".", ""
            ),
            "available_rewards" => $availableRewards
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
