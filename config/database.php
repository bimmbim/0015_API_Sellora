<?php

$local = file_exists(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];
defined('DB_HOST') || define('DB_HOST', $local['db_host'] ?? '127.0.0.1');
defined('DB_NAME') || define('DB_NAME', $local['db_name'] ?? 'sellora');
defined('DB_USER') || define('DB_USER', $local['db_user'] ?? 'root');
defined('DB_PASS') || define('DB_PASS', $local['db_pass'] ?? '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Tidak dapat terhubung ke database',
    ]);
    exit;
}

function getPDO(): PDO
{
    global $pdo;
    return $pdo;
}
