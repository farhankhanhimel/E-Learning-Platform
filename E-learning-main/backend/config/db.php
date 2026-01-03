<?php
/**
 * Database Connection File
 * Handles MySQL database connection using procedural MySQLi
 * Demonstrates: Database connectivity, error handling
 */

require_once 'config.php';

/**
 * Establish database connection
 * @return mysqli|false Returns mysqli connection object or false on failure
 */
function getDBConnection() {
    // Create connection using procedural style
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if (!$conn) {
        error_log("Database Connection Failed: " . mysqli_connect_error());
        return false;
    }
    
    // Set charset to UTF-8
    mysqli_set_charset($conn, "utf8mb4");
    
    return $conn;
}

/**
 * Close database connection
 * @param mysqli $conn Database connection object
 */
function closeDBConnection($conn) {
    if ($conn) {
        mysqli_close($conn);
    }
}

/**
 * Execute a SELECT query and return results
 * Demonstrates: READ operation in CRUD
 * 
 * @param mysqli $conn Database connection
 * @param string $query SQL query string
 * @return array|false Array of results or false on failure
 */
function executeQuery($conn, $query) {
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        error_log("Query Error: " . mysqli_error($conn));
        return false;
    }
    
    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    
    mysqli_free_result($result);
    return $data;
}

/**
 * Execute INSERT, UPDATE, DELETE queries
 * Demonstrates: CREATE, UPDATE, DELETE operations in CRUD
 * 
 * @param mysqli $conn Database connection
 * @param string $query SQL query string
 * @return bool True on success, false on failure
 */
function executeNonQuery($conn, $query) {
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        error_log("Query Error: " . mysqli_error($conn));
        return false;
    }
    
    return true;
}

/**
 * Get the last inserted ID
 * @param mysqli $conn Database connection
 * @return int Last inserted ID
 */
function getLastInsertId($conn) {
    return mysqli_insert_id($conn);
}

/**
 * Escape string to prevent SQL injection
 * Demonstrates: Security best practice
 * 
 * @param mysqli $conn Database connection
 * @param string $value Value to escape
 * @return string Escaped string
 */
function escapeString($conn, $value) {
    return mysqli_real_escape_string($conn, $value);
}

/**
 * Sanitize input data
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Execute prepared statement (safer than direct queries)
 * Demonstrates: Prepared statements for SQL injection prevention
 * 
 * @param mysqli $conn Database connection
 * @param string $query SQL query with placeholders
 * @param string $types Parameter types (i=integer, d=double, s=string, b=blob)
 * @param array $params Array of parameters
 * @return mysqli_result|bool Result object or boolean
 */
function executePreparedQuery($conn, $query, $types, $params) {
    $stmt = mysqli_prepare($conn, $query);
    
    if (!$stmt) {
        error_log("Prepare Error: " . mysqli_error($conn));
        return false;
    }
    
    // Bind parameters
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    
    // Execute statement
    $result = mysqli_stmt_execute($stmt);
    
    if (!$result) {
        error_log("Execute Error: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return false;
    }
    
    // Get result
    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    
    return $result;
}

/**
 * Helper function to get a single connection instance
 * @return mysqli Database connection
 */
function getConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = getDBConnection();
    }
    return $conn;
}

/**
 * Simplified fetchAll - executes query and returns all rows
 * @param string $query SQL query
 * @param array $params Optional parameters for prepared statement
 * @return array Array of rows
 */
function fetchAll($query, $params = []) {
    $conn = getConnection();
    
    if (empty($params)) {
        $result = mysqli_query($conn, $query);
        if (!$result) {
            error_log("Query Error: " . mysqli_error($conn));
            return [];
        }
        
        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
        mysqli_free_result($result);
        return $data;
    }
    
    // Use prepared statement if parameters provided
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        error_log("Prepare Error: " . mysqli_error($conn));
        return [];
    }
    
    if (!empty($params)) {
        $types = str_repeat('s', count($params)); // Default to string type
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $data = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
    }
    
    mysqli_stmt_close($stmt);
    return $data;
}

/**
 * Simplified fetchOne - executes query and returns single row
 * @param string $query SQL query
 * @param array $params Optional parameters for prepared statement
 * @return array|null Single row or null
 */
function fetchOne($query, $params = []) {
    $results = fetchAll($query, $params);
    return !empty($results) ? $results[0] : null;
}

/**
 * Simplified execute - executes INSERT, UPDATE, DELETE with prepared statements
 * @param string $query SQL query
 * @param array $params Optional parameters for prepared statement
 * @return bool Success status
 */
function execute($query, $params = []) {
    $conn = getConnection();
    
    if (empty($params)) {
        $result = mysqli_query($conn, $query);
        if (!$result) {
            error_log("Query Error: " . mysqli_error($conn));
            return false;
        }
        return true;
    }
    
    // Use prepared statement if parameters provided
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        error_log("Prepare Error: " . mysqli_error($conn));
        return false;
    }
    
    $types = str_repeat('s', count($params)); // Default to string type
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    return $result;
}

// Test connection on include (optional, for debugging)
// $test_conn = getDBConnection();
// if ($test_conn) {
//     // Connection successful
//     closeDBConnection($test_conn);
// }
?>
