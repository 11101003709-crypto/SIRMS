<?php

require_once __DIR__ . '/config.php';

$dsn = "mysql:host={$dbHost};port={$port};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);

} catch (PDOException $e) {
    error_log('SIRMS database error: ' . $e->getMessage());
    exit('Sorry, SIRMS cannot reach the database right now.');
}