<?php
header('Content-Type: application/json; charset=UTF-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'РўСЂРµР±СѓРµС‚СЃСЏ Р°РІС‚РѕСЂРёР·Р°С†РёСЏ'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../PAY/mail_importer.php';

try {
    $result = importReceiptsFromMailbox($pdo, (int)$_SESSION['user_id']);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'РћС€РёР±РєР° РёРјРїРѕСЂС‚Р°: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
