п»ї<?php

function loadMailImportConfig(): array
{
    $configPath = dirname(__DIR__) . '/mail_config.php';
    if (!is_file($configPath)) {
        return [];
    }

    $config = require $configPath;
    return is_array($config) ? $config : [];
}

function mailImportSetting(array $config, string $envKey, string $configKey, string $default = ''): string
{
    $envValue = getenv($envKey);
    if ($envValue !== false && $envValue !== '') {
        return (string)$envValue;
    }

    $configValue = $config[$configKey] ?? '';
    if (is_scalar($configValue) && (string)$configValue !== '') {
        return (string)$configValue;
    }

    return $default;
}

function ensureUserMailColumnsForImport(PDO $pdo): void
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
    } catch (Throwable $e) {
        // If schema check fails, importer will continue with fallback config.
    }
}

function getUserMailCredentials(PDO $pdo, int $userId): array
{
    ensureUserMailColumnsForImport($pdo);

    try {
        $stmt = $pdo->prepare('SELECT imap_user, imap_password FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'imap_user' => trim((string)($row['imap_user'] ?? '')),
            'imap_password' => trim((string)($row['imap_password'] ?? ''))
        ];
    } catch (Throwable $e) {
        return [
            'imap_user' => '',
            'imap_password' => ''
        ];
    }
}

function ensureMailImportTables(PDO $pdo): void
{
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mail_receipt_imports (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            message_uid VARCHAR(190) NOT NULL,
            message_id VARCHAR(255) DEFAULT NULL,
            receipt_id VARCHAR(120) DEFAULT NULL,
            status VARCHAR(30) NOT NULL,
            error_text VARCHAR(500) DEFAULT NULL,
            imported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_mail_user_uid (user_id, message_uid),
            KEY idx_mail_receipt_imports_user (user_id)
        )
    ');

    // Migration for existing installations that used global message_uid uniqueness.
    try {
        $pdo->exec('ALTER TABLE mail_receipt_imports DROP INDEX uq_mail_uid');
    } catch (Throwable $e) {
        // Index may not exist; ignore.
    }
    try {
        $pdo->exec('ALTER TABLE mail_receipt_imports ADD UNIQUE KEY uq_mail_user_uid (user_id, message_uid)');
    } catch (Throwable $e) {
        // Index may already exist or data may require manual cleanup.
    }
    try {
        $pdo->exec('ALTER TABLE mail_receipt_imports ADD KEY idx_mail_receipt_imports_user (user_id)');
    } catch (Throwable $e) {
        // Index may already exist.
    }
}

function decodeMimeText(string $value): string
{
    $elements = imap_mime_header_decode($value);
    if (!$elements) {
        return $value;
    }

    $result = '';
    foreach ($elements as $element) {
        $charset = strtoupper($element->charset ?? 'UTF-8');
        $text = $element->text ?? '';
        if ($charset !== 'DEFAULT' && $charset !== 'UTF-8') {
            $converted = @iconv($charset, 'UTF-8//IGNORE', $text);
            $result .= $converted !== false ? $converted : $text;
        } else {
            $result .= $text;
        }
    }
    return $result;
}

function decodePartBody(string $body, int $encoding): string
{
    if ($encoding === 3) {
        $decoded = base64_decode($body, true);
        return $decoded !== false ? $decoded : '';
    }
    if ($encoding === 4) {
        return quoted_printable_decode($body);
    }
    return $body;
}

function collectTextParts($imap, int $msgNo, stdClass $structure, string $partNo = ''): array
{
    $result = [];
    $currentPartNo = $partNo === '' ? '1' : $partNo;

    if (!empty($structure->parts) && is_array($structure->parts)) {
        foreach ($structure->parts as $index => $part) {
            $childNo = $partNo === '' ? (string)($index + 1) : $partNo . '.' . ($index + 1);
            $result = array_merge($result, collectTextParts($imap, $msgNo, $part, $childNo));
        }
        return $result;
    }

    $subtype = strtoupper($structure->subtype ?? '');
    if ($structure->type === 0 && ($subtype === 'PLAIN' || $subtype === 'HTML')) {
        $raw = imap_fetchbody($imap, $msgNo, $currentPartNo, FT_PEEK);
        $decoded = decodePartBody($raw, (int)($structure->encoding ?? 0));
        $result[] = $decoded;
    }

    return $result;
}

