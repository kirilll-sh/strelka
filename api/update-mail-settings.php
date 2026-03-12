<?php
header('Content-Type: application/json; charset=UTF-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Требуется авторизация'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../config.php';

function ensureUserImapColumnsApi(PDO $pdo): bool
{
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'imap_user'");
        $hasImapUser = (bool)$stmt->fetch();

        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'imap_password'");
        $hasImapPassword = (bool)$stmt->fetch();

        if (!$hasImapUser) {
            $pdo->exec("ALTER TABLE users ADD COLUMN imap_user VARCHAR(190) NULL AFTER avatar_url");
        }

        if (!$hasImapPassword) {
            $pdo->exec("ALTER TABLE users ADD COLUMN imap_password VARCHAR(255) NULL AFTER imap_user");
        }

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

if (!ensureUserImapColumnsApi($pdo)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Не удалось подготовить поля IMAP в таблице users'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$imapUser = trim((string)($input['imap_user'] ?? ''));
$imapPassword = trim((string)($input['imap_password'] ?? ''));

if ($imapUser !== '' && !filter_var($imapUser, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'IMAP user должен быть корректным email'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($imapPassword === '') {
        $stmt = $pdo->prepare('UPDATE users SET imap_user = ? WHERE id = ?');
        $stmt->execute([$imapUser !== '' ? $imapUser : null, (int)$_SESSION['user_id']]);
    } else {
        $stmt = $pdo->prepare('UPDATE users SET imap_user = ?, imap_password = ? WHERE id = ?');
        $stmt->execute([
            $imapUser !== '' ? $imapUser : null,
            $imapPassword,
            (int)$_SESSION['user_id']
        ]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'IMAP настройки сохранены'
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Ошибка сохранения IMAP настроек: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
