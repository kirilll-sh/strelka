<?php
session_start();
require_once 'functions.php';

$user = null;
if (isset($_SESSION['user_id'])) {
    $user = getUserById((int)$_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройки - ПодпискаХаб</title>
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
        <div class="logo"><span class="icon">📦</span><h1>ПодпискаХаб</h1></div>
        <nav class="menu">
            <a href="/index.php" class="menu-item"><i class="fa-solid fa-house"></i><span>Главная</span></a>
            <a href="/subscriptions.php" class="menu-item"><i class="fa-solid fa-credit-card"></i><span>Мои подписки</span></a>
            <a href="/expenses.php" class="menu-item"><i class="fa-solid fa-chart-line"></i><span>Расходы</span></a>
            <a href="/analytics.php" class="menu-item"><i class="fa-solid fa-chart-pie"></i><span>Аналитика</span></a>
            <a href="/settings.php" class="menu-item active"><i class="fa-solid fa-gear"></i><span>Настройки</span></a>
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
            <div class="search"><i class="fa-solid fa-gear"></i><input type="text" value="Настройки интерфейса" readonly></div>
        </header>

        <section class="subscriptions-panel">
            <div class="subscriptions-panel-top">
                <h2 style="margin:0;">Общие настройки</h2>
            </div>
            <div class="modal-form" style="padding:0;">
                <label class="settings-switch-row">
                    <span class="settings-switch-label">Светлая тема</span>
                    <span class="settings-switch">
                        <input type="checkbox" id="settingsPageLightTheme">
                        <span class="settings-switch-track"></span>
                    </span>
                </label>

                <label class="settings-switch-row">
                    <span class="settings-switch-label">Уведомления</span>
                    <span class="settings-switch">
                        <input type="checkbox" id="settingsPageNotifications" checked>
                        <span class="settings-switch-track"></span>
                    </span>
                </label>

                <label class="settings-select-row">
                    <span class="settings-switch-label">Валюта по умолчанию</span>
                    <select id="settingsPageCurrency" class="settings-currency-select">
                        <option value="RUB">RUB (₽)</option>
                        <option value="USD">USD ($)</option>
                        <option value="EUR">EUR (€)</option>
                    </select>
                </label>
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

const lightThemeCheckbox = document.getElementById('settingsPageLightTheme');
const notificationsCheckbox = document.getElementById('settingsPageNotifications');
const currencySelect = document.getElementById('settingsPageCurrency');
const storageKey = 'dashboard_settings_v1';
let state = { lightTheme: false, notifications: true, currency: 'RUB' };

try {
    const parsed = JSON.parse(localStorage.getItem(storageKey) || '{}');
    state = {
        lightTheme: Boolean(parsed.lightTheme),
        notifications: parsed.notifications !== false,
        currency: ['RUB', 'USD', 'EUR'].includes(parsed.currency) ? parsed.currency : 'RUB'
    };
} catch (_) {}

lightThemeCheckbox.checked = state.lightTheme;
notificationsCheckbox.checked = state.notifications;
currencySelect.value = state.currency;
document.body.classList.toggle('theme-light', state.lightTheme);

function saveState() {
    localStorage.setItem(storageKey, JSON.stringify(state));
    document.body.classList.toggle('theme-light', state.lightTheme);
}

lightThemeCheckbox.addEventListener('change', (e) => {
    state.lightTheme = Boolean(e.target.checked);
    saveState();
});
notificationsCheckbox.addEventListener('change', (e) => {
    state.notifications = Boolean(e.target.checked);
    saveState();
});
currencySelect.addEventListener('change', (e) => {
    state.currency = e.target.value || 'RUB';
    saveState();
});
</script>
</body>
</html>
