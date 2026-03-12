<?php
session_start();
require_once 'functions.php';

$user = null;
$isLoggedIn = isset($_SESSION['user_id']);

$defaultDateTo = date('Y-m-d');
$defaultDateFrom = date('Y-m-d', strtotime('-29 days'));

$dateFrom = isset($_GET['date_from']) ? trim((string)$_GET['date_from']) : $defaultDateFrom;
$dateTo = isset($_GET['date_to']) ? trim((string)$_GET['date_to']) : $defaultDateTo;

$fromDate = DateTime::createFromFormat('Y-m-d', $dateFrom);
$toDate = DateTime::createFromFormat('Y-m-d', $dateTo);

if (!$fromDate || $fromDate->format('Y-m-d') !== $dateFrom) {
    $dateFrom = $defaultDateFrom;
    $fromDate = DateTime::createFromFormat('Y-m-d', $dateFrom);
}

if (!$toDate || $toDate->format('Y-m-d') !== $dateTo) {
    $dateTo = $defaultDateTo;
    $toDate = DateTime::createFromFormat('Y-m-d', $dateTo);
}

if ($fromDate > $toDate) {
    $temp = $dateFrom;
    $dateFrom = $dateTo;
    $dateTo = $temp;
    $fromDate = DateTime::createFromFormat('Y-m-d', $dateFrom);
    $toDate = DateTime::createFromFormat('Y-m-d', $dateTo);
}

$interval = $fromDate->diff($toDate);
$periodDays = (int)$interval->days + 1;

$summary = [
    'total_amount' => 0.0,
    'payments_count' => 0,
    'services_count' => 0,
];
$topService = '-';
$dailyLabels = [];
$dailyValues = [];
$serviceLabels = [];
$serviceValues = [];

