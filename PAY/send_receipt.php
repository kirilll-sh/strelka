<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/vendor/autoload.php';

function sendPurchaseReceipt(string $email, string $name, float $total, array $subscriptions, array $context = []): bool
{
    $fromEmail = getenv('SMTP_FROM_EMAIL') ?: (getenv('SMTP_USER') ?: 'ksdydggd@gmail.com');
    $fromName = getenv('SMTP_FROM_NAME') ?: 'ПодпискаХаб';
    $smtpHost = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
    $smtpPort = (int)(getenv('SMTP_PORT') ?: 587);
    $smtpUser = getenv('SMTP_USER') ?: 'ksdydggd@gmail.com';
    $smtpPass = getenv('SMTP_PASSWORD') ?: 'aozwvlpuddabbdsi';
    $smtpSecure = getenv('SMTP_SECURE') ?: ($smtpPort === 465 ? 'ssl' : 'tls');

    $receiptId = 'PH-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
    $userId = (int)($context['user_id'] ?? 0);
    $createdAt = date('c');
    $items = [];

    foreach ($subscriptions as $subscription) {
        $items[] = [
            'service_name' => (string)($subscription['service_name'] ?? ''),
            'plan_name' => (string)($subscription['plan_name'] ?? ''),
            'price' => (float)($subscription['price'] ?? 0),
            'next_billing_date' => (string)($subscription['next_billing_date'] ?? '')
        ];
    }

    $payload = [
        'receipt_id' => $receiptId,
        'user_id' => $userId,
        'email' => $email,
        'total' => round($total, 2),
        'created_at' => $createdAt,
        'items' => $items
    ];

    $payloadBase64 = base64_encode(json_encode($payload, JSON_UNESCAPED_UNICODE));

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUser;
        $mail->Password = $smtpPass;
        $mail->Port = $smtpPort;
        $mail->CharSet = 'UTF-8';
        $mail->SMTPSecure = $smtpSecure === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;

        if ((getenv('APP_ENV') ?: '') === 'development') {
            $mail->SMTPDebug = SMTP::DEBUG_OFF;
        }

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($email, $name ?: 'Клиент');
        $mail->Subject = "Подтверждение оплаты — ПодпискаХаб #{$receiptId}";
        $mail->addCustomHeader('X-PodpiskaHub-Receipt-Id', $receiptId);

        $rows = '';
        foreach ($items as $item) {
            $rows .= '<tr>'
                . '<td>' . htmlspecialchars($item['service_name']) . '</td>'
                . '<td>' . htmlspecialchars($item['plan_name']) . '</td>'
                . '<td style="text-align:right;">' . number_format($item['price'], 2, '.', ' ') . ' ₽</td>'
                . '</tr>';
        }

        $htmlBody = '
            <html>
            <head><meta charset="utf-8"></head>
            <body style="font-family:Arial,sans-serif; color:#1f2937; line-height:1.5;">
                <h2>Спасибо за оплату</h2>
                <p>Чек по подпискам сформирован в демо-режиме.</p>
                <p><strong>Номер чека:</strong> ' . htmlspecialchars($receiptId) . '</p>
                <table border="1" cellpadding="8" cellspacing="0" style="border-collapse:collapse; width:100%; max-width:680px;">
                    <tr style="background:#f3f4f6;">
                        <th>Сервис</th>
                        <th>Тариф</th>
                        <th>Сумма</th>
                    </tr>
                    ' . $rows . '
                    <tr style="background:#ecfeff; font-weight:700;">
                        <td colspan="2">Итого</td>
                        <td style="text-align:right;">' . number_format($total, 2, '.', ' ') . ' ₽</td>
                    </tr>
                </table>
                <p style="margin-top:14px;"><small>Это тестовый чек.</small></p>
                <hr>
                <pre style="display:none;">[PODPISKAHAB_RECEIPT]' . PHP_EOL
                    . 'receipt_id=' . $receiptId . PHP_EOL
                    . 'payload_base64=' . $payloadBase64 . PHP_EOL
                    . '[/PODPISKAHAB_RECEIPT]</pre>
            </body>
            </html>
        ';

        $plainBody = "Подтверждение оплаты - ПодпискаХаб\n"
            . "Номер чека: {$receiptId}\n"
            . "Сумма: " . number_format($total, 2, '.', ' ') . " RUB\n\n"
            . "[PODPISKAHAB_RECEIPT]\n"
            . "receipt_id={$receiptId}\n"
            . "payload_base64={$payloadBase64}\n"
            . "[/PODPISKAHAB_RECEIPT]\n";

        $mail->isHTML(true);
        $mail->Body = $htmlBody;
        $mail->AltBody = $plainBody;
        $mail->send();

        return true;
    } catch (Exception $e) {
        error_log('PHPMailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}

function sendSyntheticProviderReceipt(
    string $email,
    string $name,
    string $providerName,
    string $serviceName,
    string $planName,
    float $amount,
    string $createdAtIso,
    array $context = []
): bool {
    $fromEmail = getenv('SMTP_FROM_EMAIL') ?: (getenv('SMTP_USER') ?: 'ksdydggd@gmail.com');
    $fromName = getenv('SMTP_FROM_NAME') ?: $providerName;
    $smtpHost = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
    $smtpPort = (int)(getenv('SMTP_PORT') ?: 587);
    $smtpUser = getenv('SMTP_USER') ?: 'ksdydggd@gmail.com';
    $smtpPass = getenv('SMTP_PASSWORD') ?: 'aozwvlpuddabbdsi';
    $smtpSecure = getenv('SMTP_SECURE') ?: ($smtpPort === 465 ? 'ssl' : 'tls');

    $createdAt = $createdAtIso !== '' ? $createdAtIso : date('c');
    $receiptId = 'EXT-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
    $userId = (int)($context['user_id'] ?? 0);
    $subject = (string)($context['subject'] ?? "Квитанция {$providerName} #{$receiptId}");
    $nextBillingDate = (string)($context['next_billing_date'] ?? '');

    $payload = [
        'receipt_id' => $receiptId,
        'user_id' => $userId,
        'email' => $email,
        'total' => round($amount, 2),
        'created_at' => $createdAt,
        'items' => [[
            'service_name' => $serviceName,
            'plan_name' => $planName,
            'price' => round($amount, 2),
            'next_billing_date' => $nextBillingDate
        ]]
    ];
    $payloadBase64 = base64_encode(json_encode($payload, JSON_UNESCAPED_UNICODE));

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUser;
        $mail->Password = $smtpPass;
        $mail->Port = $smtpPort;
        $mail->CharSet = 'UTF-8';
        $mail->SMTPSecure = $smtpSecure === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($email, $name ?: 'Клиент');
        $mail->Subject = $subject;
        $mail->addCustomHeader('X-PodpiskaHub-Receipt-Id', $receiptId);

        $htmlBody = '
            <html>
            <head><meta charset="utf-8"></head>
            <body style="font-family:Arial,sans-serif; color:#1f2937; line-height:1.5;">
                <h2>Чек от ' . htmlspecialchars($providerName) . '</h2>
                <p><strong>Сервис:</strong> ' . htmlspecialchars($serviceName) . '</p>
                <p><strong>Тариф:</strong> ' . htmlspecialchars($planName) . '</p>
                <p><strong>Сумма:</strong> ' . number_format($amount, 2, '.', ' ') . ' ₽</p>
                <p><strong>Дата:</strong> ' . htmlspecialchars(date('d.m.Y H:i', strtotime($createdAt))) . '</p>
                <p><strong>Номер:</strong> ' . htmlspecialchars($receiptId) . '</p>
                <hr>
                <pre style="display:none;">[PODPISKAHAB_RECEIPT]' . PHP_EOL
                    . 'receipt_id=' . $receiptId . PHP_EOL
                    . 'payload_base64=' . $payloadBase64 . PHP_EOL
                    . '[/PODPISKAHAB_RECEIPT]</pre>
            </body>
            </html>
        ';

        $plainBody = "Чек от {$providerName}\n"
            . "Сервис: {$serviceName}\n"
            . "Тариф: {$planName}\n"
            . "Сумма: " . number_format($amount, 2, '.', ' ') . " RUB\n"
            . "Номер: {$receiptId}\n\n"
            . "[PODPISKAHAB_RECEIPT]\n"
            . "receipt_id={$receiptId}\n"
            . "payload_base64={$payloadBase64}\n"
            . "[/PODPISKAHAB_RECEIPT]\n";

        $mail->isHTML(true);
        $mail->Body = $htmlBody;
        $mail->AltBody = $plainBody;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('PHPMailer Error (synthetic): ' . $mail->ErrorInfo);
        return false;
    }
}
