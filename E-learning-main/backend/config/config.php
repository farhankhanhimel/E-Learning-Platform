<?php
/**
 * Configuration File
 * Central configuration for the E-Learning Platform
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'elearning_db');

// Application Configuration
define('APP_NAME', 'E-Learning Platform');
define('APP_URL', 'http://localhost/a');
define('BASE_PATH', 'c:/xampp/htdocs/a');

// Session Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds

// Password Configuration
define('PASSWORD_MIN_LENGTH', 6);

// File Upload Configuration
define('UPLOAD_MAX_SIZE', 5242880); // 5MB in bytes
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg']);

// Pagination
define('ITEMS_PER_PAGE', 10);

// Timezone
date_default_timezone_set('UTC');

// Error Reporting (Set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
