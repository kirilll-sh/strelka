<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/PAY/send_receipt.php';

$user = null;
if (isset($_SESSION['user_id'])) {
    $user = getUserById($_SESSION['user_id']);
}

$userNameRaw = (string)($user['name'] ?? '');
$isAdmin = strtolower(trim($userNameRaw)) === 'admin';
if (!$user || !$isAdmin) {
    http_response_code(403);
    echo 'Доступ запрещен';
    exit;
}

$message = '';
$success = false;

$form = [
    'recipient_email' => (string)($user['email'] ?? ''),
    'recipient_name' => (string)($user['name'] ?? 'Клиент'),
    'provider_name' => 'Яндекс Музыка',
    'service_name' => 'Яндекс Музыка',
    'plan_name' => 'Плюс',
    'amount' => '299',
    'created_at' => date('Y-m-d\TH:i'),
    'next_billing_date' => date('Y-m-d', strtotime('+1 month')),
    'subject' => 'Подтверждение оплаты — Яндекс Музыка'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $defaultValue) {
        $form[$key] = trim((string)($_POST[$key] ?? $defaultValue));
    }

    $recipientEmail = $form['recipient_email'];
    $recipientName = $form['recipient_name'];
    $providerName = $form['provider_name'];
    $serviceName = $form['service_name'];
    $planName = $form['plan_name'];
    $amount = (float)$form['amount'];
    $createdAtIso = $form['created_at'] !== '' ? date('c', strtotime($form['created_at'])) : date('c');
    $subject = $form['subject'];
    $nextBillingDate = $form['next_billing_date'];

    if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
        $message = 'Введите корректный email получателя.';
    } elseif ($serviceName === '' || $planName === '') {
        $message = 'Заполните сервис и тариф.';
    } elseif ($amount <= 0) {
        $message = 'Сумма должна быть больше 0.';
    } else {
        $sent = sendSyntheticProviderReceipt(
            $recipientEmail,
            $recipientName,
            $providerName,
            $serviceName,
            $planName,
            $amount,
            $createdAtIso,
            [
                'user_id' => (int)$user['id'],
                'subject' => $subject,
                'next_billing_date' => $nextBillingDate
            ]
        );

        if ($sent) {
            $success = true;
            $message = 'Тестовый чек отправлен на ' . htmlspecialchars($recipientEmail, ENT_QUOTES, 'UTF-8');
        } else {
            $message = 'Не удалось отправить письмо. Проверьте SMTP настройки.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель чеков</title>
    <link rel="stylesheet" href="/scss/style.css">
    <style>
        .mail-admin-wrap { max-width: 860px; margin: 30px auto; padding: 0 16px; }
        .mail-admin-card { background: #151924; border: 1px solid #252c39; border-radius: 16px; padding: 20px; }
        .mail-admin-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .mail-admin-grid .full { grid-column: span 2; }
        .mail-admin-field { display: flex; flex-direction: column; gap: 6px; }
        .mail-admin-field input { height: 42px; border-radius: 10px; border: 1px solid #2a3343; background: #0f1320; color: #e8edf8; padding: 0 12px; }
        .mail-admin-actions { display: flex; gap: 10px; margin-top: 16px; }
        .mail-admin-msg { margin-bottom: 12px; padding: 10px 12px; border-radius: 10px; }
        .mail-admin-msg.ok { background: #123026; color: #8af0c8; border: 1px solid #1a7257; }
        .mail-admin-msg.err { background: #331515; color: #fecaca; border: 1px solid #7f1d1d; }
        @media (max-width: 700px) {
            .mail-admin-grid { grid-template-columns: 1fr; }
            .mail-admin-grid .full { grid-column: auto; }
        }
    </style>
</head>
<body>
    <script>
        try {
            const settings = JSON.parse(localStorage.getItem('dashboard_settings_v1') || '{}');
            if (settings.lightTheme) {
                document.body.classList.add('theme-light');
            }
        } catch (_) {}
    </script>
    <div class="mail-admin-wrap">
        <div class="mail-admin-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <h1 style="margin:0; font-size:24px;">Тестовая отправка чеков</h1>
                <a href="/subscriptions.php" class="add-btn is-ghost">Назад</a>
            </div>

            <?php if ($message !== ''): ?>
                <div class="mail-admin-msg <?php echo $success ? 'ok' : 'err'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="mail-admin-grid">
                    <label class="mail-admin-field">
                        <span>Email получателя</span>
                        <input type="email" name="recipient_email" value="<?php echo htmlspecialchars($form['recipient_email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </label>

                    <label class="mail-admin-field">
                        <span>Имя получателя</span>
                        <input type="text" name="recipient_name" value="<?php echo htmlspecialchars($form['recipient_name'], ENT_QUOTES, 'UTF-8'); ?>">
                    </label>

                    <label class="mail-admin-field">
                        <span>Провайдер</span>
                        <input type="text" name="provider_name" value="<?php echo htmlspecialchars($form['provider_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </label>

                    <label class="mail-admin-field">
                        <span>Сервис</span>
                        <input type="text" name="service_name" value="<?php echo htmlspecialchars($form['service_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </label>

                    <label class="mail-admin-field">
                        <span>Тариф</span>
                        <input type="text" name="plan_name" value="<?php echo htmlspecialchars($form['plan_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </label>

                    <label class="mail-admin-field">
                        <span>Сумма (₽)</span>
                        <input type="number" step="0.01" min="0" name="amount" value="<?php echo htmlspecialchars($form['amount'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </label>

                    <label class="mail-admin-field">
                        <span>Дата чека</span>
                        <input type="datetime-local" name="created_at" value="<?php echo htmlspecialchars($form['created_at'], ENT_QUOTES, 'UTF-8'); ?>">
                    </label>

                    <label class="mail-admin-field">
                        <span>Следующее списание</span>
                        <input type="date" name="next_billing_date" value="<?php echo htmlspecialchars($form['next_billing_date'], ENT_QUOTES, 'UTF-8'); ?>">
                    </label>

                    <label class="mail-admin-field full">
                        <span>Тема письма</span>
                        <input type="text" name="subject" value="<?php echo htmlspecialchars($form['subject'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </label>
                </div>

                <div class="mail-admin-actions">
                    <button type="submit" class="add-btn">Отправить тестовый чек</button>
                    <a class="add-btn is-ghost" href="/subscriptions.php">К подпискам</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
