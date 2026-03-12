<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/send_receipt.php';

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($userId <= 0) {
    header('Location: /register.php');
    exit;
}

$message = '';
$showSuccess = false;
$subscriptions = [];
$total = 0.0;
$userName = 'Клиент';
$userEmail = '';

try {
    $userStmt = $pdo->prepare('SELECT name, email FROM users WHERE id = ? LIMIT 1');
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $userName = (string)($user['name'] ?? $userName);
    $userEmail = (string)($user['email'] ?? '');

    $subStmt = $pdo->prepare('
        SELECT id, service_name, plan_name, price, next_billing_date
        FROM subscriptions
        WHERE user_id = ? AND status = "active"
        ORDER BY next_billing_date ASC, id ASC
    ');
    $subStmt->execute([$userId]);
    $subscriptions = $subStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($subscriptions as $subscription) {
        $total += (float)$subscription['price'];
    }
} catch (Throwable $e) {
    $message = 'Ошибка загрузки данных: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_now']) && !$message) {
    if (empty($subscriptions)) {
        $message = 'Нет активных подписок для оплаты.';
    } elseif ($userEmail === '') {
        $message = 'У пользователя не заполнен email.';
    } else {
        try {
            $pdo->beginTransaction();

            $insertPayment = $pdo->prepare('
                INSERT INTO payments (subscription_id, amount, payment_date)
                VALUES (?, ?, ?)
            ');
            $updateBilling = $pdo->prepare('
                UPDATE subscriptions
                SET next_billing_date = ?
                WHERE id = ? AND user_id = ?
            ');

            $today = (new DateTimeImmutable('today'))->format('Y-m-d');

            foreach ($subscriptions as &$subscription) {
                $subscriptionId = (int)$subscription['id'];
                $amount = (float)$subscription['price'];

                $insertPayment->execute([$subscriptionId, $amount, $today]);

                $currentDate = $subscription['next_billing_date'] ?: $today;
                $nextDate = (new DateTimeImmutable($currentDate))->modify('+1 month')->format('Y-m-d');
                $updateBilling->execute([$nextDate, $subscriptionId, $userId]);

                $subscription['next_billing_date'] = $nextDate;
            }
            unset($subscription);

            $pdo->commit();

            $sent = sendPurchaseReceipt($userEmail, $userName, $total, $subscriptions, [
                'user_id' => $userId
            ]);
            if ($sent) {
                $message = "Оплата проведена (демо). Чек отправлен на {$userEmail}.";
                $showSuccess = true;
            } else {
                $message = 'Оплата сохранена, но чек не отправлен. Проверьте SMTP.';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = 'Ошибка проведения оплаты: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оплата - ПодпискаХаб</title>
    <style>
        body { margin: 0; font-family: Inter, system-ui, sans-serif; background: #0b0f17; color: #e5e7eb; }
        .wrap { max-width: 760px; margin: 32px auto; padding: 0 16px; }
        .card { background: #131923; border: 1px solid #243041; border-radius: 16px; padding: 20px; }
        .top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
        .back { color: #8ca3bf; text-decoration: none; }
        h1 { margin: 0; font-size: 28px; }
        .sum { font-size: 34px; font-weight: 700; color: #22d3ee; margin: 12px 0 2px; }
        .muted { color: #9aa9bd; font-size: 14px; }
        .row { display: grid; grid-template-columns: 1fr auto; gap: 10px; padding: 12px 0; border-bottom: 1px solid #1f2a3a; }
        .row:last-child { border-bottom: 0; }
        .btn { margin-top: 16px; width: 100%; border: 0; border-radius: 12px; background: #14b8a6; color: #02241f; font-size: 17px; font-weight: 700; padding: 14px; cursor: pointer; }
        .btn:hover { filter: brightness(1.05); }
        .msg { margin-bottom: 14px; padding: 12px 14px; border-radius: 12px; }
        .ok { background: #0f2b24; border: 1px solid #155e4e; color: #6ee7c8; }
        .err { background: #2b1212; border: 1px solid #7f1d1d; color: #fecaca; }
    </style>
</head>
<body>
    <div class="wrap">
        <?php if ($message !== ''): ?>
            <div class="msg <?php echo $showSuccess ? 'ok' : 'err'; ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="top">
                <h1>Оплата подписок</h1>
                <a class="back" href="/index.php">← Назад</a>
            </div>

            <div class="sum"><?php echo number_format($total, 0, '', ' '); ?> ₽</div>
            <div class="muted">К оплате за текущий период</div>

            <div style="margin-top: 14px;">
                <?php if (empty($subscriptions)): ?>
                    <div class="muted">Активных подписок нет.</div>
                <?php else: ?>
                    <?php foreach ($subscriptions as $subscription): ?>
                        <div class="row">
                            <div>
                                <div><?php echo htmlspecialchars($subscription['service_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="muted"><?php echo htmlspecialchars($subscription['plan_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div><?php echo number_format((float)$subscription['price'], 0, '', ' '); ?> ₽</div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if (!$showSuccess): ?>
                <form method="post">
                    <button class="btn" type="submit" name="pay_now">Оплатить <?php echo number_format($total, 0, '', ' '); ?> ₽</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
