<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ПодпискаХаб</title>
    <link>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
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
    <?php
        require_once 'functions.php';
        
        $user = null;
        $subscriptions = [];
        $totalMonthlyPrice = 0;
        $serviceStats = [];
        $monthlyPayments = [];
        
        if(isset($_SESSION['user_id'])) {
            $user = getUserById($_SESSION['user_id']);
            if($user) {
                $subscriptions = getUserSubscriptions($_SESSION['user_id']);
                $totalMonthlyPrice = getTotalMonthlyPrice($_SESSION['user_id']);
                $serviceStats = getSubscriptionsByService($_SESSION['user_id']);
                $monthlyPayments = getLastSixMonthsPayments($_SESSION['user_id']);
            }
        }
    ?>
    <div class="app" id="zone">
        <aside class="sidebar">
            <div class="logo">
                <span class="icon">📦</span>
                <h1>ПодпискаХаб</h1>
            </div>

            <nav class="menu">
                <a href="#" class="menu-item active" id="menu-toggle-side">
                    <i class="fa-solid fa-house"></i>
                    <span>Главная</span>
                </a>
                <a href="/subscriptions.php" class="menu-item">
                    <i class="fa-solid fa-credit-card"></i>
                    <span>Мои подписки</span>
                </a>
                <a href="/expenses.php" class="menu-item">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Расходы</span>
                </a>
                <a href="/analytics.php" class="menu-item">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Аналитика</span>
                </a>
                <a href="/settings.php" class="menu-item">
                    <i class="fa-solid fa-gear"></i>
                    <span>Настройки</span>
                </a>
                <a href="/profile.php" class="menu-item">
                    <i class="fa-solid fa-user"></i>
                    <span>Профиль</span>
                </a>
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
                <div class="mobile-toggle">
                    <button id="menu-toggle">☰</button>
                </div>
                <div class="search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="subscriptionSearch" placeholder="Поиск подписок...">
                </div>
                <div class="header-right">
                    <div class="notifications" id="notificationsBell">
                        <i class="fa-solid fa-bell"></i>
                        <span class="badge" id="notificationsBadge">0</span>

                        <div class="notifications-panel" id="notificationsPanel" hidden>
                            <div class="notifications-panel-header">
                                <h3>Скорые списания</h3>
                                <button type="button" id="markNotificationsRead">Отметить все</button>
                            </div>
                            <div class="notifications-panel-list" id="notificationsList"></div>
                        </div>
                    </div>
                    <div class="user">
                        <?php
                            if($user) {
                        ?>
                            <button class="user-menu-toggle">
                                <img src="<?php echo htmlspecialchars($user['avatar_url']); ?>" alt="<?php echo htmlspecialchars($user['name']); ?>" class="user-avatar">
                                <span class="user-name"><?php echo htmlspecialchars($user['name']); ?></span>
                            </button>
                            
                            <div class="user-menu">
                                <a href="/profile.php" class="menu-item">
                                    <i class="fa-solid fa-user"></i>
                                    <span>Профиль</span>
                                </a>
                                <a href="/settings.php" class="menu-item">
                                    <i class="fa-solid fa-gear"></i>
                                    <span>Настройки</span>
                                </a>
                                <hr class="menu-divider">
                                <a href="/logout.php" class="menu-item logout">
                                    <i class="fa-solid fa-sign-out-alt"></i>
                                    <span>Выход</span>
                                </a>
                            </div>
                        <?php
                            } else {
                        ?>
                            <a href="/register.php" class="login-button">
                                <i class="fa-solid fa-user"></i>
                                <span>Войти</span>
                            </a>
                        <?php
                            }
                        ?>
                    </div>
                </div>
            </header>

            <section class="balance-section">
                <div class="balance-card">
                    <div class="balance-header">
                        <div class="balance-title">
                            <p>Всего подписок в месяц</p>
                            <span class="growth"><?php echo count($subscriptions) > 0 ? '✓ ' . count($subscriptions) . ' подписок' : '○ нет подписок'; ?></span>
                        </div>
                    </div>
                    <div class="balance-amount"><?php echo number_format($totalMonthlyPrice, 0, '.', ' '); ?> ₽</div>

                    <div class="chart-container">
                        <canvas id="donutChart"></canvas>
                    </div>

                    <div class="legend" id="donutLegend">
                        <?php if(count($serviceStats) > 0): ?>
                            <?php foreach($serviceStats as $stat): ?>
                                <div class="legend-item">
                                    <span class="dot" style="background: hsl(<?php echo (array_search($stat['service_name'], array_column($serviceStats, 'service_name')) * 60) % 360; ?>, 70%, 50%)"></span>
                                    <span><?php echo htmlspecialchars($stat['service_name']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: #a1a1aa;">Добавьте первую подписку</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="line-card">
                    <p class="chart-title">Расходы по месяцам</p>
                    <div class="line-chart-wrap">
                        <canvas id="lineChart"></canvas>
                    </div>
                </div>
            </section>

            <section class="subscriptions">
                <div class="section-header">
                    <div>
                        <h2>Мои подписки</h2>
                        <p class="subscriptions-subtitle">Управляйте и отслеживайте все ваши подписки</p>
                    </div>
                    <div class="dashboard-subscriptions-actions">
                        <a class="add-btn is-ghost" href="/PAY/pay.php">
                            <i class="fa-solid fa-wallet"></i> Оплатить
                        </a>
                        <a class="add-btn secondary" href="/subscriptions.php">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Открыть вкладку
                        </a>
                        <button class="add-btn js-open-add" type="button">
                            <i class="fa-solid fa-plus"></i> Добавить
                        </button>
                    </div>
                </div>
                <div class="subscriptions-toolbar">
                    <div class="filter-group" id="subscriptionFilters">
                        <button type="button" class="filter-btn is-active" data-filter="all">Все</button>
                        <button type="button" class="filter-btn" data-filter="active">Активные</button>
                        <button type="button" class="filter-btn" data-filter="paused">Пауза</button>
                        <button type="button" class="filter-btn" data-filter="cancelled">Отмененные</button>
                    </div>
                    <p class="subscriptions-count" id="subscriptionsCount">0 подписок</p>
                </div>

                <div class="subscriptions-grid" id="subscriptionsGrid"></div>

                <div class="subscriptions-empty" id="subscriptionsEmpty" hidden>
                    <i class="fa-solid fa-inbox"></i>
                    <p class="empty-title">Подписок не найдено</p>
                    <p class="empty-description">Измените фильтр/поиск или добавьте новую подписку.</p>
                    <button class="add-btn js-open-add" type="button">
                        <i class="fa-solid fa-plus"></i> Добавить подписку
                    </button>
                </div>
            </section>
        </main>
    </div>

    <div class="settings-popover-backdrop" id="settingsPopoverBackdrop" hidden></div>
    <div class="settings-popover" id="settingsPopover" hidden>
        <div class="settings-popover-header">
            <h3>Настройки</h3>
            <button type="button" class="settings-close-btn" id="settingsPopoverClose" aria-label="Закрыть настройки">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <label class="settings-switch-row">
            <span class="settings-switch-label">Светлая тема</span>
            <span class="settings-switch">
                <input type="checkbox" id="settingLightTheme">
                <span class="settings-switch-track"></span>
            </span>
        </label>

        <label class="settings-switch-row">
            <span class="settings-switch-label">Уведомления</span>
            <span class="settings-switch">
                <input type="checkbox" id="settingNotifications">
                <span class="settings-switch-track"></span>
            </span>
        </label>

        <label class="settings-select-row">
            <span class="settings-switch-label">Валюта</span>
            <select id="settingCurrency" class="settings-currency-select">
                <option value="RUB">RUB (₽)</option>
                <option value="USD">USD ($)</option>
                <option value="EUR">EUR (€)</option>
            </select>
        </label>
    </div>

    <!-- Модальное окно добавления подписки -->
    <div class="modal" id="addSubscriptionModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Добавить подписку</h2>
                <button class="modal-close" id="closeModal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="subscriptionForm" class="modal-form">
                <div class="form-group">
                    <label>Название сервиса</label>
                    <input type="text" name="service_name" placeholder="Netflix, Яндекс+" required>
                </div>

                <div class="form-group">
                    <label>Логотип (URL)</label>
                    <input type="url" name="logo_url" placeholder="https://example.com/logo.png">
                </div>

                <div class="form-group">
                    <label>Название плана</label>
                    <input type="text" name="plan_name" placeholder="Standard, Premium" required>
                </div>

                <div class="form-group">
                    <label>Цена в месяц (₽)</label>
                    <input type="number" name="price" placeholder="499" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label>Дата следующего платежа</label>
                    <input type="date" name="next_billing_date" required>
                </div>

                <div class="form-group">
                    <label>Статус</label>
                    <select name="status" required>
                        <option value="active">Активна</option>
                        <option value="paused">Приостановлена</option>
                        <option value="cancelled">Отменена</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Ссылка для отмены/поддержки (опционально)</label>
                    <input type="url" name="cancel_url" placeholder="https://service.example/cancel">
                </div>

                <div class="form-group">
                    <label>Email поддержки (опционально)</label>
                    <input type="email" name="support_email" placeholder="support@service.example">
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" id="cancelModal">Отмена</button>
                    <button type="submit" class="btn-submit">Добавить подписку</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Данные для графиков из БД
        const chartData = {
            serviceStats: <?php echo json_encode($serviceStats); ?>,
            monthlyPayments: <?php echo json_encode($monthlyPayments); ?>,
            initialSubscriptions: <?php echo json_encode($subscriptions, JSON_UNESCAPED_UNICODE); ?>,
            isUserLogged: <?php echo $user ? 'true' : 'false'; ?>
        };
    </script>

    <script src="/js/index.js"></script>
</body>

</html>

