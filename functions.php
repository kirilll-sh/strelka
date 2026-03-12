<?php
// =============================================
// 2. functions.php
// =============================================
require_once 'config.php';

function ensureUserImapColumns(): bool {
    global $pdo;

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'imap_user'");
        $hasImapUser = (bool)$stmt->fetch();

        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'imap_password'");
        $hasImapPassword = (bool)$stmt->fetch();

        if (!$hasImapUser) {
            $pdo->exec("ALTER TABLE users ADD COLUMN imap_user VARCHAR(190) NULL AFTER avatar_url");
        }

        if (!$hasImapPassword) {
            $pdo->exec("ALTER TABLE users ADD COLUMN imap_password VARCHAR(255) NULL AFTER imap_user");
        }

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function ensureSubscriptionColumns(): bool {
    global $pdo;

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM subscriptions LIKE 'billing_period'");
        $hasBillingPeriod = (bool)$stmt->fetch();

        $stmt = $pdo->query("SHOW COLUMNS FROM subscriptions LIKE 'category'");
        $hasCategory = (bool)$stmt->fetch();

        $stmt = $pdo->query("SHOW COLUMNS FROM subscriptions LIKE 'cancel_url'");
        $hasCancelUrl = (bool)$stmt->fetch();

        $stmt = $pdo->query("SHOW COLUMNS FROM subscriptions LIKE 'support_email'");
        $hasSupportEmail = (bool)$stmt->fetch();

        if (!$hasBillingPeriod) {
            $pdo->exec("ALTER TABLE subscriptions ADD COLUMN billing_period ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly' AFTER price");
        }

        if (!$hasCategory) {
            $pdo->exec("ALTER TABLE subscriptions ADD COLUMN category ENUM('streaming','software','vpn','music','other') NOT NULL DEFAULT 'other' AFTER billing_period");
        }

        if (!$hasCancelUrl) {
            $pdo->exec("ALTER TABLE subscriptions ADD COLUMN cancel_url VARCHAR(500) NULL AFTER logo_url");
        }

        if (!$hasSupportEmail) {
            $pdo->exec("ALTER TABLE subscriptions ADD COLUMN support_email VARCHAR(190) NULL AFTER cancel_url");
        }

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Получить данные пользователя по ID
function getUserById($user_id) {
    global $pdo;
    try {
        ensureUserImapColumns();
        $stmt = $pdo->prepare('SELECT id, name, email, avatar_url, imap_user FROM users WHERE id = ?');
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

// Выход из аккаунта
function logout() {
    session_destroy();
    header("Location: /index.php");
    exit;
}

// Получить все подписки пользователя
function getUserSubscriptions($user_id) {
    global $pdo;
    try {
        ensureSubscriptionColumns();
        $stmt = $pdo->prepare('
            SELECT id, service_name, plan_name, price, billing_period, category, next_billing_date, status, logo_url, cancel_url, support_email
            FROM subscriptions
            WHERE user_id = ?
            ORDER BY next_billing_date ASC
        ');
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

// Получить общую сумму подписок в месяц
function getTotalMonthlyPrice($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('
            SELECT COALESCE(SUM(price), 0) as total
            FROM subscriptions
            WHERE user_id = ? AND status = "active"
        ');
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    } catch (PDOException $e) {
        return 0;
    }
}

// Получить платежи за последние 6 месяцев
function getLastSixMonthsPayments($user_id) {
    global $pdo;
    try {
        $monthsMap = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthKey = date('Y-m', strtotime("first day of -$i month"));
            $monthsMap[$monthKey] = 0.0;
        }

        // Берем фактические платежи пользователя
        $stmt = $pdo->prepare('
            SELECT 
                DATE_FORMAT(p.payment_date, "%Y-%m") as month,
                SUM(p.amount) as total
            FROM payments p
            JOIN subscriptions s ON p.subscription_id = s.id
            WHERE s.user_id = ? 
              AND p.payment_date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), "%Y-%m-01")
            GROUP BY DATE_FORMAT(p.payment_date, "%Y-%m")
            ORDER BY month ASC
        ');
        $stmt->execute([$user_id]);
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            $month = $row['month'] ?? '';
            $total = isset($row['total']) ? (float)$row['total'] : 0.0;
            if (isset($monthsMap[$month])) {
                $monthsMap[$month] = max(0.0, $total);
            }
        }

        $result = [];
        foreach ($monthsMap as $month => $value) {
            $result[] = [
                'month' => $month,
                'total' => round($value, 2)
            ];
        }

        return $result;
    } catch (PDOException $e) {
        return [];
    }
}

// Получить распределение по сервисам (для графика)
function getSubscriptionsByService($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('
            SELECT service_name, SUM(price) as total_price
            FROM subscriptions
            WHERE user_id = ? AND status = "active"
            GROUP BY service_name
            ORDER BY total_price DESC
        ');
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

// Отменить (пометить как cancelled) подписку пользователя
function deleteUserSubscription($user_id, $subscription_id) {
    global $pdo;

    try {
        $checkStmt = $pdo->prepare('SELECT id, status FROM subscriptions WHERE id = ? AND user_id = ? LIMIT 1');
        $checkStmt->execute([(int)$subscription_id, (int)$user_id]);
        $subscription = $checkStmt->fetch();

        if (!$subscription) {
            return false;
        }

        if ($subscription['status'] === 'cancelled') {
            return true;
        }

        $stmt = $pdo->prepare('UPDATE subscriptions SET status = "cancelled" WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$subscription_id, (int)$user_id]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

