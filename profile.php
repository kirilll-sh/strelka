<?php
session_start();
require_once 'functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$user = null;
$subscriptions = [];
$monthlyTotal = 0;

if (isset($_SESSION['user_id'])) {
    $user = getUserById($_SESSION['user_id']);
    if ($user) {
        $subscriptions = getUserSubscriptions((int)$_SESSION['user_id']);
        $monthlyTotal = (float)getTotalMonthlyPrice((int)$_SESSION['user_id']);
    }
}

if (!$user) {
    session_unset();
    session_destroy();
    header('Location: /login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - ПодпискаХаб</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/scss/style.css">
    <style>
        .imap-settings-card {
            width: 100%;
            border: 1px solid rgba(34, 211, 238, 0.35);
            box-shadow: 0 18px 40px rgba(2, 132, 199, 0.15) inset, 0 12px 30px rgba(0, 0, 0, 0.18);
        }

        .imap-settings-title {
            letter-spacing: 0.06em;
            text-transform: uppercase;
            font-weight: 700;
        }

        .imap-settings-form {
            display: grid;
            gap: 14px;
            max-width: 620px;
            margin-top: 8px;
        }

        .imap-field {
            display: grid;
            gap: 7px;
        }

        .imap-field span {
            font-weight: 600;
            color: #d4d4d8;
        }

        .imap-input {
            height: 48px;
            border-radius: 13px;
            border: 1px solid rgba(56, 189, 248, 0.3);
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.92) 0%, rgba(2, 6, 23, 0.94) 100%);
            color: #f8fafc;
            padding: 0 14px;
            font-size: 1rem;
            transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
        }

        .imap-input:focus {
            outline: none;
            border-color: rgba(34, 211, 238, 0.8);
            box-shadow: 0 0 0 4px rgba(34, 211, 238, 0.15);
            transform: translateY(-1px);
        }

        .imap-hint {
            margin: 2px 0 0;
            color: #9ca3af;
            font-size: 13px;
        }

        .imap-actions {
            display: flex;
            gap: 12px;
            align-items: center;
            margin-top: 2px;
        }

        .imap-save-btn {
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 12px;
            box-shadow: 0 12px 24px rgba(20, 184, 166, 0.25);
        }

        .imap-status {
            font-size: 13px;
            color: #9ca3af;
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
        <div class="logo">
            <span class="icon">📦</span>
            <h1>ПодпискаХаб</h1>
        </div>
        <nav class="menu">
            <a href="/index.php" class="menu-item"><i class="fa-solid fa-house"></i><span>Главная</span></a>
            <a href="/subscriptions.php" class="menu-item"><i class="fa-solid fa-credit-card"></i><span>Мои подписки</span></a>
            <a href="/expenses.php" class="menu-item"><i class="fa-solid fa-chart-line"></i><span>Расходы</span></a>
            <a href="/analytics.php" class="menu-item"><i class="fa-solid fa-chart-pie"></i><span>Аналитика</span></a>
            <a href="/settings.php" class="menu-item"><i class="fa-solid fa-gear"></i><span>Настройки</span></a>
            <a href="/profile.php" class="menu-item active"><i class="fa-solid fa-user"></i><span>Профиль</span></a>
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
            <div class="search"><i class="fa-solid fa-user"></i><input type="text" value="Профиль пользователя" readonly></div>
        </header>

        <section class="subscriptions-overview">
            <article class="overview-card">
                <p class="overview-label">Имя</p>
                <h2 style="font-size:2rem;"><?php echo $user ? htmlspecialchars($user['name']) : 'Гость'; ?></h2>
            </article>
            <article class="overview-card">
                <p class="overview-label">Почта</p>
                <h2 style="font-size:1.5rem;line-height:1.2;"><?php echo $user ? htmlspecialchars($user['email']) : '—'; ?></h2>
            </article>
        </section>

        <section class="subscriptions-overview">
            <article class="overview-card">
                <p class="overview-label">Активных подписок</p>
                <h2><?php echo count(array_filter($subscriptions, fn($s) => ($s['status'] ?? '') === 'active')); ?></h2>
            </article>
            <article class="overview-card">
                <p class="overview-label">Траты в месяц</p>
                <h2><?php echo number_format($monthlyTotal, 0, '.', ' '); ?> ₽</h2>
            </article>
        </section>

        <section class="subscriptions-overview">
            <article class="overview-card imap-settings-card">
                <p class="overview-label imap-settings-title">IMAP (Gmail) для импорта чеков</p>
                <form id="mailSettingsForm" class="imap-settings-form">
                    <label class="imap-field">
                        <span>IMAP user (email)</span>
                        <input
                            type="email"
                            name="imap_user"
                            value="<?php echo htmlspecialchars((string)($user['imap_user'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="your@gmail.com"
                            class="imap-input"
                        >
                    </label>
                    <label class="imap-field">
                        <span>IMAP password (App Password)</span>
                        <input
                            type="password"
                            name="imap_password"
                            value=""
                            placeholder="16-символьный App Password"
                            class="imap-input"
                        >
                    </label>
                    <p class="imap-hint">
                        Оставьте пароль пустым, если не хотите менять текущий.
                    </p>
                    <div class="imap-actions">
                        <button
                            id="saveMailSettingsBtn"
                            type="submit"
                            class="add-btn imap-save-btn"
                        >
                            Сохранить IMAP
                        </button>
                        <span id="mailSettingsStatus" class="imap-status"></span>
                    </div>
                </form>
            </article>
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

const mailForm = document.getElementById('mailSettingsForm');
const saveBtn = document.getElementById('saveMailSettingsBtn');
const statusNode = document.getElementById('mailSettingsStatus');

mailForm?.addEventListener('submit', async (event) => {
    event.preventDefault();

    const formData = new FormData(mailForm);
    const payload = {
        imap_user: String(formData.get('imap_user') || '').trim(),
        imap_password: String(formData.get('imap_password') || '').trim()
    };

    try {
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.textContent = 'Сохранение...';
        }
        if (statusNode) {
            statusNode.textContent = '';
        }

        const response = await fetch('/api/update-mail-settings.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const data = await response.json();
        if (!data.success) {
            throw new Error(data.message || 'Ошибка сохранения');
        }

        const passwordInput = mailForm.querySelector('[name="imap_password"]');
        if (passwordInput) {
            passwordInput.value = '';
        }

        if (statusNode) {
            statusNode.style.color = '#10b981';
            statusNode.textContent = 'Сохранено';
        }
    } catch (error) {
        if (statusNode) {
            statusNode.style.color = '#ef4444';
            statusNode.textContent = error.message || 'Ошибка сохранения';
        }
    } finally {
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Сохранить IMAP';
        }
    }
});
</script>
</body>
</html>
