<?php
/**
 * Authentication Helper Functions
 * Handles user authentication, session management, and authorization
 * Demonstrates: Session management, role-based access control
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

/**
 * Register a new user
 * Demonstrates: INSERT operation (CREATE in CRUD)
 * 
 * @param string $username Username
 * @param string $email Email address
 * @param string $password Password (will be hashed)
 * @param string $fullName Full name
 * @param string $role User role (student, instructor, admin)
 * @return array Result with success status and message
 */
function registerUser($username, $email, $password, $fullName, $role = 'student') {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Sanitize inputs
    $username = sanitizeInput($username);
    $email = sanitizeInput($email);
    $fullName = sanitizeInput($fullName);
    $role = sanitizeInput($role);
    
    // Validate inputs
    if (empty($username) || empty($email) || empty($password) || empty($fullName)) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'All fields are required'];
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Invalid email format'];
    }
    
    // Check password length
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
    }
    
    // Check if username already exists - Demonstrates SELECT query
    $checkUsername = "SELECT user_id FROM users WHERE username = '" . escapeString($conn, $username) . "'";
    $result = executeQuery($conn, $checkUsername);
    
    if ($result && count($result) > 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Username already exists'];
    }
    
    // Check if email already exists - Demonstrates UNIQUE constraint validation
    $checkEmail = "SELECT user_id FROM users WHERE email = '" . escapeString($conn, $email) . "'";
    $result = executeQuery($conn, $checkEmail);
    
    if ($result && count($result) > 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Email already registered'];
    }
    
    // Hash password for security
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    
    // Set is_approved based on role (instructors need approval, students auto-approved)
    $isApproved = ($role === 'instructor') ? 0 : 1;
    
    // Insert new user - Demonstrates INSERT operation
    $insertQuery = "INSERT INTO users (username, email, password_hash, full_name, role, is_approved) 
                    VALUES (
                        '" . escapeString($conn, $username) . "',
                        '" . escapeString($conn, $email) . "',
                        '" . escapeString($conn, $passwordHash) . "',
                        '" . escapeString($conn, $fullName) . "',
                        '" . escapeString($conn, $role) . "',
                        $isApproved
                    )";
    
    $success = executeNonQuery($conn, $insertQuery);
    
    if ($success) {
        $message = ($role === 'instructor') 
            ? 'Registration successful! Your account is pending admin approval.' 
            : 'Registration successful! You can now login.';
        
        closeDBConnection($conn);
        return ['success' => true, 'message' => $message];
    } else {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    }
}

/**
 * Login user
 * Demonstrates: SELECT with WHERE clause, password verification
 * 
 * @param string $username Username or email
 * @param string $password Password
 * @return array Result with success status and message
 */
function loginUser($username, $password) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Sanitize input
    $username = sanitizeInput($username);
    
    // Query to find user by username or email - Demonstrates SELECT with OR condition
    $query = "SELECT user_id, username, email, password_hash, full_name, role, is_approved, profile_image 
              FROM users 
              WHERE (username = '" . escapeString($conn, $username) . "' 
                 OR email = '" . escapeString($conn, $username) . "')";
    
    $result = executeQuery($conn, $query);
    
    if (!$result || count($result) === 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
    
    $user = $result[0];
    
    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
    
    // Check if user is approved (for instructors)
    if ($user['role'] === 'instructor' && $user['is_approved'] == 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Your account is pending admin approval'];
    }
    
    // Create session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['profile_image'] = $user['profile_image'];
    $_SESSION['login_time'] = time();
    
    // Log activity - Demonstrates INSERT into activity_logs
    $ipAddress = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    $logQuery = "INSERT INTO activity_logs (user_id, action, details, ip_address) 
                 VALUES (
                     {$user['user_id']},
                     'login',
                     'User logged in',
                     '" . escapeString($conn, $ipAddress) . "'
                 )";
    executeNonQuery($conn, $logQuery);
    
    closeDBConnection($conn);
    return ['success' => true, 'message' => 'Login successful', 'role' => $user['role']];
}

/**
 * Logout user
 */
function logoutUser() {
    // Log activity before destroying session
    if (isset($_SESSION['user_id'])) {
        $conn = getDBConnection();
        if ($conn) {
            $ipAddress = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
            $logQuery = "INSERT INTO activity_logs (user_id, action, details, ip_address) 
                         VALUES (
                             {$_SESSION['user_id']},
                             'logout',
                             'User logged out',
                             '" . escapeString($conn, $ipAddress) . "'
                         )";
            executeNonQuery($conn, $logQuery);
            closeDBConnection($conn);
        }
    }
    
    // Destroy session
    session_unset();
    session_destroy();
}

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if session is still valid (timeout check)
 * @return bool True if valid, false if expired
 */
function isSessionValid() {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (isset($_SESSION['login_time'])) {
        $elapsed = time() - $_SESSION['login_time'];
        if ($elapsed > SESSION_TIMEOUT) {
            logoutUser();
            return false;
        }
    }
    
    return true;
}

/**
 * Require login - redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn() || !isSessionValid()) {
        header('Location: ' . APP_URL . '/frontend/public/login.php');
        exit();
    }
}

/**
 * Check user role
 * Demonstrates: Role-based access control
 * 
 * @param string|array $allowedRoles Single role or array of allowed roles
 * @return bool True if user has required role
 */
function hasRole($allowedRoles) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (is_string($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    return in_array($_SESSION['role'], $allowedRoles);
}

/**
 * Require specific role - redirect if user doesn't have permission
 * @param string|array $allowedRoles Single role or array of allowed roles
 */
function requireRole($allowedRoles) {
    requireLogin();
    
    if (!hasRole($allowedRoles)) {
        header('Location: ' . APP_URL . '/frontend/public/unauthorized.php');
        exit();
    }
}

/**
 * Get current user ID
 * @return int|null User ID or null if not logged in
 */
function getCurrentUserId() {
    return isLoggedIn() ? $_SESSION['user_id'] : null;
}

/**
 * Get current user role
 * @return string|null User role or null if not logged in
 */
function getCurrentUserRole() {
    return isLoggedIn() ? $_SESSION['role'] : null;
}

/**
 * Get current user full name
 * @return string|null Full name or null if not logged in
 */
function getCurrentUserName() {
    return isLoggedIn() ? $_SESSION['full_name'] : null;
}

/**
 * Update user profile
 * Demonstrates: UPDATE operation in CRUD
 * 
 * @param int $userId User ID
 * @param array $data Array of data to update
 * @return array Result with success status and message
 */
function updateUserProfile($userId, $data) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    $updates = [];
    
    if (isset($data['full_name'])) {
        $updates[] = "full_name = '" . escapeString($conn, sanitizeInput($data['full_name'])) . "'";
    }
    
    if (isset($data['bio'])) {
        $updates[] = "bio = '" . escapeString($conn, sanitizeInput($data['bio'])) . "'";
    }
    
    if (isset($data['profile_image'])) {
        $updates[] = "profile_image = '" . escapeString($conn, sanitizeInput($data['profile_image'])) . "'";
    }
    
    if (empty($updates)) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'No data to update'];
    }
    
    // Update query - Demonstrates UPDATE operation
    $updateQuery = "UPDATE users SET " . implode(', ', $updates) . " WHERE user_id = $userId";
    
    $success = executeNonQuery($conn, $updateQuery);
    
    closeDBConnection($conn);
    
    if ($success) {
        return ['success' => true, 'message' => 'Profile updated successfully'];
    } else {
        return ['success' => false, 'message' => 'Failed to update profile'];
    }
}
?>
