<?php
// Placxia — Database Configuration
// To override credentials, create config/db.local.php with:
//   <?php $dbPass = 'your_password_here';

$dbHost = 'localhost';
$dbPort = '3306';
$dbName = 'placxia';
$dbUser = 'root';
$dbPass = '';  // default — overridden by db.local.php

// Load local overrides BEFORE defining constants
$localConfig = __DIR__ . '/db.local.php';
if (file_exists($localConfig)) {
    require_once $localConfig;
}

define('DB_HOST', $dbHost);
define('DB_PORT', $dbPort);
define('DB_NAME', $dbName);
define('DB_USER', $dbUser);
define('DB_PASS', $dbPass);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (\PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode([
                'error' => 'Database connection failed',
                'detail' => $e->getMessage(),
                'hint' => 'Check DB credentials in config/db.php or create config/db.local.php with your MySQL password. See README.md for setup instructions.'
            ]);
            exit;
        }
    }
    return $pdo;
}
