<?php
/**
 * File: database.php
 * Location: backend/config/database.php
 * Purpose: Setup database connection via PDO, configure global parameters and base folder locations.
 */

// Prevent direct file access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access is forbidden.");
}

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'news_portal');
define('DB_CHARSET', 'utf8mb4');

// Establish PDO Connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Log the error securely and display a generic message
    error_log("Database Connection Failed: " . $e->getMessage());
    
    // Set response headers and stop execution
    http_response_code(500);
    die("<h3>Database Configuration Error</h3><p>Could not connect to the database. Make sure Apache and MySQL are running in XAMPP, and you have imported <strong>backend/database/news_portal.sql</strong>.</p>");
}

// System Timezone Configuration
date_default_timezone_set('Asia/Kolkata');

// Dynamic base URL and relative folder path builder
// Handles subdirectories dynamically on XAMPP (e.g. /news-portal/ or /assamreportslive/)
$scriptName = $_SERVER['SCRIPT_NAME'];
$baseDir = preg_replace('/(\/(backend|frontend|api|auth|admin|includes|pages|middleware|uploads|index\.php).*)$/i', '', $scriptName);
$baseDir = rtrim($baseDir, '/');

$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];

define('BASE_PATH', $baseDir);
define('BASE_URL', $protocol . $host . $baseDir);

// Absolute paths
define('BACKEND_PATH', dirname(dirname(__FILE__)));
define('UPLOAD_DIR_ABS', BACKEND_PATH . '/uploads/');

// Upload URLs for front-end assets
define('UPLOAD_URL', BASE_URL . '/backend/uploads/');
define('UPLOAD_URL_NEWS', UPLOAD_URL . 'news/');
define('UPLOAD_URL_CATEGORY', UPLOAD_URL . 'category/');
define('UPLOAD_URL_USERS', UPLOAD_URL . 'users/');

// Application Constants
define('SESSION_EXPIRY', 1800); // 30 minutes in seconds
define('CSRF_KEY', 'csrf_token');
define('REMEMBER_COOKIE', 'remember_me_token');
define('REMEMBER_EXPIRY', 86400 * 30); // 30 days
?>
