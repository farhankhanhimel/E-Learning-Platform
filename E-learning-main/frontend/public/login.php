<?php
/**
 * Login Page
 * Handles user authentication
 * Demonstrates: Session management, role-based redirection
 */

require_once __DIR__ . '/../../backend/config/config.php';
require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/helpers/auth_helper.php';

$pageTitle = 'Login';
$error = '';
$success = '';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    if ($role === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($role === 'instructor') {
        header('Location: instructor/dashboard.php');
    } else {
        header('Location: student/dashboard.php');
    }
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? $_POST['username'] : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        $result = loginUser($username, $password);
        
        if ($result['success']) {
            // Redirect based on role
            $role = $result['role'];
            if ($role === 'admin') {
                header('Location: admin/dashboard.php');
            } elseif ($role === 'instructor') {
                header('Location: instructor/dashboard.php');
            } else {
                header('Location: student/dashboard.php');
            }
            exit();
        } else {
            $error = $result['message'];
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="form-container">
    <div class="form-header">
        <h2>Welcome Back</h2>
        <p>Login to continue your learning journey</p>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <form method="POST" action="login.php">
        <div class="form-group">
            <label for="username">Username or Email</label>
            <input type="text" id="username" name="username" class="form-control" required 
                   placeholder="Enter your username or email"
                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control" required
                   placeholder="Enter your password">
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-gradient">Login Now</button>
        </div>
    </form>
    
    <div class="text-center mt-2">
        <p>Don't have an account? <a href="register.php" style="color: var(--primary); font-weight: 600;">Register here</a></p>
    </div>
    
    <div style="margin-top: 30px; padding: 20px; background: rgba(102, 126, 234, 0.05); border-radius: 12px; border-left: 4px solid var(--primary);">
        <h4 style="margin-bottom: 15px; color: var(--text); font-size: 1.1rem;">🎓 Demo Credentials:</h4>
        <p style="margin: 8px 0;"><strong>Student:</strong> alice_student / password</p>
        <p style="margin: 8px 0;"><strong>Instructor:</strong> john_instructor / password</p>
        <p style="margin: 8px 0;"><strong>Admin:</strong> admin / password</p>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
