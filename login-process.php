<?php
session_start();
require_once 'config.php';

// Получить данные из формы
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

// Массив ошибок
$errors = [];

// Валидация
if (empty($email)) {
    $errors[] = "Введите email";
}

if (empty($password)) {
    $errors[] = "Введите пароль";
}

// Если есть ошибки
if (!empty($errors)) {
    $_SESSION['login_errors'] = $errors;
    header("Location: /login.php");
    exit;
}

// Проверить пользователя в БД
try {
    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, avatar_url FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['login_errors'] = ["Пользователь с таким email не найден"];
        header("Location: /login.php");
        exit;
    }
    
    // Проверить пароль
    if (!password_verify($password, $user['password_hash'])) {
        $_SESSION['login_errors'] = ["Неверный пароль"];
        header("Location: /login.php");
        exit;
    }
    
    // Успешный вход - установить сессию
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_avatar'] = $user['avatar_url'];
    
    // Перенаправить на главную
    header("Location: /index.php");
    exit;
    
} catch (PDOException $e) {
    $_SESSION['login_errors'] = ["Ошибка базы данных"];
    header("Location: /login.php");
    exit;
}
?>
