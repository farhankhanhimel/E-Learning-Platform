<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('student');

$student_id = $_SESSION['user_id'];

// Fetch enrolled courses with progress
$courses = fetchAll("SELECT c.*, e.enrollment_id, e.enrollment_date, e.progress_percentage,
                     COUNT(DISTINCT l.lesson_id) as total_lessons,
                     COUNT(DISTINCT pt.progress_id) as completed_lessons,
                     u.full_name as instructor_name
                     FROM enrollments e
                     JOIN courses c ON e.course_id = c.course_id
                     LEFT JOIN lessons l ON c.course_id = l.course_id
                     LEFT JOIN progress_tracking pt ON e.enrollment_id = pt.enrollment_id AND pt.is_completed = 1
                     LEFT JOIN users u ON c.instructor_id = u.user_id
                     WHERE e.user_id = ?
                     GROUP BY c.course_id
                     ORDER BY e.enrollment_date DESC", [$student_id]);
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>My Courses</h1>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <?php if (empty($courses)): ?>
        <div class="card">
            <div class="card-body" style="text-align: center; padding: 60px 20px;">
                <h2>No Enrolled Courses</h2>
                <p>Browse our catalog and enroll in courses to start learning!</p>
                <a href="<?php echo APP_URL; ?>/frontend/public/courses.php" class="btn btn-primary">Browse Courses</a>
            </div>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 30px;">
            <?php foreach ($courses as $course): ?>
            <div class="course-card">
                <div class="course-image" style="height: 160px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                    📚
                </div>
                <div style="padding: 20px;">
                    <h3 style="margin: 0 0 10px 0;"><?php echo htmlspecialchars($course['title']); ?></h3>
                    <p style="color: #6b7280; font-size: 0.9rem; margin: 0 0 15px 0;">
                        Instructor: <?php echo htmlspecialchars($course['instructor_name']); ?>
                    </p>
                    
                    <div style="margin-bottom: 15px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 0.85rem;">
                            <span>Progress</span>
                            <span><?php echo round($course['progress_percentage']); ?>%</span>
                        </div>
                        <div style="background: #e5e7eb; border-radius: 10px; height: 8px; overflow: hidden;">
                            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); height: 100%; width: <?php echo $course['progress_percentage']; ?>%;"></div>
                        </div>
                        <div style="font-size: 0.8rem; color: #6b7280; margin-top: 5px;">
                            <?php echo $course['completed_lessons']; ?> of <?php echo $course['total_lessons']; ?> lessons completed
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <a href="view_lesson.php?course_id=<?php echo $course['course_id']; ?>" class="btn btn-primary" style="flex: 1;">Continue</a>
                        <a href="<?php echo APP_URL; ?>/frontend/public/course_detail.php?id=<?php echo $course['course_id']; ?>" class="btn btn-secondary">Details</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../../includes/footer.php'; ?>
