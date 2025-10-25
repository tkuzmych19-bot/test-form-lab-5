<?php
// src/firebase_database.php

use Kreait\Firebase\Factory;
use Kreait\Firebase\Database;
use Kreait\Firebase\Exception\FirebaseException;

/**
 * Ініціалізує та повертає об'єкт Firebase Database.
 * @throws Exception Якщо змінні оточення не встановлені або файл ключа не знайдено.
 */
function get_firebase_db(): Database
{
    // Змінні оточення завантажені у bootstrap.php
    $credentialsPath = $_ENV['FIREBASE_CREDENTIALS'] ?? null;
    $databaseUrl = $_ENV['FIREBASE_DATABASE_URL'] ?? null;

    if (!$credentialsPath || !$databaseUrl) {
        throw new Exception("Необхідні змінні оточення (FIREBASE_CREDENTIALS або FIREBASE_DATABASE_URL) не встановлені.");
    }
    
    // ВИПРАВЛЕННЯ ШЛЯХУ:
    // __DIR__ . '/../' веде до кореневої папки проєкту (LAB5-FIREBASE-FORM).
    // Ми просто об'єднуємо його зі змінною $credentialsPath (яка має бути "secrets/service-account.json").
    $fullCredentialsPath = __DIR__ . '/../' . $credentialsPath;
    
    // Перевірка існування файлу (додано для кращої діагностики)
    if (!file_exists($fullCredentialsPath)) {
         throw new Exception("Файл облікового запису Firebase не знайдено за шляхом: " . $fullCredentialsPath);
    }

    $factory = (new Factory())
        ->withServiceAccount($fullCredentialsPath) 
        ->withDatabaseUri($databaseUrl);

    return $factory->createDatabase();
}

/**
 * Отримує останні повідомлення із Firebase Realtime Database.
 * @param int $limit Максимальна кількість записів.
 * @return array Масив записів.
 * @throws Throwable
 */
function list_submissions(int $limit = 20): array
{
    $database = get_firebase_db();
    $reference = $database->getReference('submissions');

    // Запит: обмежити кількість, сортувати за ключем
    $snapshot = $reference
        ->orderByKey() 
        ->limitToLast($limit)
        ->getSnapshot();

    $rows = $snapshot->getValue();
    
    if (empty($rows)) {
        return [];
    }

    $results = [];
    foreach ($rows as $key => $data) {
        $data['id'] = $key;
        // Ключ використовується як ідентифікатор та умовний "час створення"
        $data['created_at'] = date('Y-m-d H:i:s', $data['timestamp'] ?? strtotime($key)); // Краще використовувати timestamp, якщо він є
        
        $results[] = $data;
    }

    // Перевертаємо масив, щоб найновіші повідомлення були зверху
    return array_reverse($results); 
}

/**
 * Зберігає нове повідомлення у Firebase Realtime Database.
 * @param array $data Дані для збереження (name, email, message).
 * @return string Унікальний ключ (ID) створеного запису.
 * @throws Throwable
 */
function create_submission(array $data): string
{
    $database = get_firebase_db();

    // Очищення та підготовка даних перед збереженням
    $clean_data = [
        'name' => htmlspecialchars($data['name'] ?? '', ENT_QUOTES),
        'email' => htmlspecialchars($data['email'] ?? '', ENT_QUOTES),
        'message' => htmlspecialchars($data['message'] ?? '', ENT_QUOTES),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        'timestamp' => time(), 
    ];

    // Додаємо новий запис до колекції 'submissions'
    $newPost = $database
        ->getReference('submissions')
        ->push($clean_data);

    // Повертаємо ID (ключ) новоствореного запису
    return $newPost->getKey();
}