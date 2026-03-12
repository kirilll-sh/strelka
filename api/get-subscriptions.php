<?php
header('Content-Type: application/json');
session_start();
require_once '../config.php';
require_once '../functions.php';

// Проверить авторизацию
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    ensureSubscriptionColumns();
    $stmt = $pdo->prepare('
        SELECT id, service_name, plan_name, price, billing_period, category, next_billing_date, status, logo_url, cancel_url, support_email
        FROM subscriptions
        WHERE user_id = ?
        ORDER BY next_billing_date ASC
    ');
    
    $stmt->execute([$_SESSION['user_id']]);
    $subscriptions = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'subscriptions' => $subscriptions
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
}
?>
