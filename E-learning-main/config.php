<?php
/**
 * Configuration File
 * Central configuration for the E-Learning Platform
 */

// Error Reporting (Set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'elearning_platform');

// Application Settings
define('APP_NAME', 'E-Learning Platform');
define('APP_URL', 'http://localhost/a');
define('ADMIN_EMAIL', 'admin@elearning.local');

// Session Configuration
define('SESSION_LIFETIME', 7200); // 2 hours in seconds

// File Upload Settings
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB in bytes

// Pagination
define('ITEMS_PER_PAGE', 10);

// Security
define('PASSWORD_MIN_LENGTH', 6);

// Timezone
date_default_timezone_set('UTC');

// Auto-start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
