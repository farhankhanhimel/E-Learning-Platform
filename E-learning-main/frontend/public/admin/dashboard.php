<?php
/**
 * Admin Dashboard
 * Platform administration and analytics
 */

require_once __DIR__ . '/../../../backend/config/config.php';
require_once __DIR__ . '/../../../backend/config/db.php';
require_once __DIR__ . '/../../../backend/helpers/auth_helper.php';

// Require login and admin role
requireLogin();
requireRole('admin');

$pageTitle = 'Admin Dashboard';

include __DIR__ . '/../../includes/header.php';
?>

<div class="container" style="padding: 60px 30px;">
    <div class="section-header">
        <h2>Admin Dashboard</h2>
        <p>Manage users, courses, and platform settings</p>
    </div>

    <div class="stats-grid" style="margin-top: 40px;">
        <?php
        $conn = getDBConnection();
        if ($conn) {
            $query = "SELECT 
                        (SELECT COUNT(*) FROM users) as total_users,
                        (SELECT COUNT(*) FROM users WHERE role = 'student') as total_students,
                        (SELECT COUNT(*) FROM users WHERE role = 'instructor') as total_instructors,
                        (SELECT COUNT(*) FROM courses) as total_courses,
                        (SELECT COUNT(*) FROM enrollments) as total_enrollments,
                        (SELECT COUNT(*) FROM certificates) as total_certificates";
            
            $result = executeQuery($conn, $query);
            if ($result && count($result) > 0) {
                $stats = $result[0];
        ?>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_students']); ?></div>
            <div class="stat-label">Students</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_instructors']); ?></div>
            <div class="stat-label">Instructors</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_courses']); ?></div>
            <div class="stat-label">Courses</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_enrollments']); ?></div>
            <div class="stat-label">Enrollments</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_certificates']); ?></div>
            <div class="stat-label">Certificates</div>
        </div>
        
        <?php
            }
            closeDBConnection($conn);
        }
        ?>
    </div>

    <div style="margin-top: 60px;">
        <h3 style="margin-bottom: 30px; font-size: 2rem; background: var(--primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Quick Actions</h3>
        
        <div class="courses-grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));">
            <a href="manage_users.php" class="course-card" style="cursor: pointer; text-align: center; padding: 40px 30px; text-decoration: none; color: inherit;">
                <div style="font-size: 3rem; margin-bottom: 20px;">👥</div>
                <h4 style="font-size: 1.3rem; margin-bottom: 10px;">Manage Users</h4>
                <p style="color: var(--text-light);">View and manage all platform users</p>
            </a>
            
            <a href="manage_courses.php" class="course-card" style="cursor: pointer; text-align: center; padding: 40px 30px; text-decoration: none; color: inherit;">
                <div style="font-size: 3rem; margin-bottom: 20px;">📚</div>
                <h4 style="font-size: 1.3rem; margin-bottom: 10px;">Manage Courses</h4>
                <p style="color: var(--text-light);">Approve and manage courses</p>
            </a>
            
            <a href="manage_categories.php" class="course-card" style="cursor: pointer; text-align: center; padding: 40px 30px; text-decoration: none; color: inherit;">
                <div style="font-size: 3rem; margin-bottom: 20px;">🏷️</div>
                <h4 style="font-size: 1.3rem; margin-bottom: 10px;">Manage Categories</h4>
                <p style="color: var(--text-light);">Create and edit course categories</p>
            </a>
            
            <a href="announcements.php" class="course-card" style="cursor: pointer; text-align: center; padding: 40px 30px; text-decoration: none; color: inherit;">
                <div style="font-size: 3rem; margin-bottom: 20px;">📢</div>
                <h4 style="font-size: 1.3rem; margin-bottom: 10px;">Announcements</h4>
                <p style="color: var(--text-light);">Create platform announcements</p>
            </a>
            
            <a href="activity_logs.php" class="course-card" style="cursor: pointer; text-align: center; padding: 40px 30px; text-decoration: none; color: inherit;">
                <div style="font-size: 3rem; margin-bottom: 20px;">📋</div>
                <h4 style="font-size: 1.3rem; margin-bottom: 10px;">Activity Logs</h4>
                <p style="color: var(--text-light);">Monitor platform activity</p>
            </a>
            
            <a href="reports.php" class="course-card" style="cursor: pointer; text-align: center; padding: 40px 30px; text-decoration: none; color: inherit;">
                <div style="font-size: 3rem; margin-bottom: 20px;">📊</div>
                <h4 style="font-size: 1.3rem; margin-bottom: 10px;">View Reports</h4>
                <p style="color: var(--text-light);">Platform analytics and reports</p>
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
