<?php
// =============================================
// 1. config.php
// =============================================
$host     = 'localhost';
$dbname   = 'podpiskahab';
$username = 'root';           // ← поменяй на своего пользователя
$password = '';               // ← пароль от MySQL (обычно пустой в XAMPP)

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}
?>