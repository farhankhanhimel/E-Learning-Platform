<?php
/**
 * Instructor Dashboard
 * Course management and analytics
 */

require_once __DIR__ . '/../../../backend/config/config.php';
require_once __DIR__ . '/../../../backend/config/db.php';
require_once __DIR__ . '/../../../backend/helpers/auth_helper.php';

// Require login and instructor role
requireLogin();
requireRole('instructor');

$pageTitle = 'Instructor Dashboard';
$userId = $_SESSION['user_id'];

include __DIR__ . '/../../includes/header.php';
?>

<div class="container" style="padding: 60px 30px;">
    <div class="section-header">
        <h2>Instructor Dashboard</h2>
        <p>Manage your courses and track student progress</p>
    </div>

    <div class="stats-grid" style="margin-top: 40px;">
        <?php
        $conn = getDBConnection();
        if ($conn) {
            $query = "SELECT 
                        (SELECT COUNT(*) FROM courses WHERE instructor_id = $userId) as my_courses,
                        (SELECT COUNT(*) FROM courses WHERE instructor_id = $userId AND is_published = 1) as published_courses,
                        (SELECT COUNT(DISTINCT e.user_id) FROM enrollments e 
                         INNER JOIN courses c ON e.course_id = c.course_id 
                         WHERE c.instructor_id = $userId) as total_students,
                        (SELECT COALESCE(AVG(r.rating), 0) FROM reviews r 
                         INNER JOIN courses c ON r.course_id = c.course_id 
                         WHERE c.instructor_id = $userId) as avg_rating";
            
            $result = executeQuery($conn, $query);
            if ($result && count($result) > 0) {
                $stats = $result[0];
        ?>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['my_courses']); ?></div>
            <div class="stat-label">My Courses</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['published_courses']); ?></div>
            <div class="stat-label">Published</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_students']); ?></div>
            <div class="stat-label">Total Students</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['avg_rating'], 1); ?></div>
            <div class="stat-label">Avg Rating</div>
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
            <a href="create_course.php" class="course-card" style="cursor: pointer; text-align: center; padding: 40px 30px; text-decoration: none; color: inherit;">
                <div style="font-size: 3rem; margin-bottom: 20px;">➕</div>
                <h4 style="font-size: 1.3rem; margin-bottom: 10px;">Create Course</h4>
                <p style="color: var(--text-light);">Add a new course to the platform</p>
            </a>
            
            <a href="my_courses.php" class="course-card" style="cursor: pointer; text-align: center; padding: 40px 30px; text-decoration: none; color: inherit;">
                <div style="font-size: 3rem; margin-bottom: 20px;">📚</div>
                <h4 style="font-size: 1.3rem; margin-bottom: 10px;">My Courses</h4>
                <p style="color: var(--text-light);">View and manage your courses</p>
            </a>
            
            <a href="my_courses.php" class="course-card" style="cursor: pointer; text-align: center; padding: 40px 30px; text-decoration: none; color: inherit;">
                <div style="font-size: 3rem; margin-bottom: 20px;">👥</div>
                <h4 style="font-size: 1.3rem; margin-bottom: 10px;">View Students</h4>
                <p style="color: var(--text-light);">Track student performance</p>
            </a>
            
            <a href="create_quiz.php" class="course-card" style="cursor: pointer; text-align: center; padding: 40px 30px; text-decoration: none; color: inherit;">
                <div style="font-size: 3rem; margin-bottom: 20px;">📝</div>
                <h4 style="font-size: 1.3rem; margin-bottom: 10px;">Create Quiz</h4>
                <p style="color: var(--text-light);">Add assessments to courses</p>
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
