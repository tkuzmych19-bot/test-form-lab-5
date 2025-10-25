<?php
// src/bootstrap.php

// 1. АВТОЗАВАНТАЖЕННЯ. ЦЕ МАЄ БУТИ ПЕРШИМ!
require_once __DIR__ . '/../vendor/autoload.php';

// 1.1. ПІДКЛЮЧЕННЯ ФУНКЦІЙ-ХЕЛПЕРІВ
require_once __DIR__ . '/flash_helpers.php';     // Всі хелпери (get_flash, csrf_check)
require_once __DIR__ . '/firebase_database.php'; // <-- Використовуємо ваш існуючий файл

// 2. Запуск сесії для Flash-повідомлень та CSRF-токену.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Завантаження змінних оточення з файлу .env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();