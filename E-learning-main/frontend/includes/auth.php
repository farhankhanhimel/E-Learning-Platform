<?php
/**
 * Authentication System
 * Handles user login, registration, and session management
 * Demonstrates: User authentication, role-based access control
 */

require_once __DIR__ . '/db.php';

/**
 * Register a new user
 * Demonstrates: INSERT operation (CREATE in CRUD)
 * 
 * @param string $username Username
 * @param string $email Email address
 * @param string $password Plain text password (will be hashed)
 * @param string $full_name Full name
 * @param string $role User role (student, instructor, admin)
 * @param string $phone Phone number (optional)
 * @return array Result with success status and message
 */
function register_user($username, $email, $password, $full_name, $role = 'student', $phone = '') {
    global $db;
    
    // Validate inputs
    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
        return ['success' => false, 'message' => 'All fields are required'];
    }
    
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid email format'];
    }
    
    // Check if username already exists (demonstrates SELECT query)
    $username_escaped = db_escape($db, $username);
    $check_query = "SELECT user_id FROM users WHERE username = '$username_escaped'";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) > 0) {
        return ['success' => false, 'message' => 'Username already exists'];
    }
    
    // Check if email already exists
    $email_escaped = db_escape($db, $email);
    $check_query = "SELECT user_id FROM users WHERE email = '$email_escaped'";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) > 0) {
        return ['success' => false, 'message' => 'Email already registered'];
    }
    
    // Hash password for security
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Escape inputs
    $full_name_escaped = db_escape($db, $full_name);
    $role_escaped = db_escape($db, $role);
    $phone_escaped = db_escape($db, $phone);
    
    // Set approval status (instructors need approval)
    $is_approved = ($role === 'instructor') ? 0 : 0;
    
    // INSERT new user - CREATE operation
    $insert_query = "INSERT INTO users (username, email, password_hash, full_name, role, phone, is_approved) 
                     VALUES ('$username_escaped', '$email_escaped', '$password_hash', '$full_name_escaped', 
                             '$role_escaped', '$phone_escaped', $is_approved)";
    
    if (db_execute($db, $insert_query)) {
        $user_id = db_insert_id($db);
        
        // Log activity
        log_activity($db, $user_id, 'registration', "New user registered: $username");
        
        return [
            'success' => true, 
            'message' => 'Registration successful',
            'user_id' => $user_id
        ];
    } else {
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    }
}

/**
 * Login user
 * Demonstrates: SELECT with JOIN operation (READ in CRUD)
 * 
 * @param string $username Username or email
 * @param string $password Plain text password
 * @return array Result with success status, message, and user data
 */
