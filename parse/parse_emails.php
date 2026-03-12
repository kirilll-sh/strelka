<?php

// Включаем отладку (можно убрать в продакшене)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ini_set('log_errors', 1);
$log_file = __DIR__ . '/debug.log';
ini_set('error_log', $log_file);

// Подключаем базу данных — обязательно до любого использования $pdo
require_once __DIR__ . '/db.php';

// Проверка, что $pdo создан
if (!isset($pdo) || !($pdo instanceof PDO)) {
    $msg = "Критическая ошибка: переменная \$pdo не определена после require db.php";
    file_put_contents($log_file, "[" . date('Y-m-d H:i:s') . "] [PARSER] $msg\n", FILE_APPEND);
    die($msg);
}

function write_log($msg) {
    global $log_file;
    $ts = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$ts] [PARSER] $msg\n", FILE_APPEND);
}

// Дальше весь остальной код без изменений...
write_log("=== Запуск парсера почты ===");
write_log("=== ТЕСТОВЫЙ ЗАПУСК — проверка подключения ===");

// ... и т.д.




write_log("=== Запуск парсера почты ===");

write_log("=== ТЕСТОВЫЙ ЗАПУСК — проверка подключения ===");

// ─── Настройки ────────────────────────────────────────────────
$email     = 'ksdydggd@gmail.com';
$app_pass  = 'aozwvlpuddabbdsi';          // ← замени на актуальный App Password !!

$imap_host = '{imap.gmail.com:993/imap/ssl/novalidate-cert}INBOX';
// Альтернативы, если не сработает:
// '{imap.gmail.com:993/imap/ssl}INBOX'
// '{imap.gmail.com:993/imap4rev1/ssl/novalidate-cert}INBOX'

$user_id = 1;   // фиксированно для теста (как в pay.php)

// ─── Подключение к IMAP ───────────────────────────────────────
write_log("Попытка подключения к IMAP: $imap_host");

$imap = imap_open($imap_host, $email, $app_pass);

if (!$imap) {
    $err = imap_last_error();
    write_log("Ошибка IMAP подключения: $err");
    die("IMAP ошибка: $err\nСмотри debug.log");
}

write_log("IMAP подключение успешно");

// ─── Ищем письма за последние 120–180 дней ─────────────────────
$since = date('d-M-Y', strtotime('-150 days'));
$emails = imap_search($imap, 'SINCE "' . $since . '"', SE_UID);

if (!$emails) {
    write_log("Писем за период не найдено");
    imap_close($imap);
    exit;
}

write_log("Найдено писем: " . count($emails));

$added = 0;

// Ключевые слова и сервисы (расширяй по необходимости)
$keywords = ['подписка', 'subscription', 'списание', 'оплата', 'payment', 'receipt', 'продление', 'renew', 'billing', 'next billing', 'обновление', 'новый', 'новое'];

$service_map = [
    'netflix'         => 'Netflix',
    'spotify'         => 'Spotify',
    'youtube'         => 'YouTube Premium',
    'boosty'          => 'Boosty',
    'yandex'          => 'Яндекс Плюс',
    'ivi'             => 'IVI',
    'okko'            => 'Okko',
    'apple'           => 'Apple',
    'pinterest'       => 'Pinterest',
    'avito'           => 'Авито'
];

foreach (array_slice($emails, -80) as $uid) {   // берём последние 80, чтобы не перегружать
    $header = imap_headerinfo($imap, $uid, FT_UID);
    if (!$header) continue;

    $from    = $header->from[0]->mailbox . '@' . $header->from[0]->host;
    $subject = imap_utf8($header->subject ?? '(без темы)');

    $subj_lower = mb_strtolower($subject);
    $from_lower = mb_strtolower($from);

    // Есть ли хоть одно ключевое слово?
    $relevant = false;
    foreach ($keywords as $kw) {
        if (stripos($subj_lower, $kw) !== false || stripos($from_lower, $kw) !== false) {
            $relevant = true;
            break;
        }
    }
    if (!$relevant) continue;

    // Простой текст письма (берём первую текстовую часть)
    $body = '';
    $struct = imap_fetchstructure($imap, $uid, FT_UID);

    if (!empty($struct->parts)) {
        foreach ($struct->parts as $i => $part) {
            if ($part->type == 0 && strtolower($part->subtype) === 'plain') {
                $body = imap_fetchbody($imap, $uid, $i + 1, FT_UID);
                $body = quoted_printable_decode($body);
                break;
            }
        }
    } else if ($struct->type == 0) {
        $body = imap_fetchbody($imap, $uid, 1, FT_UID);
        $body = quoted_printable_decode($body);
    }

    if (empty($body) || strlen($body) < 40) continue;

    $text_lower = mb_strtolower($body);

    // Определяем сервис
    $service_name = 'Неизвестный сервис';
    foreach ($service_map as $key => $name) {
        if (stripos($from_lower, $key) !== false || stripos($text_lower, $key) !== false) {
            $service_name = $name;
            break;
        }
    }

    // Пытаемся вытащить сумму
    $price = null;
    if (preg_match('/(\d{1,3}(?:\s?\d{3})*[,.]?\d{0,2})\s*(₽|RUB|руб|\$|USD)/iu', $body, $m)) {
        $val = str_replace([' ', ','], ['', '.'], $m[1]);
        $price = (float)$val;
    }

    if (!$price || $price < 50) continue;  // минимальный порог

    // Дата следующего списания (очень грубо)
$next_date = null;

// 1. Ищем уже готовый YYYY-MM-DD
if (preg_match('/(\d{4}-\d{2}-\d{2})/', $body, $m)) {
    $next_date = $m[1];
}
// 2. Европейский формат дд.мм.гггг или дд/мм/гггг или дд-мм-гггг
elseif (preg_match('/(\d{1,2})[.-\/](\d{1,2})[.-\/](\d{2,4})/', $body, $m)) {
    $day   = (int)$m[1];
    $month = (int)$m[2];
    $year  = (int)$m[3];
    
    // Если год 2 цифры — делаем 20xx
    if ($year < 100) {
        $year += 2000;
    }
    
    // Проверяем валидность даты
    if (checkdate($month, $day, $year)) {
        $next_date = sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
}
// 3. Fallback — +30 дней от сегодня
$next_date = $next_date ?: date('Y-m-d', strtotime('+30 days'));

// Записываем только если дата валидна
if (!$next_date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $next_date)) {
    $next_date = date('Y-m-d', strtotime('+30 days')); // безопасный fallback
    write_log("Дата не распознана → используем fallback: $next_date");
}

    // Вставляем / обновляем
    try {
        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (
                user_id, service_name, plan_name, price, currency,
                billing_cycle, next_billing_date, status, notes
            ) VALUES (
                ?, ?, 'Авто', ?, 'RUB', 'monthly', ?, 'active', ?
            ) ON DUPLICATE KEY UPDATE
                price              = VALUES(price),
                next_billing_date  = VALUES(next_billing_date),
                notes              = VALUES(notes),
                updated_at         = NOW()
        ");

        $notes = "Из письма: " . mb_substr($subject, 0, 140);

        $stmt->execute([
            $user_id,
            $service_name,
            $price,
            $next_date,
            $notes
        ]);

        $added++;
        write_log("Добавлена/обновлена подписка: $service_name — $price ₽ ($next_date)");

    } catch (Exception $e) {
        write_log("Ошибка вставки в БД: " . $e->getMessage());
    }
}

write_log("Завершение. Добавлено/обновлено: $added");
imap_close($imap);

echo "Парсер завершён. Обработано подписок: $added\nСмотрите debug.log\n";