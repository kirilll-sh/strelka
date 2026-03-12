<?php
header('Content-Type: application/json');
session_start();

require_once '../config.php';
require_once '../functions.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$subscriptionId = isset($data['subscription_id']) ? (int)$data['subscription_id'] : 0;

if ($subscriptionId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Некорректный ID подписки']);
    exit;
}

$deleted = deleteUserSubscription($_SESSION['user_id'], $subscriptionId);

if (!$deleted) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Подписка не найдена']);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Подписка отменена'
]);
