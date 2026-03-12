<?php
header('Content-Type: application/json');
session_start();

require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$subscriptionId = isset($_GET['subscription_id']) ? (int)$_GET['subscription_id'] : 0;
if ($subscriptionId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Некорректный ID подписки']);
    exit;
}

try {
    $stmt = $pdo->prepare('
        SELECT p.amount, p.payment_date
        FROM payments p
        INNER JOIN subscriptions s ON s.id = p.subscription_id
        WHERE p.subscription_id = ? AND s.user_id = ?
        ORDER BY p.payment_date DESC
        LIMIT 24
    ');
    $stmt->execute([$subscriptionId, $_SESSION['user_id']]);

    echo json_encode([
        'success' => true,
        'payments' => $stmt->fetchAll()
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
}
