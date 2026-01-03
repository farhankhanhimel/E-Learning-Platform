<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('instructor');

$instructor_id = $_SESSION['user_id'];

// Fetch instructor's courses
$courses = fetchAll("SELECT c.*, cat.category_name,
                     COUNT(DISTINCT e.enrollment_id) as enrollment_count,
                     COUNT(DISTINCT l.lesson_id) as lesson_count
                     FROM courses c
                     LEFT JOIN categories cat ON c.category_id = cat.category_id
                     LEFT JOIN enrollments e ON c.course_id = e.course_id
                     LEFT JOIN lessons l ON c.course_id = l.course_id
                     WHERE c.instructor_id = ?
                     GROUP BY c.course_id
                     ORDER BY c.created_at DESC", [$instructor_id]);
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h1>My Courses</h1>
            <a href="create_course.php" class="btn btn-primary">Create New Course</a>
        </div>
    </div>

    <?php if (empty($courses)): ?>
        <div class="card">
            <div class="card-body" style="text-align: center; padding: 60px 20px;">
                <h2>No Courses Yet</h2>
                <p>Start creating courses to share your knowledge with students!</p>
                <a href="create_course.php" class="btn btn-primary">Create Your First Course</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Course Title</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Lessons</th>
                            <th>Students</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['title']); ?></td>
                            <td><?php echo htmlspecialchars($course['category_name']); ?></td>
                            <td>$<?php echo number_format($course['price'], 2); ?></td>
                            <td><span class="badge badge-<?php echo $course['is_published'] ? 'success' : 'warning'; ?>"><?php echo $course['is_published'] ? 'Published' : 'Draft'; ?></span></td>
                            <td><?php echo $course['lesson_count']; ?></td>
                            <td><?php echo $course['enrollment_count']; ?></td>
                            <td>
                                <a href="edit_course.php?id=<?php echo $course['course_id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                <a href="manage_lessons.php?course_id=<?php echo $course['course_id']; ?>" class="btn btn-sm btn-info">Lessons</a>
                                <a href="course_students.php?course_id=<?php echo $course['course_id']; ?>" class="btn btn-sm btn-secondary">Students</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../../includes/footer.php'; ?>
