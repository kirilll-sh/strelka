<?php
// db.php

$host     = 'localhost';
$dbname   = 'podpiskahab';
$username = 'root';           // ← поменяй на своего пользователя
$password = '';               // ← поменяй на свой пароль
$charset  = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // В продакшене лучше логировать, а пользователю показывать красивую ошибку
    die("Ошибка подключения к БД: " . $e->getMessage());
}

// Теперь $pdo доступен везде, где подключается этот файл