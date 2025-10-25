<?php
// src/flash_helpers.php

// === 1. Функції Flash-повідомлень ===

/**
 * Встановлює флеш-повідомлення у сесію.
 */
function set_flash(string $message, string $type = 'info'): void
{
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
    $_SESSION['flash'][] = [
        'msg' => $message,
        'type' => $type,
    ];
}

/**
 * Отримує всі флеш-повідомлення з сесії та ОЧИЩАЄ їх.
 */
function get_flash(): array
{
    if (isset($_SESSION['flash'])) {
        $messages = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $messages;
    }
    return [];
}

/**
 * Функція для екранування (HTML-escaping) виводу. Запобігає XSS.
 */
function e(?string $string): string
{
    if (is_null($string)) {
        return '';
    }
    return htmlspecialchars($string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


// === 2. Функції CSRF-захисту ===

/**
 * Генерує новий CSRF-токен та повертає його значення.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        // Генеруємо випадковий рядок
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Перевіряє CSRF-токен у POST-запиті.
 * Якщо токен відсутній або не збігається, припиняє роботу скрипта з помилкою 403.
 */
function csrf_check(): void
{
    // Якщо це не POST-запит, перевірка токена не потрібна
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    
    $is_valid = isset($_SESSION['csrf_token']) && 
                 isset($_POST['_token']) && // Зверніть увагу: у вашій формі поле називається "_token"
                 $_SESSION['csrf_token'] === $_POST['_token'];

    if (!$is_valid) {
        http_response_code(403);
        die('Помилка безпеки: CSRF Token Mismatch. Доступ заборонено.');
    }
    
    // Токен збігся — видаляємо його, щоб запобігти повторному використанню
    unset($_SESSION['csrf_token']);
}

// === 3. Функції Валідації ===

/**
 * Валідує дані форми.
 *
 * @param array $data Масив даних ($_POST).
 * @return array Порожній масив, якщо валідація успішна; масив помилок в іншому випадку.
 */
function validate_submission(array $data): array
{
    $errors = [];

    // Перевірка імені
    if (empty($data['name'])) {
        $errors['name'] = 'Поле "Імʼя" є обовʼязковим.';
    } elseif (strlen($data['name']) > 100) {
        $errors['name'] = 'Імʼя занадто довге.';
    }

    // Перевірка повідомлення
    if (empty($data['message'])) {
        $errors['message'] = 'Поле "Повідомлення" є обовʼязковим.';
    } elseif (strlen($data['message']) > 500) {
        $errors['message'] = 'Повідомлення занадто довге.';
    }
    
    // Перевірка Email (якщо він наданий)
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введіть коректну адресу електронної пошти.';
    }

    return $errors;
}