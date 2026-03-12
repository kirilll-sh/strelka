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
    <title>Мои подписки - ПодпискаХаб</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/scss/style.css">
    <style>
        .payments-calendar {
            margin: 8px 0 16px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            padding: 12px;
            background: rgba(255, 255, 255, 0.02);
        }

        .payments-calendar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .payments-calendar-header strong {
            font-size: 0.95rem;
            text-transform: capitalize;
        }

        .payments-calendar-nav {
            width: 30px;
            height: 30px;
            border: none;
            border-radius: 8px;
            color: #fff;
            background: rgba(249, 115, 22, 0.18);
            cursor: pointer;
        }

        .payments-calendar-weekdays,
        .payments-calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 6px;
        }

        .payments-calendar-weekdays {
            margin-bottom: 6px;
        }

        .payments-calendar-weekdays span {
            text-align: center;
            font-size: 0.75rem;
            color: #a1a1aa;
        }

        .payments-calendar-cell {
            min-height: 52px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(255, 255, 255, 0.015);
            padding: 5px 6px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 3px;
        }

        .payments-calendar-cell .day {
            font-size: 0.8rem;
            color: #d4d4d8;
        }

        .payments-calendar-cell .amount {
            font-size: 0.68rem;
            line-height: 1.1;
            color: #f97316;
            font-weight: 600;
        }

        .payments-calendar-cell.is-paid {
            border-color: rgba(249, 115, 22, 0.35);
            background: rgba(249, 115, 22, 0.08);
        }

        .payments-calendar-cell.is-empty {
            border-color: transparent;
            background: transparent;
        }

        .payments-calendar-empty {
            margin: 0;
            color: #a1a1aa;
        }

        .subscriptions-empty .empty-cta-btn {
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 1px solid rgba(34, 211, 238, 0.28);
            background: linear-gradient(135deg, #12d6d0 0%, #16b6ff 100%);
            color: #ffffff;
            box-shadow: 0 14px 34px rgba(22, 182, 255, 0.25), 0 8px 22px rgba(20, 184, 166, 0.28);
            padding: 14px 26px;
            min-height: 58px;
            border-radius: 9999px;
            font-size: 1.05rem;
            letter-spacing: 0.01em;
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }

        .subscriptions-empty .empty-cta-btn .plus-mark {
            position: relative;
            width: 20px;
            height: 20px;
            flex: 0 0 20px;
            display: inline-block;
        }

        .subscriptions-empty .empty-cta-btn .plus-mark::before,
        .subscriptions-empty .empty-cta-btn .plus-mark::after {
            content: "";
            position: absolute;
            left: 50%;
            top: 50%;
            background: rgba(255, 255, 255, 0.96);
            border-radius: 9999px;
            transform: translate(-50%, -50%);
        }

        .subscriptions-empty .empty-cta-btn .plus-mark::before {
            width: 18px;
            height: 3px;
        }

        .subscriptions-empty .empty-cta-btn .plus-mark::after {
            width: 3px;
            height: 18px;
        }

        .subscriptions-empty .empty-cta-btn::before {
            content: "";
            position: absolute;
            top: -40%;
            left: -30%;
            width: 44%;
            height: 180%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.28), transparent);
            transform: rotate(18deg);
            transition: transform 0.5s ease;
        }

        .subscriptions-empty .empty-cta-btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.04);
            box-shadow: 0 18px 40px rgba(22, 182, 255, 0.32), 0 10px 28px rgba(20, 184, 166, 0.3);
        }

        .subscriptions-empty .empty-cta-btn:hover::before {
            transform: translateX(235%) rotate(18deg);
        }

        .subscriptions-empty .empty-cta-btn:active {
            transform: translateY(0);
            filter: brightness(0.98);
        }

        body.theme-light .subscriptions-empty .empty-cta-btn {
            border-color: rgba(14, 165, 233, 0.35);
            box-shadow: 0 12px 28px rgba(14, 165, 233, 0.28);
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
    <?php
    require_once 'functions.php';

    $user = null;
    $subscriptions = [];

    if (isset($_SESSION['user_id'])) {
        $user = getUserById($_SESSION['user_id']);
        if ($user) {
            $subscriptions = getUserSubscriptions($_SESSION['user_id']);
        }
    }
    $isAdmin = $user && strtolower(trim((string)$user['name'])) === 'admin';
    ?>

    <div class="app">
        <aside class="sidebar">
            <div class="logo">
                <span class="icon">📦</span>
                <h1>ПодпискаХаб</h1>
            </div>

            <nav class="menu">
                <a href="/index.php" class="menu-item">
                    <i class="fa-solid fa-house"></i>
                    <span>Главная</span>
                </a>
                <a href="/subscriptions.php" class="menu-item active">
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

        <main class="main subscriptions-page">
            <header class="header subscriptions-page-header">
                <div class="mobile-toggle">
                    <button id="menu-toggle" type="button">☰</button>
                </div>
                <div class="subscriptions-page-heading">
                    <h1>Мои подписки</h1>
                    <p>Управление, аналитика и действия по каждой подписке в одном месте.</p>
                </div>

                <div class="subscriptions-page-actions">
                    <?php if ($isAdmin): ?>
                        <a href="/admin-mail-panel.php" class="add-btn is-ghost">
                            <i class="fa-solid fa-envelope"></i> Тест чеков
                        </a>
                    <?php endif; ?>
                    <a href="/PAY/pay.php" class="add-btn is-ghost">
                        <i class="fa-solid fa-wallet"></i> Оплатить
                    </a>
                    <button type="button" class="add-btn is-ghost" id="syncSubscriptionsBtn">
                        <i class="fa-solid fa-rotate"></i> Синхронизировать
                    </button>
                    <button type="button" class="add-btn" id="openUpsertSubscriptionBtn">
                        <i class="fa-solid fa-plus"></i> Добавить подписку
                    </button>
                </div>
            </header>

            <section class="subscriptions-overview">
                <article class="overview-card">
                    <p class="overview-label">Сумма в месяц</p>
                    <h2 id="overviewMonthlyTotal">0 ₽</h2>
                </article>
                <article class="overview-card">
                    <p class="overview-label">Прогноз на год</p>
                    <h2 id="overviewYearlyTotal">0 ₽</h2>
                </article>
            </section>

            <section class="subscriptions-panel">
                <div class="subscriptions-panel-top">
                    <div class="search subscriptions-page-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="subscriptionsSearchInput" placeholder="Поиск по названию, плану, категории...">
                    </div>
                    <div class="filter-group" id="subscriptionsFilters">
                        <button type="button" class="filter-btn is-active" data-filter="all">Все</button>
                        <button type="button" class="filter-btn" data-filter="active">Активные</button>
                        <button type="button" class="filter-btn" data-filter="paused">Пауза</button>
                        <button type="button" class="filter-btn" data-filter="cancelled">Отмененные</button>
                    </div>
                </div>

                <div class="subscriptions-grid subscriptions-page-grid" id="subscriptionsCardsGrid"></div>

                <div class="subscriptions-empty" id="subscriptionsPageEmpty" hidden>
                    <i class="fa-solid fa-inbox"></i>
                    <p class="empty-title">Подписки не найдены</p>
                    <p class="empty-description">Измените фильтр/поиск или добавьте новую подписку.</p>
                    <button type="button" class="add-btn empty-cta-btn" id="openUpsertSubscriptionBtnEmpty">
                        <span class="plus-mark" aria-hidden="true"></span> Добавить подписку
                    </button>
                </div>
            </section>
        </main>
    </div>

    <div class="modal" id="subscriptionUpsertModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="subscriptionUpsertTitle">Добавить подписку</h2>
                <button class="modal-close" id="closeSubscriptionUpsertModal" type="button">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="subscriptionUpsertForm" class="modal-form">
                <input type="hidden" name="subscription_id" value="">

                <div class="form-group">
                    <label>Название сервиса</label>
                    <input type="text" name="service_name" required placeholder="Яндекс Плюс">
                </div>

                <div class="form-group">
                    <label>Логотип (URL)</label>
                    <input type="url" name="logo_url" placeholder="https://example.com/logo.png">
                </div>

                <div class="form-group">
                    <label>Название плана</label>
                    <input type="text" name="plan_name" required placeholder="Premium">
                </div>

                <div class="form-group">
                    <label>Стоимость (₽)</label>
                    <input type="number" name="price" required min="0" step="0.01" placeholder="499">
                </div>

                <div class="form-group form-inline-2">
                    <div>
                        <label>Период</label>
                        <select name="billing_period">
                            <option value="monthly">Ежемесячно</option>
                            <option value="yearly">Ежегодно</option>
                        </select>
                    </div>
                    <div>
                        <label>Следующее списание</label>
                        <input type="date" name="next_billing_date" required>
                    </div>
                </div>

                <div class="form-group form-inline-2">
                    <div>
                        <label>Дата начала</label>
                        <input type="date" name="start_date">
                    </div>
                    <div>
                        <label>Дата окончания</label>
                        <input type="date" name="end_date">
                    </div>
                </div>

                <div class="form-group form-inline-2">
                    <div>
                        <label>Категория</label>
                        <select name="category">
                            <option value="streaming">Стриминг</option>
                            <option value="software">Софт</option>
                            <option value="vpn">VPN</option>
                            <option value="music">Музыка</option>
                            <option value="other" selected>Другое</option>
                        </select>
                    </div>
                    <div>
                        <label>Статус</label>
                        <select name="status" required>
                            <option value="active">Активна</option>
                            <option value="paused">Пауза</option>
                            <option value="cancelled">Отменена</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Ссылка для отмены/поддержки (опционально)</label>
                    <input type="url" name="cancel_url" placeholder="https://service.example/cancel">
                </div>

                <div class="form-group">
                    <label>Email поддержки (опционально)</label>
                    <input type="email" name="support_email" placeholder="support@service.example">
                </div>

                <div class="form-group">
                    <label>Заметки</label>
                    <input type="text" name="notes" placeholder="Семейный тариф, списание с карты ***1234">
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" id="cancelSubscriptionUpsertModal">Отмена</button>
                    <button type="submit" class="btn-submit">Сохранить</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="subscriptionDetailsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Детали подписки</h2>
                <button class="modal-close" id="closeSubscriptionDetailsModal" type="button">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal-form subscription-details" id="subscriptionDetailsContent"></div>
        </div>
    </div>

    <script>
        const subscriptionsPageData = {
            isUserLogged: <?php echo $user ? 'true' : 'false'; ?>,
            subscriptions: <?php echo json_encode($subscriptions, JSON_UNESCAPED_UNICODE); ?>
        };
    </script>
    <script src="/js/subscriptions.js"></script>
</body>

</html>
