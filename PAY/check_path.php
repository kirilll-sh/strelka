<?php
echo "__DIR__ = " . __DIR__ . "\n<br>";
echo "vendor в __DIR__: " . (file_exists(__DIR__ . '/vendor/autoload.php') ? 'НАЙДЕН' : 'НЕ НАЙДЕН') . "\n<br>";
echo "vendor в parent: " . (file_exists(__DIR__ . '/../vendor/autoload.php') ? 'НАЙДЕН' : 'НЕ НАЙДЕН');