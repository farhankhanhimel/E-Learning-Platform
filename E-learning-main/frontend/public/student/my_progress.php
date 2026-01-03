<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('student');

$student_id = $_SESSION['user_id'];

// Fetch all enrollments with detailed progress
$courses = fetchAll("SELECT c.*, e.enrollment_id, e.enrollment_date, e.progress_percentage,
                     COUNT(DISTINCT l.lesson_id) as total_lessons,
                     COUNT(DISTINCT CASE WHEN pt.is_completed = 1 THEN pt.lesson_id END) as completed_lessons,
                     u.full_name as instructor_name,
                     cert.certificate_id, cert.issued_date
                     FROM enrollments e
                     JOIN courses c ON e.course_id = c.course_id
                     LEFT JOIN lessons l ON c.course_id = l.course_id
                     LEFT JOIN progress_tracking pt ON e.enrollment_id = pt.enrollment_id
                     LEFT JOIN users u ON c.instructor_id = u.user_id
                     LEFT JOIN certificates cert ON e.user_id = cert.user_id AND e.course_id = cert.course_id
                     WHERE e.user_id = ?
                     GROUP BY c.course_id
                     ORDER BY e.enrollment_date DESC", [$student_id]);

// Overall statistics
$total_courses = count($courses);
$completed_courses = count(array_filter($courses, function($c) { return $c['progress_percentage'] >= 100; }));
$in_progress = count(array_filter($courses, function($c) { return $c['progress_percentage'] > 0 && $c['progress_percentage'] < 100; }));
$certificates = count(array_filter($courses, function($c) { return $c['certificate_id'] !== null; }));
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>My Learning Progress</h1>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Courses</h3>
            <p class="stat-number"><?php echo $total_courses; ?></p>
        </div>
        <div class="stat-card">
            <h3>In Progress</h3>
            <p class="stat-number"><?php echo $in_progress; ?></p>
        </div>
        <div class="stat-card">
            <h3>Completed</h3>
            <p class="stat-number"><?php echo $completed_courses; ?></p>
        </div>
        <div class="stat-card">
            <h3>Certificates Earned</h3>
            <p class="stat-number"><?php echo $certificates; ?></p>
        </div>
    </div>

    <!-- Course Progress Details -->
    <div class="card">
        <div class="card-header">
            <h2>Course Progress Details</h2>
        </div>
        <div class="card-body">
            <?php if (empty($courses)): ?>
                <p style="text-align: center; color: #6b7280; padding: 40px;">
                    No courses enrolled yet. <a href="<?php echo APP_URL; ?>/frontend/public/courses.php">Browse courses</a> to start learning!
                </p>
            <?php else: ?>
                <?php foreach ($courses as $course): ?>
                <div style="padding: 20px; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 15px;">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                        <div style="flex: 1;">
                            <h3 style="margin: 0 0 10px 0;"><?php echo htmlspecialchars($course['title']); ?></h3>
                            <p style="color: #6b7280; font-size: 0.9rem; margin: 0;">
                                Instructor: <?php echo htmlspecialchars($course['instructor_name']); ?> | 
                                Enrolled: <?php echo date('M d, Y', strtotime($course['enrollment_date'])); ?>
                            </p>
                        </div>
                        <?php if ($course['certificate_id']): ?>
                            <a href="view_certificate.php?id=<?php echo $course['certificate_id']; ?>" class="btn btn-sm btn-success">
                                📜 View Certificate
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <div style="margin-bottom: 10px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 0.9rem;">
                            <span>Progress: <?php echo $course['completed_lessons']; ?> / <?php echo $course['total_lessons']; ?> lessons</span>
                            <span><strong><?php echo round($course['progress_percentage']); ?>%</strong></span>
                        </div>
                        <div style="background: #e5e7eb; border-radius: 10px; height: 12px; overflow: hidden;">
                            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); height: 100%; width: <?php echo $course['progress_percentage']; ?>%; transition: width 0.3s;"></div>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px; margin-top: 15px;">
                        <a href="view_lesson.php?course_id=<?php echo $course['course_id']; ?>" class="btn btn-sm btn-primary">Continue Learning</a>
                        <a href="<?php echo APP_URL; ?>/frontend/public/course_detail.php?id=<?php echo $course['course_id']; ?>" class="btn btn-sm btn-secondary">Course Details</a>
                        
                        <?php if ($course['progress_percentage'] >= 100 && !$course['certificate_id']): ?>
                            <form method="POST" action="generate_certificate.php" style="display:inline;">
                                <input type="hidden" name="enrollment_id" value="<?php echo $course['enrollment_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-success">Generate Certificate</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
