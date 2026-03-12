<?php
session_start();
require_once 'config.php';

// Получить данные из формы
$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

// Массив ошибок
$errors = [];

// Валидация
if (empty($name)) {
    $errors[] = "Введите имя";
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Введите корректный email";
}

if (empty($password) || strlen($password) < 6) {
    $errors[] = "Пароль должен быть не менее 6 символов";
}

if ($password !== $password_confirm) {
    $errors[] = "Пароли не совпадают";
}

// Если есть ошибки, вернуть на форму
if (!empty($errors)) {
    $_SESSION['register_errors'] = $errors;
    $_SESSION['form_data'] = [
        'name' => htmlspecialchars($name),
        'email' => htmlspecialchars($email)
    ];
    header("Location: /register.php");
    exit;
}

// Проверить, не существует ли такой пользователь
try {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        $_SESSION['register_errors'] = ["Пользователь с таким email уже существует"];
        $_SESSION['form_data'] = [
            'name' => htmlspecialchars($name),
            'email' => htmlspecialchars($email)
        ];
        header("Location: /register.php");
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['register_errors'] = ["Ошибка базы данных"];
    header("Location: /register.php");
    exit;
}

// Создать пользователя
try {
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare('
        INSERT INTO users (name, email, password_hash, avatar_url) 
        VALUES (?, ?, ?, ?)
    ');
    
    // Используем аватар по умолчанию (генерируем URL)
    $avatar_url = "https://ui-avatars.com/api/?name=" . urlencode($name) . "&background=14b8a6&color=fff";
    
    $stmt->execute([$name, $email, $password_hash, $avatar_url]);
    
    // Получить ID созданного пользователя
    $user_id = $pdo->lastInsertId();
    
    // Установить сессию
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    
    // Очистить ошибки и данные формы
    unset($_SESSION['register_errors']);
    unset($_SESSION['form_data']);
    
    // Перенаправить на главную
    header("Location: /index.php");
    exit;
    
} catch (PDOException $e) {
    $_SESSION['register_errors'] = ["Ошибка при создании аккаунта: " . $e->getMessage()];
    $_SESSION['form_data'] = [
        'name' => htmlspecialchars($name),
        'email' => htmlspecialchars($email)
    ];
    header("Location: /register.php");
    exit;
}
?>
