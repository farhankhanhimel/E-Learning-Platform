<?php
/**
 * Student Dashboard
 * View enrolled courses and track progress
 */

require_once __DIR__ . '/../../../backend/config/config.php';
require_once __DIR__ . '/../../../backend/config/db.php';
require_once __DIR__ . '/../../../backend/helpers/auth_helper.php';

// Require login and student role
requireLogin();
requireRole('student');

$pageTitle = 'Student Dashboard';
$userId = $_SESSION['user_id'];

include __DIR__ . '/../../includes/header.php';
?>

<div class="container" style="padding: 60px 30px;">
    <div class="section-header">
        <h2>Student Dashboard</h2>
        <p>Track your learning progress and continue your courses</p>
    </div>

    <div class="stats-grid" style="margin-top: 40px;">
        <?php
        $conn = getDBConnection();
        if ($conn) {
            $query = "SELECT 
                        (SELECT COUNT(*) FROM enrollments WHERE user_id = $userId) as total_enrollments,
                        (SELECT COUNT(*) FROM enrollments WHERE user_id = $userId AND status = 'completed') as completed_courses,
                        (SELECT COUNT(*) FROM enrollments WHERE user_id = $userId AND status = 'active') as active_courses,
                        (SELECT COUNT(*) FROM certificates WHERE user_id = $userId) as total_certificates";
            
            $result = executeQuery($conn, $query);
            if ($result && count($result) > 0) {
                $stats = $result[0];
        ?>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_enrollments']); ?></div>
            <div class="stat-label">Total Courses</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['active_courses']); ?></div>
            <div class="stat-label">In Progress</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['completed_courses']); ?></div>
            <div class="stat-label">Completed</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_certificates']); ?></div>
            <div class="stat-label">Certificates</div>
        </div>
        
        <?php
            }
        }
        ?>
    </div>

    <!-- My Enrolled Courses -->
    <div style="margin-top: 60px;">
        <h3 style="margin-bottom: 30px; font-size: 2rem; background: var(--primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">My Enrolled Courses</h3>
        
        <div class="courses-grid">
            <?php
            $coursesQuery = "SELECT 
                                c.course_id,
                                c.title,
                                c.thumbnail,
                                u.full_name as instructor_name,
                                e.progress_percentage,
                                e.status,
                                cat.category_name
                             FROM enrollments e
                             INNER JOIN courses c ON e.course_id = c.course_id
                             INNER JOIN users u ON c.instructor_id = u.user_id
                             INNER JOIN categories cat ON c.category_id = cat.category_id
                             WHERE e.user_id = $userId
                             ORDER BY e.enrollment_date DESC";
            
            $courses = executeQuery($conn, $coursesQuery);
            
            if ($courses && count($courses) > 0):
                foreach ($courses as $course):
            ?>
                <div class="course-card">
                    <div class="course-image">
                        <?php echo strtoupper(substr($course['title'], 0, 2)); ?>
                    </div>
                    <div class="course-content">
                        <span class="course-category"><?php echo htmlspecialchars($course['category_name']); ?></span>
                        <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                        <p class="course-instructor"><?php echo htmlspecialchars($course['instructor_name']); ?></p>
                        
                        <div style="margin-top: 20px;">
                            <div style="background: rgba(102, 126, 234, 0.1); border-radius: 10px; height: 10px; overflow: hidden;">
                                <div style="height: 100%; background: var(--primary-gradient); width: <?php echo $course['progress_percentage']; ?>%; transition: width 0.3s;"></div>
                            </div>
                            <p style="margin-top: 10px; color: var(--text-light); font-size: 0.9rem;">
                                Progress: <?php echo number_format($course['progress_percentage'], 0); ?>%
                            </p>
                        </div>
                        
                        <div style="margin-top: 20px;">
                            <a href="view_lesson.php?course_id=<?php echo $course['course_id']; ?>" class="btn btn-gradient" style="width: 100%; text-align: center;">Continue Learning</a>
                        </div>
                    </div>
                </div>
            <?php
                endforeach;
            else:
            ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px;">
                    <div style="font-size: 4rem; margin-bottom: 20px;">📚</div>
                    <h3 style="font-size: 1.5rem; margin-bottom: 15px;">No Enrolled Courses Yet</h3>
                    <p style="color: var(--text-light); margin-bottom: 30px;">Start your learning journey by browsing our courses</p>
                    <a href="<?php echo APP_URL; ?>/frontend/public/courses.php" class="btn btn-gradient">Browse Courses</a>
                </div>
            <?php
            endif;
            
            closeDBConnection($conn);
            ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
