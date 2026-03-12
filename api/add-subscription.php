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

// Получить данные из JSON
$data = json_decode(file_get_contents('php://input'), true);

$required = ['service_name', 'plan_name', 'price', 'next_billing_date', 'status'];
$errors = [];
foreach ($required as $field) {
    if (empty($data[$field])) {
        $errors[] = $field;
    }
}
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Не все поля заполнены', 'errors' => $errors]);
    exit;
}

$service_name = trim($data['service_name']);
$plan_name = trim($data['plan_name']);
$price = floatval($data['price']);
$next_billing_date = $data['next_billing_date'];
$status = $data['status'];
$logo_url = isset($data['logo_url']) ? trim($data['logo_url']) : '';
$billing_period = isset($data['billing_period']) ? trim((string)$data['billing_period']) : '';
$category = isset($data['category']) ? trim((string)$data['category']) : '';
$cancel_url = isset($data['cancel_url']) ? trim((string)$data['cancel_url']) : '';
$support_email = isset($data['support_email']) ? trim((string)$data['support_email']) : '';

$allowedPeriods = ['monthly', 'yearly'];
$allowedCategories = ['streaming', 'software', 'vpn', 'music', 'other'];
$billing_period = in_array($billing_period, $allowedPeriods, true) ? $billing_period : 'monthly';
$category = in_array($category, $allowedCategories, true) ? $category : 'other';
$cancel_url = $cancel_url !== '' ? $cancel_url : null;
$support_email = $support_email !== '' ? $support_email : null;

try {
    ensureSubscriptionColumns();
    $stmt = $pdo->prepare('
        INSERT INTO subscriptions (user_id, service_name, plan_name, price, billing_period, category, next_billing_date, status, logo_url, cancel_url, support_email)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $_SESSION['user_id'],
        $service_name,
        $plan_name,
        $price,
        $billing_period,
        $category,
        $next_billing_date,
        $status,
        $logo_url,
        $cancel_url,
        $support_email
    ]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
}