function extractReceiptPayload(string $text): ?array
{
    if (!preg_match('/\[PODPISKAHAB_RECEIPT\](.*?)\[\/PODPISKAHAB_RECEIPT\]/s', $text, $match)) {
        return null;
    }

    $block = trim($match[1]);
    $lines = preg_split('/\R+/', $block) ?: [];
    $kv = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $kv[trim($k)] = trim($v);
    }

    if (empty($kv['payload_base64'])) {
        return null;
    }

    $json = base64_decode($kv['payload_base64'], true);
    if ($json === false) {
        return null;
    }

    $payload = json_decode($json, true);
    if (!is_array($payload)) {
        return null;
    }

    return $payload;
}

function mapReceiptItemsToSubscriptions(PDO $pdo, int $userId, array $items): array
{
    $mapped = [];
    $stmt = $pdo->prepare('
        SELECT id
        FROM subscriptions
        WHERE user_id = ?
          AND service_name = ?
          AND (plan_name = ? OR (plan_name IS NULL AND ? = ""))
        ORDER BY (status = "active") DESC, id DESC
        LIMIT 1
    ');

    foreach ($items as $item) {
        $service = (string)($item['service_name'] ?? '');
        $plan = (string)($item['plan_name'] ?? '');
        $price = (float)($item['price'] ?? 0);
        if ($service === '') {
            continue;
        }

        $stmt->execute([$userId, $service, $plan, $plan]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            continue;
        }

        $mapped[] = [
            'subscription_id' => (int)$row['id'],
            'amount' => $price
        ];
    }

    return $mapped;
}

function ensureSubscriptionsForReceiptItems(PDO $pdo, int $userId, array $items): int
{
    $created = 0;
    $checkStmt = $pdo->prepare('
        SELECT id
        FROM subscriptions
        WHERE user_id = ?
          AND service_name = ?
          AND (plan_name = ? OR (plan_name IS NULL AND ? = ""))
        LIMIT 1
    ');
    $insertStmt = $pdo->prepare('
        INSERT INTO subscriptions (user_id, service_name, plan_name, price, next_billing_date, status, logo_url)
        VALUES (?, ?, ?, ?, ?, "active", NULL)
    ');

    foreach ($items as $item) {
        $service = trim((string)($item['service_name'] ?? ''));
        $plan = trim((string)($item['plan_name'] ?? ''));
        $price = (float)($item['price'] ?? 0);
        $nextBillingDate = trim((string)($item['next_billing_date'] ?? ''));

        if ($service === '') {
            continue;
        }

        $checkStmt->execute([$userId, $service, $plan, $plan]);
        if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
            continue;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $nextBillingDate)) {
            $nextBillingDate = date('Y-m-d', strtotime('+1 month'));
        }

        $insertStmt->execute([
            $userId,
            $service,
            $plan,
            max(0, $price),
            $nextBillingDate
        ]);
        $created++;
    }

    return $created;
}

function importReceiptsFromMailbox(PDO $pdo, int $userId): array
{
    if (!function_exists('imap_open')) {
        return [
            'success' => false,
            'message' => 'IMAP РЎР‚Р В°РЎРѓРЎв‚¬Р С‘РЎР‚Р ВµР Р…Р С‘Р Вµ Р Р…Р Вµ РЎС“РЎРѓРЎвЂљР В°Р Р…Р С•Р Р†Р В»Р ВµР Р…Р С• Р Р† PHP',
            'imported' => 0,
            'skipped' => 0,
            'failed' => 0
        ];
    }

    ensureMailImportTables($pdo);
    $mailConfig = loadMailImportConfig();

    $imapHost = mailImportSetting($mailConfig, 'MAIL_IMAP_HOST', 'imap_host', 'imap.gmail.com');
    $imapPort = (int)mailImportSetting($mailConfig, 'MAIL_IMAP_PORT', 'imap_port', '993');
    $imapFlags = mailImportSetting($mailConfig, 'MAIL_IMAP_FLAGS', 'imap_flags', '/imap/ssl');
    $imapMailbox = mailImportSetting($mailConfig, 'MAIL_IMAP_MAILBOX', 'imap_mailbox', 'INBOX');
    $userMailCredentials = getUserMailCredentials($pdo, $userId);
    $imapUser = $userMailCredentials['imap_user'] !== ''
        ? $userMailCredentials['imap_user']
        : mailImportSetting($mailConfig, 'MAIL_IMAP_USER', 'imap_user');
    $imapPass = $userMailCredentials['imap_password'] !== ''
        ? $userMailCredentials['imap_password']
        : mailImportSetting($mailConfig, 'MAIL_IMAP_PASSWORD', 'imap_password');
    $fromFilter = mailImportSetting($mailConfig, 'MAIL_RECEIPT_FROM', 'receipt_from');
    $subjectFilter = mailImportSetting($mailConfig, 'MAIL_RECEIPT_SUBJECT', 'receipt_subject');

    if ($imapUser === '' || $imapPass === '') {
        return [
            'success' => false,
            'message' => 'Р СњР Вµ Р В·Р В°Р Т‘Р В°Р Р…РЎвЂ№ MAIL_IMAP_USER/MAIL_IMAP_PASSWORD (Р С‘Р В»Р С‘ Р В·Р Р…Р В°РЎвЂЎР ВµР Р…Р С‘РЎРЏ Р Р† mail_config.php)',
            'imported' => 0,
            'skipped' => 0,
            'failed' => 0
        ];
    }

    $mailboxString = sprintf('{%s:%d%s}%s', $imapHost, $imapPort, $imapFlags, $imapMailbox);
    $imap = @imap_open($mailboxString, $imapUser, $imapPass);
    if (!$imap) {
        $imapError = imap_last_error() ?: 'unknown';
        $hint = '';
        if (stripos($imapError, 'authentication') !== false || stripos($imapError, 'invalid credentials') !== false) {
            $hint = ' (Р Т‘Р В»РЎРЏ Gmail Р Р…РЎС“Р В¶Р ВµР Р… App Password Р С—РЎР‚Р С‘ Р Р†Р С”Р В»РЎР‹РЎвЂЎР ВµР Р…Р Р…Р С•Р в„– 2FA)';
        }

        return [
            'success' => false,
            'message' => 'Р СњР Вµ РЎС“Р Т‘Р В°Р В»Р С•РЎРѓРЎРЉ Р С—Р С•Р Т‘Р С”Р В»РЎР‹РЎвЂЎР С‘РЎвЂљРЎРЉРЎРѓРЎРЏ Р С” IMAP: ' . $imapError . $hint,
            'imported' => 0,
            'skipped' => 0,
            'failed' => 0
        ];
    }

    $criteriaParts = ['ALL'];
    if ($fromFilter !== '') {
        $criteriaParts[] = 'FROM "' . addslashes($fromFilter) . '"';
    }
    if ($subjectFilter !== '') {
        $criteriaParts[] = 'SUBJECT "' . addslashes($subjectFilter) . '"';
    }
    $criteria = implode(' ', $criteriaParts);

    $messageNumbers = imap_search($imap, $criteria, SE_UID);
    if (!$messageNumbers) {
        imap_close($imap);
        return [
            'success' => true,
            'message' => 'Р СџР С•Р Т‘РЎвЂ¦Р С•Р Т‘РЎРЏРЎвЂ°Р С‘РЎвЂ¦ Р С—Р С‘РЎРѓР ВµР С Р Р…Р Вµ Р Р…Р В°Р в„–Р Т‘Р ВµР Р…Р С•',
            'imported' => 0,
            'skipped' => 0,
            'failed' => 0
        ];
    }

    rsort($messageNumbers);
    $messageNumbers = array_slice($messageNumbers, 0, 100);

    $checkStmt = $pdo->prepare('SELECT id FROM mail_receipt_imports WHERE user_id = ? AND message_uid = ? LIMIT 1');
    $logStmt = $pdo->prepare('
        INSERT INTO mail_receipt_imports (user_id, message_uid, message_id, receipt_id, status, error_text)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $insertPaymentStmt = $pdo->prepare('
        INSERT IGNORE INTO payments (subscription_id, amount, payment_date)
        VALUES (?, ?, ?)
    ');

    $imported = 0;
    $skipped = 0;
    $failed = 0;

    foreach ($messageNumbers as $uid) {
        $uidStr = (string)$uid;
        $checkStmt->execute([$userId, $uidStr]);
        if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
            $skipped++;
            continue;
        }

        $msgNo = imap_msgno($imap, (int)$uid);
        if ($msgNo <= 0) {
            $failed++;
            $logStmt->execute([$userId, $uidStr, null, null, 'failed', 'Р СњР Вµ РЎС“Р Т‘Р В°Р В»Р С•РЎРѓРЎРЉ Р С—Р С•Р В»РЎС“РЎвЂЎР С‘РЎвЂљРЎРЉ Р Р…Р С•Р СР ВµРЎР‚ РЎРѓР С•Р С•Р В±РЎвЂ°Р ВµР Р…Р С‘РЎРЏ']);
            continue;
        }

        $overviewList = imap_fetch_overview($imap, (string)$msgNo, 0);
        $overview = $overviewList[0] ?? null;
        $messageId = $overview->message_id ?? null;

        $structure = imap_fetchstructure($imap, $msgNo);
        if (!$structure) {
            $failed++;
            $logStmt->execute([$userId, $uidStr, $messageId, null, 'failed', 'Р СџРЎС“РЎРѓРЎвЂљР В°РЎРЏ РЎРѓРЎвЂљРЎР‚РЎС“Р С”РЎвЂљРЎС“РЎР‚Р В° Р С—Р С‘РЎРѓРЎРЉР СР В°']);
            continue;
        }

        $parts = collectTextParts($imap, $msgNo, $structure);
        $fullText = implode("\n\n", $parts);
        if ($fullText === '') {
            $rawHeader = imap_fetchheader($imap, $msgNo, FT_PREFETCHTEXT);
            $rawBody = imap_body($imap, $msgNo, FT_PEEK);
            $fullText = $rawHeader . "\n" . $rawBody;
        }

        $payload = extractReceiptPayload($fullText);
        if (!$payload) {
            $skipped++;
            $logStmt->execute([$userId, $uidStr, $messageId, null, 'skipped', 'Р СњР ВµРЎвЂљ Р В±Р В»Р С•Р С”Р В° PODPISKAHAB_RECEIPT']);
            continue;
        }

        $receiptId = (string)($payload['receipt_id'] ?? '');
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
        $createdAt = (string)($payload['created_at'] ?? date('c'));
        $paymentDate = date('Y-m-d', strtotime($createdAt)) ?: date('Y-m-d');

        $mappedItems = mapReceiptItemsToSubscriptions($pdo, $userId, $items);
        if (empty($mappedItems)) {
            ensureSubscriptionsForReceiptItems($pdo, $userId, $items);
            $mappedItems = mapReceiptItemsToSubscriptions($pdo, $userId, $items);
        }
        if (empty($mappedItems)) {
            $failed++;
            $logStmt->execute([$userId, $uidStr, $messageId, $receiptId, 'failed', 'Р СњР Вµ Р Р…Р В°Р в„–Р Т‘Р ВµР Р…РЎвЂ№ Р С—Р С•Р Т‘Р С—Р С‘РЎРѓР С”Р С‘ Р Т‘Р В»РЎРЏ РЎРЊР В»Р ВµР СР ВµР Р…РЎвЂљР С•Р Р† РЎвЂЎР ВµР С”Р В°']);
            continue;
        }

        foreach ($mappedItems as $mapped) {
            $insertPaymentStmt->execute([
                (int)$mapped['subscription_id'],
                (float)$mapped['amount'],
                $paymentDate
            ]);
        }

        $imported++;
        $logStmt->execute([$userId, $uidStr, $messageId, $receiptId, 'imported', null]);
    }

    imap_close($imap);

    return [
        'success' => true,
        'message' => 'Р ВР СР С—Р С•РЎР‚РЎвЂљ Р В·Р В°Р Р†Р ВµРЎР‚РЎв‚¬Р ВµР Р…',
        'imported' => $imported,
        'skipped' => $skipped,
        'failed' => $failed
    ];
}

