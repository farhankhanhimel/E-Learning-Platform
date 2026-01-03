<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('instructor');

$instructor_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// Verify course belongs to instructor
$course = fetchOne("SELECT * FROM courses WHERE course_id = ? AND instructor_id = ?", [$course_id, $instructor_id]);
if (!$course) {
    header("Location: my_courses.php");
    exit;
}

// Fetch enrolled students with progress
$students = fetchAll("SELECT u.user_id, u.full_name, u.email, e.enrollment_date, e.progress_percentage,
                      COUNT(DISTINCT pt.progress_id) as completed_lessons,
                      (SELECT COUNT(*) FROM lessons WHERE course_id = ?) as total_lessons
                      FROM enrollments e
                      JOIN users u ON e.user_id = u.user_id
                      LEFT JOIN progress_tracking pt ON e.enrollment_id = pt.enrollment_id AND pt.is_completed = 1
                      WHERE e.course_id = ?
                      GROUP BY u.user_id
                      ORDER BY e.enrollment_date DESC", [$course_id, $course_id]);
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Enrolled Students: <?php echo htmlspecialchars($course['title']); ?></h1>
        <a href="my_courses.php" class="btn btn-secondary">Back to My Courses</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Students (<?php echo count($students); ?>)</h2>
        </div>
        <div class="card-body">
            <?php if (empty($students)): ?>
                <p style="text-align: center; color: #6b7280; padding: 40px;">No students enrolled yet.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Enrolled Date</th>
                            <th>Progress</th>
                            <th>Completed Lessons</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($student['enrollment_date'])); ?></td>
                            <td>
                                <div style="background: #e5e7eb; border-radius: 10px; height: 20px; overflow: hidden;">
                                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); height: 100%; width: <?php echo $student['progress_percentage']; ?>%;"></div>
                                </div>
                                <?php echo round($student['progress_percentage']); ?>%
                            </td>
                            <td><?php echo $student['completed_lessons']; ?> / <?php echo $student['total_lessons']; ?></td>
                            <td>
                                <a href="student_detail.php?student_id=<?php echo $student['user_id']; ?>&course_id=<?php echo $course_id; ?>" class="btn btn-sm btn-info">View Details</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
