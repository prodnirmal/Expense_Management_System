<?php
/**
 * Database Configuration & Connection
 * Student Expense Management System
 * PHP + MySQL/MariaDB
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'expense_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Create and return PDO database connection.
 *
 * @return PDO
 */
function getDBConnection()
{
    static $pdo = null;

    // Return existing connection
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST .
           ";dbname=" . DB_NAME .
           ";charset=" . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false
    ];

    try {
        $pdo = new PDO(
            $dsn,
            DB_USER,
            DB_PASS,
            $options
        );

        return $pdo;

    } catch (PDOException $e) {
        die("Database connection failed.");
    }
}