if ($isLoggedIn) {
    $user = getUserById((int)$_SESSION['user_id']);
    if ($user) {
        global $pdo;

        $summaryStmt = $pdo->prepare('
            SELECT
                COALESCE(SUM(p.amount), 0) AS total_amount,
                COUNT(*) AS payments_count,
                COUNT(DISTINCT s.service_name) AS services_count
            FROM payments p
            JOIN subscriptions s ON s.id = p.subscription_id
            WHERE s.user_id = ?
              AND p.payment_date BETWEEN ? AND ?
        ');
        $summaryStmt->execute([(int)$_SESSION['user_id'], $dateFrom, $dateTo]);
        $summaryData = $summaryStmt->fetch();

        $summary['total_amount'] = isset($summaryData['total_amount']) ? (float)$summaryData['total_amount'] : 0.0;
        $summary['payments_count'] = isset($summaryData['payments_count']) ? (int)$summaryData['payments_count'] : 0;
        $summary['services_count'] = isset($summaryData['services_count']) ? (int)$summaryData['services_count'] : 0;

        $dailyStmt = $pdo->prepare('
            SELECT p.payment_date, SUM(p.amount) AS total
            FROM payments p
            JOIN subscriptions s ON s.id = p.subscription_id
            WHERE s.user_id = ?
              AND p.payment_date BETWEEN ? AND ?
            GROUP BY p.payment_date
            ORDER BY p.payment_date ASC
        ');
        $dailyStmt->execute([(int)$_SESSION['user_id'], $dateFrom, $dateTo]);
        $dailyRows = $dailyStmt->fetchAll();

        $dailyMap = [];
        foreach ($dailyRows as $row) {
            $dailyMap[$row['payment_date']] = (float)$row['total'];
        }

        $cursor = clone $fromDate;
        $toInclusive = clone $toDate;
        while ($cursor <= $toInclusive) {
            $dayKey = $cursor->format('Y-m-d');
            $dailyLabels[] = $cursor->format('d.m');
            $dailyValues[] = isset($dailyMap[$dayKey]) ? round($dailyMap[$dayKey], 2) : 0;
            $cursor->modify('+1 day');
        }

        $serviceStmt = $pdo->prepare('
            SELECT s.service_name, SUM(p.amount) AS total
            FROM payments p
            JOIN subscriptions s ON s.id = p.subscription_id
            WHERE s.user_id = ?
              AND p.payment_date BETWEEN ? AND ?
            GROUP BY s.service_name
            ORDER BY total DESC
        ');
        $serviceStmt->execute([(int)$_SESSION['user_id'], $dateFrom, $dateTo]);
        $serviceRows = $serviceStmt->fetchAll();

        foreach ($serviceRows as $index => $row) {
            $serviceLabels[] = (string)$row['service_name'];
            $serviceValues[] = round((float)$row['total'], 2);
            if ($index === 0) {
                $topService = (string)$row['service_name'];
            }
        }
    }
}

$averageCheck = $summary['payments_count'] > 0
    ? $summary['total_amount'] / $summary['payments_count']
    : 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Аналитика - ПодпискаХаб</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="/scss/style.css">
    <style>
        .analytics-toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
            padding: 16px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.02);
        }
        .analytics-filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
        }
        .analytics-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .analytics-field label {
            font-size: 0.8rem;
            color: #a1a1aa;
        }
        .analytics-field input {
            min-width: 170px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            background: rgba(11, 17, 32, 0.65);
            color: #fff;
            padding: 8px 10px;
            font-family: inherit;
        }
        .analytics-submit {
            height: 40px;
            border-radius: 10px;
            border: none;
            padding: 0 14px;
            color: #fff;
            font-weight: 600;
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            cursor: pointer;
        }
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-top: 16px;
        }
        .analytics-card {
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.02);
            padding: 16px;
        }
        .analytics-card h3 {
            margin: 0 0 12px 0;
            font-size: 1rem;
            color: #f4f4f5;
        }
        .analytics-canvas-wrap {
            position: relative;
            min-height: 280px;
        }
        .analytics-empty {
            color: #a1a1aa;
            font-size: 0.95rem;
            margin: 4px 0 0 0;
        }
        @media (max-width: 1024px) {
            .analytics-grid {
                grid-template-columns: 1fr;
            }
            .analytics-field input {
                min-width: 145px;
            }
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
<div class="app">
    <aside class="sidebar">
        <div class="logo"><span class="icon">📦</span><h1>ПодпискаХаб</h1></div>
        <nav class="menu">
            <a href="/index.php" class="menu-item"><i class="fa-solid fa-house"></i><span>Главная</span></a>
            <a href="/subscriptions.php" class="menu-item"><i class="fa-solid fa-credit-card"></i><span>Мои подписки</span></a>
            <a href="/expenses.php" class="menu-item"><i class="fa-solid fa-chart-line"></i><span>Расходы</span></a>
            <a href="/analytics.php" class="menu-item active"><i class="fa-solid fa-chart-pie"></i><span>Аналитика</span></a>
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
            <div class="search"><i class="fa-solid fa-chart-pie"></i><input type="text" value="Аналитика расходов" readonly></div>
        </header>

        <?php if (!$user): ?>
            <section class="subscriptions-panel">
                <div class="subscriptions-panel-top"><h2 style="margin:0;">Аналитика недоступна</h2></div>
                <article class="sub-card sub-card-extended">
                    <p class="empty-description">Войдите в аккаунт, чтобы увидеть аналитику расходов.</p>
                </article>
            </section>
        <?php else: ?>
            <section class="analytics-toolbar">
                <form class="analytics-filter-form" method="get" action="/analytics.php">
                    <div class="analytics-field">
                        <label for="date_from">Начало периода</label>
                        <input id="date_from" name="date_from" type="date" value="<?php echo htmlspecialchars($dateFrom); ?>">
                    </div>
                    <div class="analytics-field">
                        <label for="date_to">Конец периода</label>
                        <input id="date_to" name="date_to" type="date" value="<?php echo htmlspecialchars($dateTo); ?>">
                    </div>
                    <button type="submit" class="analytics-submit">Показать</button>
                </form>
                <div class="overview-label">Период: <?php echo (int)$periodDays; ?> дн.</div>
            </section>

            <section class="subscriptions-overview">
                <article class="overview-card">
                    <p class="overview-label">Сумма за период</p>
                    <h2><?php echo number_format($summary['total_amount'], 0, '.', ' '); ?> ₽</h2>
                </article>
                <article class="overview-card">
                    <p class="overview-label">Количество платежей</p>
                    <h2><?php echo (int)$summary['payments_count']; ?></h2>
                </article>
                <article class="overview-card">
                    <p class="overview-label">Средний чек</p>
                    <h2><?php echo number_format($averageCheck, 0, '.', ' '); ?> ₽</h2>
                </article>
                <article class="overview-card">
                    <p class="overview-label">Топ-сервис</p>
                    <h2 style="font-size: 1.5rem;"><?php echo htmlspecialchars($topService); ?></h2>
                </article>
            </section>

            <section class="analytics-grid">
                <article class="analytics-card">
                    <h3>Расходы по дням</h3>
                    <?php if ($summary['payments_count'] === 0): ?>
                        <p class="analytics-empty">Нет платежей в выбранном периоде.</p>
                    <?php else: ?>
                        <div class="analytics-canvas-wrap"><canvas id="dailyExpensesChart"></canvas></div>
                    <?php endif; ?>
                </article>
                <article class="analytics-card">
                    <h3>Распределение по сервисам</h3>
                    <?php if (count($serviceValues) === 0): ?>
                        <p class="analytics-empty">Нет данных для диаграммы по сервисам.</p>
                    <?php else: ?>
                        <div class="analytics-canvas-wrap"><canvas id="serviceBreakdownChart"></canvas></div>
                    <?php endif; ?>
                </article>
            </section>
        <?php endif; ?>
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

const analyticsData = {
    dailyLabels: <?php echo json_encode($dailyLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    dailyValues: <?php echo json_encode($dailyValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    serviceLabels: <?php echo json_encode($serviceLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    serviceValues: <?php echo json_encode($serviceValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
};

const dailyCtx = document.getElementById('dailyExpensesChart');
if (dailyCtx && analyticsData.dailyValues.length) {
    new Chart(dailyCtx, {
        type: 'line',
        data: {
            labels: analyticsData.dailyLabels,
            datasets: [{
                label: 'Расходы, ₽',
                data: analyticsData.dailyValues,
                borderColor: '#f97316',
                backgroundColor: 'rgba(249, 115, 22, 0.2)',
                pointRadius: 2,
                pointHoverRadius: 4,
                borderWidth: 2,
                fill: true,
                tension: 0.35
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: { ticks: { color: '#a1a1aa' }, grid: { color: 'rgba(255,255,255,0.06)' } },
                y: { ticks: { color: '#a1a1aa' }, grid: { color: 'rgba(255,255,255,0.06)' } }
            }
        }
    });
}

const serviceCtx = document.getElementById('serviceBreakdownChart');
if (serviceCtx && analyticsData.serviceValues.length) {
    const palette = [
        '#22d3ee', '#38bdf8', '#34d399', '#f59e0b', '#f97316',
        '#ef4444', '#a78bfa', '#f472b6', '#84cc16', '#14b8a6'
    ];
    const colors = analyticsData.serviceValues.map((_, i) => palette[i % palette.length]);
    const totalServiceAmount = analyticsData.serviceValues.reduce((sum, value) => sum + Number(value || 0), 0);

    const centerTextPlugin = {
        id: 'centerTextPlugin',
        afterDraw(chart) {
            const { ctx } = chart;
            const meta = chart.getDatasetMeta(0);
            if (!meta?.data?.length) {
                return;
            }
            const x = meta.data[0].x;
            const y = meta.data[0].y;

            ctx.save();
            ctx.textAlign = 'center';
            ctx.fillStyle = '#a1a1aa';
            ctx.font = '600 12px Inter, system-ui, sans-serif';
            ctx.fillText('Всего', x, y - 8);

            ctx.fillStyle = '#f8fafc';
            ctx.font = '700 18px Inter, system-ui, sans-serif';
            ctx.fillText(`${Math.round(totalServiceAmount).toLocaleString('ru-RU')} ₽`, x, y + 16);
            ctx.restore();
        }
    };

    new Chart(serviceCtx, {
        type: 'doughnut',
        data: {
            labels: analyticsData.serviceLabels,
            datasets: [{
                data: analyticsData.serviceValues,
                backgroundColor: colors,
                borderColor: '#0b1120',
                borderWidth: 3,
                borderRadius: 8,
                spacing: 2,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '58%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#e4e4e7',
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 10,
                        boxHeight: 10,
                        padding: 16,
                        font: { size: 13, weight: '600' }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(10, 15, 30, 0.95)',
                    borderColor: 'rgba(56, 189, 248, 0.35)',
                    borderWidth: 1,
                    titleColor: '#f8fafc',
                    bodyColor: '#cbd5e1',
                    displayColors: true,
                    callbacks: {
                        label(context) {
                            const value = Number(context.parsed || 0);
                            const percent = totalServiceAmount > 0
                                ? ((value / totalServiceAmount) * 100).toFixed(1)
                                : '0.0';
                            return `${context.label}: ${value.toLocaleString('ru-RU')} ₽ (${percent}%)`;
                        }
                    }
                }
            }
        },
        plugins: [centerTextPlugin]
    });
}
</script>
</body>
</html>
