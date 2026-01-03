<?php
require_once '../../backend/config/config.php';
require_once '../../backend/config/db.php';
require_once '../../backend/helpers/auth_helper.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $bio = trim($_POST['bio']);
        
        // Check if email is already taken by another user
        $existing = fetchOne("SELECT user_id FROM users WHERE email = ? AND user_id != ?", [$email, $user_id]);
        
        if ($existing) {
            $error = "Email is already taken by another user.";
        } else {
            $sql = "UPDATE users SET full_name = ?, email = ?, bio = ? WHERE user_id = ?";
            if (execute($sql, [$full_name, $email, $bio, $user_id])) {
                $success = "Profile updated successfully!";
                $_SESSION['user_name'] = $full_name;
            } else {
                $error = "Failed to update profile.";
            }
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        $user = fetchOne("SELECT password_hash FROM users WHERE user_id = ?", [$user_id]);
        
        if (!password_verify($current_password, $user['password_hash'])) {
            $error = "Current password is incorrect.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $error = "New password must be at least 6 characters.";
        } else {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET password_hash = ? WHERE user_id = ?";
            if (execute($sql, [$new_hash, $user_id])) {
                $success = "Password changed successfully!";
            } else {
                $error = "Failed to change password.";
            }
        }
    }
}

// Fetch user details
$user = fetchOne("SELECT * FROM users WHERE user_id = ?", [$user_id]);

// Get role-specific stats
$stats = [];
if (hasRole('student')) {
    $stats = fetchOne("SELECT 
        (SELECT COUNT(*) FROM enrollments WHERE user_id = ?) as total_enrollments,
        (SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND progress_percentage >= 100) as completed_courses,
        (SELECT COUNT(*) FROM certificates WHERE user_id = ?) as total_certificates", 
        [$user_id, $user_id, $user_id]);
} elseif (hasRole('instructor')) {
    $stats = fetchOne("SELECT 
        (SELECT COUNT(*) FROM courses WHERE instructor_id = ?) as total_courses,
        (SELECT COUNT(*) FROM enrollments e JOIN courses c ON e.course_id = c.course_id WHERE c.instructor_id = ?) as total_students,
        (SELECT COUNT(*) FROM courses WHERE instructor_id = ? AND is_published = 1) as published_courses", 
        [$user_id, $user_id, $user_id]);
}
?>

<?php include '../includes/header.php'; ?>

<div class="container" style="padding: 60px 30px;">
    <div class="page-header">
        <h1>My Profile</h1>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
        <!-- Profile Information -->
        <div class="card">
            <div class="card-header">
                <h2>Profile Information</h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                        <small style="color: #6b7280;">Username cannot be changed</small>
                    </div>

                    <div class="form-group">
                        <label for="role">Role</label>
                        <input type="text" id="role" value="<?php echo ucfirst($user['role']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label for="bio">Bio</label>
                        <textarea id="bio" name="bio" rows="4"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <h2>Change Password</h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label for="current_password">Current Password *</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password *</label>
                        <input type="password" id="new_password" name="new_password" required>
                        <small style="color: #6b7280;">At least 6 characters</small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>

                    <button type="submit" class="btn btn-primary">Change Password</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Statistics Section -->
    <?php if (!empty($stats)): ?>
    <div class="card" style="margin-top: 30px;">
        <div class="card-header">
            <h2><?php echo hasRole('student') ? 'Learning Statistics' : 'Teaching Statistics'; ?></h2>
        </div>
        <div class="card-body">
            <div class="stats-grid">
                <?php if (hasRole('student')): ?>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_enrollments']; ?></div>
                        <div class="stat-label">Enrolled Courses</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['completed_courses']; ?></div>
                        <div class="stat-label">Completed Courses</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_certificates']; ?></div>
                        <div class="stat-label">Certificates Earned</div>
                    </div>
                <?php elseif (hasRole('instructor')): ?>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_courses']; ?></div>
                        <div class="stat-label">Total Courses</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['published_courses']; ?></div>
                        <div class="stat-label">Published Courses</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_students']; ?></div>
                        <div class="stat-label">Total Students</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Account Information -->
    <div class="card" style="margin-top: 30px;">
        <div class="card-header">
            <h2>Account Information</h2>
        </div>
        <div class="card-body">
            <p><strong>Member Since:</strong> <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
            <p><strong>Last Updated:</strong> <?php echo date('F j, Y g:i A', strtotime($user['updated_at'])); ?></p>
            <?php if (hasRole('instructor')): ?>
                <p><strong>Instructor Status:</strong> 
                    <span class="badge badge-<?php echo $user['is_approved'] ? 'success' : 'warning'; ?>">
                        <?php echo $user['is_approved'] ? 'Approved' : 'Pending Approval'; ?>
                    </span>
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
