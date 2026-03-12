<?php
session_start();
require_once 'functions.php';

$user = null;
$payments = [];
$totalMonth = 0.0;
$totalYear = 0.0;

if (isset($_SESSION['user_id'])) {
    $user = getUserById((int)$_SESSION['user_id']);
    if ($user) {
        global $pdo;
        $stmt = $pdo->prepare('
            SELECT p.payment_date, p.amount, s.service_name, s.plan_name
            FROM payments p
            JOIN subscriptions s ON s.id = p.subscription_id
            WHERE s.user_id = ?
            ORDER BY p.payment_date DESC, p.id DESC
            LIMIT 100
        ');
        $stmt->execute([(int)$_SESSION['user_id']]);
        $payments = $stmt->fetchAll();

        $stmtMonth = $pdo->prepare('
            SELECT COALESCE(SUM(p.amount), 0) total
            FROM payments p
            JOIN subscriptions s ON s.id = p.subscription_id
            WHERE s.user_id = ?
              AND DATE_FORMAT(p.payment_date, "%Y-%m") = DATE_FORMAT(CURDATE(), "%Y-%m")
        ');
        $stmtMonth->execute([(int)$_SESSION['user_id']]);
        $totalMonth = (float)($stmtMonth->fetch()['total'] ?? 0);

        $stmtYear = $pdo->prepare('
            SELECT COALESCE(SUM(p.amount), 0) total
            FROM payments p
            JOIN subscriptions s ON s.id = p.subscription_id
            WHERE s.user_id = ?
              AND YEAR(p.payment_date) = YEAR(CURDATE())
        ');
        $stmtYear->execute([(int)$_SESSION['user_id']]);
        $totalYear = (float)($stmtYear->fetch()['total'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Расходы - ПодпискаХаб</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/scss/style.css">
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
<div class="app">
    <aside class="sidebar">
        <div class="logo">
            <span class="icon">📦</span>
            <h1>ПодпискаХаб</h1>
        </div>
        <nav class="menu">
            <a href="/index.php" class="menu-item"><i class="fa-solid fa-house"></i><span>Главная</span></a>
            <a href="/subscriptions.php" class="menu-item"><i class="fa-solid fa-credit-card"></i><span>Мои подписки</span></a>
            <a href="/expenses.php" class="menu-item active"><i class="fa-solid fa-chart-line"></i><span>Расходы</span></a>
            <a href="/analytics.php" class="menu-item"><i class="fa-solid fa-chart-pie"></i><span>Аналитика</span></a>
            <a href="/settings.php" class="menu-item"><i class="fa-solid fa-gear"></i><span>Настройки</span></a>
            <a href="/profile.php" class="menu-item"><i class="fa-solid fa-user"></i><span>Профиль</span></a>
        </nav>
        <div class="user-profile">
            <div class="avatar-placeholder"><i class="fa-solid fa-user"></i></div>
            <div class="profile-info">
                <p class="name"><?php echo $user ? htmlspecialchars($user['name']) : 'Гость'; ?></p>
                <p class="email"><?php echo $user ? htmlspecialchars($user['email']) : 'Войдите в аккаунт'; ?></p>
            </div>
        </div>
    </aside>

    <main class="main">
        <header class="header">
            <div class="mobile-toggle"><button id="menu-toggle" type="button">☰</button></div>
            <div class="search"><i class="fa-solid fa-chart-line"></i><input type="text" value="История расходов" readonly></div>
        </header>

        <section class="subscriptions-overview">
            <article class="overview-card">
                <p class="overview-label">За месяц</p>
                <h2><?php echo number_format($totalMonth, 0, '.', ' '); ?> ₽</h2>
            </article>
            <article class="overview-card">
                <p class="overview-label">За год</p>
                <h2><?php echo number_format($totalYear, 0, '.', ' '); ?> ₽</h2>
            </article>
        </section>

        <section class="subscriptions-panel">
            <div class="subscriptions-panel-top">
                <h2 style="margin:0;">Последние платежи</h2>
            </div>
            <div class="subscriptions-grid subscriptions-page-grid">
                <?php if (!$payments): ?>
                    <article class="sub-card sub-card-extended">
                        <p class="empty-description">Платежей пока нет.</p>
                    </article>
                <?php else: ?>
                    <?php foreach ($payments as $payment): ?>
                        <article class="sub-card sub-card-extended">
                            <div class="sub-header">
                                <div class="sub-logo-placeholder"><i class="fa-solid fa-receipt"></i></div>
                                <div>
                                    <h3><?php echo htmlspecialchars($payment['service_name']); ?></h3>
                                    <p class="plan"><?php echo htmlspecialchars($payment['plan_name']); ?></p>
                                </div>
                            </div>
                            <div class="sub-footer">
                                <span><?php echo date('d.m.Y', strtotime($payment['payment_date'])); ?></span>
                                <span class="price"><?php echo number_format((float)$payment['amount'], 0, '.', ' '); ?> ₽</span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>

<script>
const sidebar = document.querySelector('.sidebar');
const menuToggle = document.getElementById('menu-toggle');
menuToggle?.addEventListener('click', () => {
    const open = !sidebar?.classList.contains('mobile-open');
    sidebar?.classList.toggle('mobile-open', open);
    document.body.classList.toggle('sidebar-open', open);
});
document.addEventListener('click', (event) => {
    if (window.innerWidth > 1024) return;
    if (!sidebar?.classList.contains('mobile-open')) return;
    const inSidebar = event.target.closest('.sidebar');
    const inToggle = event.target.closest('#menu-toggle');
    if (!inSidebar && !inToggle) {
        sidebar?.classList.remove('mobile-open');
        document.body.classList.remove('sidebar-open');
    }
});
</script>
</body>
</html>
