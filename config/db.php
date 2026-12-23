<?php
declare(strict_types=1);

// Database configuration for XAMPP (default root user with empty password)
define('DB_HOST', getenv('RP_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('RP_DB_NAME') ?: 'royal_palace_queue');
define('DB_USER', getenv('RP_DB_USER') ?: 'root');
define('DB_PASS', getenv('RP_DB_PASS') !== false ? getenv('RP_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance and initializes schema + seed rows if needed.
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Attempt to create the database automatically on first run
        $serverDsn = sprintf('mysql:host=%s;charset=%s', DB_HOST, DB_CHARSET);
        $serverPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
        $serverPdo->exec(
            'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
        );
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    ensureSchema($pdo);
    return $pdo;
}

/**
 * Ensures required tables and initial Royal Palace seed data exist.
 */
function ensureSchema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admins` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(50) NOT NULL UNIQUE,
            `password_hash` VARCHAR(255) NOT NULL,
            `full_name` VARCHAR(100) NOT NULL DEFAULT 'Royal Palace Admin',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `queue_tokens` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `token_number` VARCHAR(10) NOT NULL UNIQUE,
            `customer_name` VARCHAR(120) NOT NULL,
            `mobile_number` VARCHAR(25) DEFAULT '',
            `service_type` VARCHAR(80) NOT NULL DEFAULT 'Restaurant',
            `timing` VARCHAR(20) NOT NULL,
            `status` ENUM('Serving', 'Waiting', 'Completed') NOT NULL DEFAULT 'Waiting',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `served_at` TIMESTAMP NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `queue_settings` (
            `setting_key` VARCHAR(50) PRIMARY KEY,
            `setting_value` VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `notification_logs` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `token_number` VARCHAR(10) NOT NULL,
            `customer_name` VARCHAR(120) NOT NULL,
            `mobile_number` VARCHAR(25) NOT NULL,
            `channel` ENUM('click_to_chat', 'cloud_api') NOT NULL DEFAULT 'click_to_chat',
            `delivery_status` VARCHAR(40) NOT NULL DEFAULT 'opened',
            `message_text` TEXT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($adminCount === 0) {
        $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash, full_name) VALUES (?, ?, ?)');
        $stmt->execute(['admin', password_hash('royal123', PASSWORD_DEFAULT), 'Royal Palace Manager']);
    }

    $tokenCount = (int) $pdo->query('SELECT COUNT(*) FROM queue_tokens')->fetchColumn();
    if ($tokenCount === 0) {
        $seed = [
            ['A012', 'Likitha', '+919876543210', 'Restaurant', '11:30 AM', 'Serving'],
            ['A013', 'Usha', '+919876543211', 'Room Service', '11:35 AM', 'Waiting'],
            ['A014', 'Maggi', '+919876543212', 'Banquet', '11:40 AM', 'Waiting'],
            ['A015', 'Jyostna', '+919876543213', 'Restaurant', '11:45 AM', 'Waiting'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO queue_tokens (token_number, customer_name, mobile_number, service_type, timing, status) VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($seed as $row) {
            $stmt->execute($row);
        }
    }

    $settingsCount = (int) $pdo->query('SELECT COUNT(*) FROM queue_settings')->fetchColumn();
    if ($settingsCount === 0) {
        $stmt = $pdo->prepare('INSERT IGNORE INTO queue_settings (setting_key, setting_value) VALUES (?, ?)');
        $stmt->execute(['next_token_number', '16']);
    }
}
