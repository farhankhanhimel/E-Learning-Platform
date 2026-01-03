<?php
/**
 * Registration Page
 * Handles new user registration
 * Demonstrates: INSERT operation, form validation
 */

require_once __DIR__ . '/../../backend/config/config.php';
require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/helpers/auth_helper.php';

$pageTitle = 'Register';
$error = '';
$success = '';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? $_POST['username'] : '';
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    $fullName = isset($_POST['full_name']) ? $_POST['full_name'] : '';
    $role = isset($_POST['role']) ? $_POST['role'] : 'student';
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($fullName)) {
        $error = 'All fields are required';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } else {
        $result = registerUser($username, $email, $password, $fullName, $role);
        
        if ($result['success']) {
            $success = $result['message'];
            // Clear form
            $_POST = [];
        } else {
            $error = $result['message'];
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="form-container">
    <div class="form-header">
        <h2>Create Your Account</h2>
        <p>Join thousands of learners worldwide</p>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
            <p><a href="login.php" style="color: var(--primary); font-weight: 600;">Click here to login</a></p>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="register.php">
        <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" class="form-control" required 
                   placeholder="Enter your full name" 
                   value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="username">Username *</label>
            <input type="text" id="username" name="username" class="form-control" required 
                   placeholder="Choose a username"
                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" class="form-control" required 
                   placeholder="your.email@example.com"
                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" class="form-control" required 
                   placeholder="Create a strong password"
                   minlength="<?php echo PASSWORD_MIN_LENGTH; ?>">
            <small style="color: var(--text-light); font-size: 0.85rem;">Minimum <?php echo PASSWORD_MIN_LENGTH; ?> characters</small>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm Password *</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required
                   placeholder="Confirm your password">
        </div>
        
        <div class="form-group">
            <label for="role">Register as *</label>
            <select id="role" name="role" class="form-control" required>
                <option value="student" <?php echo (isset($_POST['role']) && $_POST['role'] === 'student') ? 'selected' : ''; ?>>Student</option>
                <option value="instructor" <?php echo (isset($_POST['role']) && $_POST['role'] === 'instructor') ? 'selected' : ''; ?>>Instructor</option>
            </select>
            <small style="color: var(--text-light); font-size: 0.85rem;">Instructor accounts require admin approval</small>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-gradient">Create Account</button>
        </div>
    </form>
    
    <div class="text-center mt-2">
        <p>Already have an account? <a href="login.php" style="color: var(--primary); font-weight: 600;">Login here</a></p>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
