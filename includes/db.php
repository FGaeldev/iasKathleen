<?php
/**
 * db.php — Database Connection
 *
 * Purpose:
 *   Establishes a single PDO connection to the MySQL database.
 *   Every page that needs DB access includes this file once.
 *
 * Usage:
 *   require_once __DIR__ . '/../includes/db.php';
 *   Then use the $pdo variable directly.
 *
 * Dependencies:
 *   - PHP PDO extension (enabled by default in XAMPP)
 *   - MySQL running via XAMPP
 *   - Database 'mysite_db' already created (run db/schema.sql first)
 *
 * Environment: XAMPP Portable on localhost
 */

// ---------------------------------------------------------------------------
// Database credentials
// These match the default XAMPP setup. Change if you set a MySQL root password.
// ---------------------------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'u427232659_db_ias_kath');
define('DB_USER', 'u427232659_ias_kath');
define('DB_PASS', 'V9^W~oIvWf');         // XAMPP default: no password
define('DB_CHARSET', 'utf8mb4');

// ---------------------------------------------------------------------------
// DSN (Data Source Name) — tells PDO which driver and database to use
// ---------------------------------------------------------------------------
$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

// ---------------------------------------------------------------------------
// PDO options
// - ERRMODE_EXCEPTION  → throw exceptions on query errors (easier to debug)
// - FETCH_ASSOC        → return rows as associative arrays by default
// - EMULATE_PREPARES   → false means real prepared statements (more secure)
// ---------------------------------------------------------------------------
$pdo_options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// ---------------------------------------------------------------------------
// Create the PDO connection
// Wrapped in try/catch — if DB is down, show a clean error instead of
// a raw PHP fatal error that might expose server details.
// ---------------------------------------------------------------------------
try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $pdo_options);
} catch (PDOException $e) {
    // Never expose raw error messages to the browser in production.
    // Log the real error server-side; show a safe message to the user.
    error_log("DB connection failed: " . $e->getMessage());
    die("Database connection error. Please try again later.");
}