-- =============================================
-- Создание таблиц для ПодпискаХаб
-- =============================================

-- Таблица пользователей
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    avatar_url VARCHAR(500),
    imap_user VARCHAR(190) NULL,
    imap_password VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Таблица подписок
CREATE TABLE IF NOT EXISTS subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    service_name VARCHAR(100) NOT NULL,
    plan_name VARCHAR(100),
    price DECIMAL(10, 2) NOT NULL,
    billing_period ENUM('monthly', 'yearly') NOT NULL DEFAULT 'monthly',
    category ENUM('streaming', 'software', 'vpn', 'music', 'other') NOT NULL DEFAULT 'other',
    next_billing_date DATE,
    status ENUM('active', 'paused', 'cancelled') DEFAULT 'active',
    logo_url VARCHAR(500),
    cancel_url VARCHAR(500),
    support_email VARCHAR(190),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Таблица платежей
CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    subscription_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_payment (subscription_id, payment_date)
);

-- Индексы для оптимизации поиска
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_subscriptions_user_id ON subscriptions(user_id);
CREATE INDEX idx_payments_subscription_id ON payments(subscription_id);

-- Лог импорта чеков из почты
CREATE TABLE IF NOT EXISTS mail_receipt_imports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    message_uid VARCHAR(190) NOT NULL,
    message_id VARCHAR(255),
    receipt_id VARCHAR(120),
    status VARCHAR(30) NOT NULL,
    error_text VARCHAR(500),
    imported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_mail_user_uid (user_id, message_uid),
    KEY idx_mail_receipt_imports_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
