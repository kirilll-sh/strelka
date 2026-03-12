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
$serviceName = trim((string)($data['service_name'] ?? ''));
$planName = trim((string)($data['plan_name'] ?? ''));
$price = isset($data['price']) ? (float)$data['price'] : -1;
$nextBillingDate = trim((string)($data['next_billing_date'] ?? ''));
$status = trim((string)($data['status'] ?? 'active'));
$logoUrl = trim((string)($data['logo_url'] ?? ''));
$billingPeriod = trim((string)($data['billing_period'] ?? ''));
$category = trim((string)($data['category'] ?? ''));
$cancelUrl = trim((string)($data['cancel_url'] ?? ''));
$supportEmail = trim((string)($data['support_email'] ?? ''));

$allowedStatuses = ['active', 'paused', 'cancelled'];
$allowedPeriods = ['monthly', 'yearly'];
$allowedCategories = ['streaming', 'software', 'vpn', 'music', 'other'];
$billingPeriod = in_array($billingPeriod, $allowedPeriods, true) ? $billingPeriod : 'monthly';
$category = in_array($category, $allowedCategories, true) ? $category : 'other';
$cancelUrl = $cancelUrl !== '' ? $cancelUrl : null;
$supportEmail = $supportEmail !== '' ? $supportEmail : null;

if ($subscriptionId <= 0 || $serviceName === '' || $planName === '' || $price < 0 || $nextBillingDate === '' || !in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Некорректные данные']);
    exit;
}

try {
    ensureSubscriptionColumns();
    $stmt = $pdo->prepare('
        UPDATE subscriptions
        SET service_name = ?, plan_name = ?, price = ?, billing_period = ?, category = ?, next_billing_date = ?, status = ?, logo_url = ?, cancel_url = ?, support_email = ?
        WHERE id = ? AND user_id = ?
    ');
    $stmt->execute([
        $serviceName,
        $planName,
        $price,
        $billingPeriod,
        $category,
        $nextBillingDate,
        $status,
        $logoUrl,
        $cancelUrl,
        $supportEmail,
        $subscriptionId,
        $_SESSION['user_id']
    ]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Подписка не найдена']);
        exit;
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
}
