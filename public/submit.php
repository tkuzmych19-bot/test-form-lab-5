<?php 
// public/submit.php 

// Підключаємо ЗАГОЛОВОК, який ініціалізує bootstrap та функції.
include __DIR__ . '/_header.php'; 

// 1. ПЕРЕВІРКА БЕЗПЕКИ: CSRF
csrf_check(); 

// 2. Отримання та очищення даних з форми 
$data = [ 
    'name' => trim($_POST['name'] ?? ''), 
    'email' => trim($_POST['email'] ?? ''), 
    'message' => trim($_POST['message'] ?? '')
]; 

// 3. Валідація даних 
$errors = validate_submission($data); 
if (!empty($errors)) { 
    // Повідомлення про помилку та перенаправлення
    $msg = 'Помилка валідації: <ul><li>' . implode('</li><li>', $errors) . '</li></ul>';
    
    // Коректний порядок аргументів (повідомлення, тип)
    set_flash($msg, 'error'); 
    
    header('Location: index.php'); 
    exit; 
} 

// 4. Збереження в Firebase 
try { 
    $id = create_submission($data); 
    
    // Коректний порядок аргументів (повідомлення, тип)
    set_flash('Повідомлення успішно додано! ID: ' . substr($id, -4), 'success'); 
} catch (Throwable $e) { 
    // Коректний порядок аргументів (повідомлення, тип)
    set_flash('Помилка збереження: ' . $e->getMessage(), 'error'); 
} 

// 5. Перенаправлення назад на форму 
header('Location: index.php');
exit;