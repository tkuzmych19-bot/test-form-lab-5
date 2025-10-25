<?php 
// public/_header.php 

// 1. Запускаємо ініціалізацію (сесія, composer, dotenv)
require_once __DIR__ . '/../src/bootstrap.php'; 

// 2. Зберігаємо флеш-повідомлення у змінну для подальшого використання.
// Функція get_flash() доступна завдяки Composer!
$flash_messages = get_flash();
?> 
<!doctype html> 
<html lang="uk"> 
<head> 
    <meta charset="utf-8"> 
    <meta name="viewport" content="width=device-width,initial-scale=1"> 
    <title>Firebase Form</title> 
    <link rel="stylesheet" href="styles.css"> 
</head> 
<body> 
    <header class="container"> 
        <h1>Firebase Form (Realtime Database)</h1> 
        <hr> 
    </header> 
    <main class="container"> 
        <?php foreach ($flash_messages as $f): ?> 
            <div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div> 
        <?php endforeach; ?>