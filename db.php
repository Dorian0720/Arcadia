<?php
// change credentials to match your XAMPP / MySQL
$DB_HOST = '127.0.0.1';
$DB_NAME = 'arcadia';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (Throwable $e) {
    // message court pour dev local — n'exposez pas en production
    die('Erreur DB: ' . $e->getMessage());
}