function login_user($username, $password) {
    global $db;
    
    if (empty($username) || empty($password)) {
        return ['success' => false, 'message' => 'Username and password are required'];
    }
    
    // Escape input
    $username_escaped = db_escape($db, $username);
    
    // SELECT user - READ operation
    // Allow login with either username or email
    $query = "SELECT user_id, username, email, password_hash, full_name, role, is_approved, is_active 
              FROM users 
              WHERE (username = '$username_escaped' OR email = '$username_escaped') 
              AND is_active = 1";
    
    $result = db_query($db, $query);
    
    if (db_num_rows($result) === 0) {
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
    
    $user = db_fetch($result);
    
    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
    
    // Check if instructor is approved
    if ($user['role'] === 'instructor' && $user['is_approved'] == 0) {
        return ['success' => false, 'message' => 'Your instructor account is pending approval'];
    }
    
    // Create session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['is_approved'] = $user['is_approved'];
    $_SESSION['login_time'] = time();
    
    // Update last login - UPDATE operation
    $user_id = intval($user['user_id']);
    $update_query = "UPDATE users SET last_login = NOW() WHERE user_id = $user_id";
    db_execute($db, $update_query);
    
    // Log activity
    log_activity($db, $user['user_id'], 'login', "User logged in: {$user['username']}");
    
    return [
        'success' => true,
        'message' => 'Login successful',
        'user' => $user
    ];
}

/**
 * Logout user
 * Clears session data
 */
function logout_user() {
    global $db;
    
    if (isset($_SESSION['user_id'])) {
        log_activity($db, $_SESSION['user_id'], 'logout', "User logged out: {$_SESSION['username']}");
    }
    
    // Destroy session
    session_unset();
    session_destroy();
    
    return ['success' => true, 'message' => 'Logged out successfully'];
}

/**
 * Check if user is logged in
 * 
 * @return bool True if logged in, false otherwise
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 * 
 * @return int|null User ID or null if not logged in
 */
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 * 
 * @return string|null User role or null if not logged in
 */
function get_current_user_role() {
    return $_SESSION['role'] ?? null;
}

/**
 * Check if current user has specific role
 * Demonstrates: Role-based access control
 * 
 * @param string $role Required role
 * @return bool True if user has role
 */
function has_role($role) {
    return is_logged_in() && $_SESSION['role'] === $role;
}

/**
 * Require login - redirect if not logged in
 * 
 * @param string $redirect_url URL to redirect to (default: login page)
 */
function require_login($redirect_url = '/a/login.php') {
    if (!is_logged_in()) {
        header("Location: $redirect_url");
        exit;
    }
}

/**
 * Require specific role - redirect if user doesn't have role
 * Demonstrates: Role-based access control enforcement
 * 
 * @param string $required_role Required role
 * @param string $redirect_url URL to redirect to
 */
function require_role($required_role, $redirect_url = '/a/index.php') {
    if (!has_role($required_role)) {
        header("Location: $redirect_url");
        exit;
    }
}

/**
 * Get user by ID
 * Demonstrates: SELECT operation with WHERE clause
 * 
 * @param int $user_id User ID
 * @return array|null User data or null
 */
function get_user_by_id($user_id) {
    global $db;
    
    $user_id = intval($user_id);
    
    // SELECT query - READ operation
    $query = "SELECT user_id, username, email, full_name, role, profile_image, bio, 
                     phone, is_approved, date_joined, last_login, is_active 
              FROM users 
              WHERE user_id = $user_id";
    
    $result = db_query($db, $query);
    
    if (db_num_rows($result) > 0) {
        return db_fetch($result);
    }
    
    return null;
}

/**
 * Update user profile
 * Demonstrates: UPDATE operation (CRUD)
 * 
 * @param int $user_id User ID
 * @param array $data Data to update
 * @return bool Success status
 */
function update_user_profile($user_id, $data) {
    global $db;
    
    $user_id = intval($user_id);
    $updates = array();
    
    // Build UPDATE query dynamically
    if (isset($data['full_name'])) {
        $full_name = db_escape($db, $data['full_name']);
        $updates[] = "full_name = '$full_name'";
    }
    
    if (isset($data['bio'])) {
        $bio = db_escape($db, $data['bio']);
        $updates[] = "bio = '$bio'";
    }
    
    if (isset($data['phone'])) {
        $phone = db_escape($db, $data['phone']);
        $updates[] = "phone = '$phone'";
    }
    
    if (isset($data['profile_image'])) {
        $profile_image = db_escape($db, $data['profile_image']);
        $updates[] = "profile_image = '$profile_image'";
    }
    
    if (empty($updates)) {
        return false;
    }
    
    $update_string = implode(', ', $updates);
    
    // UPDATE query
    $query = "UPDATE users SET $update_string WHERE user_id = $user_id";
    
    if (db_execute($db, $query)) {
        log_activity($db, $user_id, 'profile_update', "User updated profile");
        return true;
    }
    
    return false;
}

/**
 * Change user password
 * Demonstrates: UPDATE operation with password hashing
 * 
 * @param int $user_id User ID
 * @param string $old_password Current password
 * @param string $new_password New password
 * @return array Result with success status and message
 */
function change_password($user_id, $old_password, $new_password) {
    global $db;
    
    $user_id = intval($user_id);
    
    // Validate new password
    if (strlen($new_password) < PASSWORD_MIN_LENGTH) {
        return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
    }
    
    // Get current password hash
    $query = "SELECT password_hash FROM users WHERE user_id = $user_id";
    $result = db_query($db, $query);
    
    if (db_num_rows($result) === 0) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    $user = db_fetch($result);
    
    // Verify old password
    if (!password_verify($old_password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    // Hash new password
    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    // UPDATE password
    $query = "UPDATE users SET password_hash = '$new_password_hash' WHERE user_id = $user_id";
    
    if (db_execute($db, $query)) {
        log_activity($db, $user_id, 'password_change', "User changed password");
        return ['success' => true, 'message' => 'Password changed successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to change password'];
}

/**
 * Check session timeout
 * Logout user if session has expired
 */
function check_session_timeout() {
    if (is_logged_in()) {
        $current_time = time();
        $login_time = $_SESSION['login_time'] ?? $current_time;
        
        if (($current_time - $login_time) > SESSION_LIFETIME) {
            logout_user();
            return false;
        }
    }
    return true;
}

// Check session timeout on every page load
check_session_timeout();
?>
