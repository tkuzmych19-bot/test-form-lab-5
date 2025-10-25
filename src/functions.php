<?php 
// src/functions.php 
declare(strict_types=1); 

// Підключення файлу з функцією database(), яка налаштовує з'єднання з Firebase
require_once __DIR__ . '/firebase_database.php'; 

// ===========================================
// 1. ЗАГАЛЬНІ ФУНКЦІЇ-ХЕЛПЕРИ (ЕКРАНУВАННЯ, FLASH, CSRF)
// ===========================================

// Функція екранування HTML (захист від XSS)
function e(?string $s): string 
{ 
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); 
} 
 
// Функції для роботи з flash повідомленнями (зберігаються у сесії)
function set_flash(string $t, string $m): void 
{ 
    $_SESSION['flash'][] = ['type' => $t, 'msg' => $m]; 
} 
 
function get_flash(): array 
{ 
    $f = $_SESSION['flash'] ?? []; 
    unset($_SESSION['flash']); 
    return $f; 
} 
 
// CSRF захист (генерування токену)
function csrf_token(): string 
{ 
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); 
    return $_SESSION['csrf']; 
} 
 
// CSRF захист (перевірка токену)
function csrf_check(): void 
{ 
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { 
        $token = $_POST['_token'] ?? ''; 
        if (!hash_equals($_SESSION['csrf'] ?? '', $token)) { 
            http_response_code(403); 
            exit('CSRF validation failed.'); 
        } 
    } 
} 

// ===========================================
// 2. БІЗНЕС-ЛОГІКА (ВАЛІДАЦІЯ ТА РОБОТА З FIREBASE)
// ===========================================

// Валідація даних форми
function validate_submission(array $d): array 
{ 
    $err = []; 
    $name = trim($d['name'] ?? ''); 
    $email = trim($d['email'] ?? ''); 
    $msg = trim($d['message'] ?? ''); 
      
    if ($name === '' || mb_strlen($name) < 2) { 
        $err[] = 'Імʼя мін. 2 символи.'; 
    } 
    // Email необов'язковий, але якщо є, то має бути коректним
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { 
        $err[] = 'Некоректний email.'; 
    } 
    if ($msg === '' || mb_strlen($msg) < 3) { 
        $err[] = 'Повідомлення мін. 3 символи.'; 
    } 
      
    return $err; 
} 

// Створення нового запису в Firebase Realtime Database
function create_submission(array $d): string 
{ 
    $db = database(); 
    $data = [ 
        'name' => $d['name'], 
        'email' => $d['email'] ?: null, 
        'message' => $d['message'], 
        'ip' => $_SERVER['REMOTE_ADDR'] ?? null, 
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null, 
        'created_at' => date('Y-m-d H:i:s'), 
    ]; 
    // .push() додає запис з автоматично згенерованим ID
    $ref = $db->getReference('guestbook')->push($data); 
    return $ref->getKey(); 
} 
 
// Отримання списку записів з Firebase
function list_submissions(int $limit = 20): array 
{ 
    $db = database(); 
    $snapshot = $db->getReference('guestbook')->getSnapshot(); 
    $rows = []; 
    $data = $snapshot->getValue() ?? []; 
   
    // Змінюємо порядок на зворотний (новіші перші)
    $data = array_reverse($data, true); 
 
    // Обмежуємо кількість записів
    $data = array_slice($data, 0, $limit, true); 
      
    foreach ($data as $key => $value) { 
        $rows[] = [ 
            'id' => $key, 
            'name' => (string)($value['name'] ?? ''), 
            'email' => (string)($value['email'] ?? ''), 
            'message' => (string)($value['message'] ?? ''), 
            'created_at' => (string)($value['created_at'] ?? ''), 
        ]; 
    } 
    return $rows; 
}