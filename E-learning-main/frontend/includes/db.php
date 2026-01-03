<?php
/**
 * Database Connection File
 * Uses MySQLi with procedural approach
 * Demonstrates: Database connectivity and error handling
 */

require_once __DIR__ . '/../config.php';

/**
 * Establish database connection using MySQLi (procedural)
 * 
 * @return mysqli|false Database connection resource or false on failure
 */
function db_connect() {
    // CREATE database connection using mysqli_connect (procedural style)
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if (!$conn) {
        die("Database Connection Failed: " . mysqli_connect_error());
    }
    
    // Set character set to UTF-8 for proper encoding
    mysqli_set_charset($conn, 'utf8mb4');
    
    return $conn;
}

/**
 * Close database connection
 * Demonstrates proper resource cleanup
 * 
 * @param mysqli $conn Database connection resource
 * @return void
 */
function db_close($conn) {
    if ($conn) {
        mysqli_close($conn);
    }
}

/**
 * Execute a SELECT query and return results
 * Demonstrates: READ operation (CRUD)
 * 
 * @param mysqli $conn Database connection
 * @param string $query SQL SELECT query
 * @return mysqli_result|false Query result or false on failure
 */
function db_query($conn, $query) {
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        error_log("Query Error: " . mysqli_error($conn));
        return false;
    }
    
    return $result;
}

/**
 * Execute an INSERT/UPDATE/DELETE query
 * Demonstrates: CREATE, UPDATE, DELETE operations (CRUD)
 * 
 * @param mysqli $conn Database connection
 * @param string $query SQL query
 * @return bool True on success, false on failure
 */
function db_execute($conn, $query) {
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        error_log("Execute Error: " . mysqli_error($conn));
        return false;
    }
    
    return true;
}

/**
 * Fetch single row as associative array
 * 
 * @param mysqli_result $result Query result
 * @return array|null Associative array or null
 */
function db_fetch($result) {
    return mysqli_fetch_assoc($result);
}

/**
 * Fetch all rows as array of associative arrays
 * 
 * @param mysqli_result $result Query result
 * @return array Array of associative arrays
 */
function db_fetch_all($result) {
    $rows = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

/**
 * Get number of rows in result set
 * 
 * @param mysqli_result $result Query result
 * @return int Number of rows
 */
function db_num_rows($result) {
    return mysqli_num_rows($result);
}

/**
 * Get last inserted ID (after INSERT operation)
 * Useful for creating related records
 * 
 * @param mysqli $conn Database connection
 * @return int Last inserted ID
 */
function db_insert_id($conn) {
    return mysqli_insert_id($conn);
}

/**
 * Get number of affected rows (after UPDATE/DELETE)
 * 
 * @param mysqli $conn Database connection
 * @return int Number of affected rows
 */
function db_affected_rows($conn) {
    return mysqli_affected_rows($conn);
}

/**
 * Escape string to prevent SQL injection
 * IMPORTANT: Always escape user input!
 * 
 * @param mysqli $conn Database connection
 * @param string $string String to escape
 * @return string Escaped string
 */
function db_escape($conn, $string) {
    return mysqli_real_escape_string($conn, $string);
}

/**
 * Begin database transaction
 * Useful for complex operations requiring atomicity
 * 
 * @param mysqli $conn Database connection
 * @return bool True on success
 */
function db_begin_transaction($conn) {
    return mysqli_begin_transaction($conn);
}

/**
 * Commit database transaction
 * 
 * @param mysqli $conn Database connection
 * @return bool True on success
 */
function db_commit($conn) {
    return mysqli_commit($conn);
}

/**
 * Rollback database transaction
 * 
 * @param mysqli $conn Database connection
 * @return bool True on success
 */
function db_rollback($conn) {
    return mysqli_rollback($conn);
}

/**
 * Prepare a parameterized statement (prevents SQL injection)
 * More secure alternative to escaping
 * 
 * @param mysqli $conn Database connection
 * @param string $query SQL query with ? placeholders
 * @return mysqli_stmt|false Prepared statement or false
 */
function db_prepare($conn, $query) {
    $stmt = mysqli_prepare($conn, $query);
    
    if (!$stmt) {
        error_log("Prepare Error: " . mysqli_error($conn));
        return false;
    }
    
    return $stmt;
}

/**
 * Log database activity
 * Demonstrates: INSERT operation for audit trail
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID (can be null)
 * @param string $action_type Type of action
 * @param string $description Action description
 * @param string $ip_address User IP address
 * @return bool Success status
 */
function log_activity($conn, $user_id, $action_type, $description, $ip_address = null) {
    if ($ip_address === null) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    // Escape inputs to prevent SQL injection
    $user_id = $user_id ? intval($user_id) : 'NULL';
    $action_type = db_escape($conn, $action_type);
    $description = db_escape($conn, $description);
    $ip_address = db_escape($conn, $ip_address);
    
    // INSERT query - CREATE operation
    $query = "INSERT INTO activity_logs (user_id, action_type, action_description, ip_address) 
              VALUES ($user_id, '$action_type', '$description', '$ip_address')";
    
    return db_execute($conn, $query);
}

// Initialize global database connection
$db = db_connect();
?>
