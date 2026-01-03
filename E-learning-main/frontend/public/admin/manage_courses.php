<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('admin');

$success = '';
$error = '';

// Handle course actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'approve') {
        $course_id = intval($_POST['course_id']);
        $sql = "UPDATE courses SET is_published = 1 WHERE course_id = ?";
        if (execute($sql, [$course_id])) {
            $success = "Course approved and published!";
        } else {
            $error = "Failed to approve course.";
        }
    } elseif ($action === 'change_status') {
        $course_id = intval($_POST['course_id']);
        $new_published = intval($_POST['new_published']);
        $sql = "UPDATE courses SET is_published = ? WHERE course_id = ?";
        if (execute($sql, [$new_published, $course_id])) {
            $success = "Course status updated!";
        } else {
            $error = "Failed to update course status.";
        }
    } elseif ($action === 'delete') {
        $course_id = intval($_POST['course_id']);
        $sql = "DELETE FROM courses WHERE course_id = ?";
        if (execute($sql, [$course_id])) {
            $success = "Course deleted successfully!";
        } else {
            $error = "Failed to delete course.";
        }
    }
}

// Fetch all courses with details
$courses = fetchAll("SELECT c.*, cat.category_name, u.full_name as instructor_name,
                     COUNT(DISTINCT e.enrollment_id) as enrollment_count
                     FROM courses c
                     LEFT JOIN categories cat ON c.category_id = cat.category_id
                     LEFT JOIN users u ON c.instructor_id = u.user_id
                     LEFT JOIN enrollments e ON c.course_id = e.course_id
                     GROUP BY c.course_id
                     ORDER BY c.created_at DESC");
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Manage Courses</h1>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h2>All Courses</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Instructor</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Enrollments</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): ?>
                    <tr>
                        <td><?php echo $course['course_id']; ?></td>
                        <td><?php echo htmlspecialchars($course['title']); ?></td>
                        <td><?php echo htmlspecialchars($course['instructor_name']); ?></td>
                        <td><?php echo htmlspecialchars($course['category_name']); ?></td>
                        <td>$<?php echo number_format($course['price'], 2); ?></td>
                        <td><span class="badge badge-<?php echo $course['is_published'] ? 'published' : 'draft'; ?>"><?php echo $course['is_published'] ? 'Published' : 'Draft'; ?></span></td>
                        <td><?php echo $course['enrollment_count']; ?></td>
                        <td>
                            <?php if (!$course['is_published']): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="course_id" value="<?php echo $course['course_id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Publish</button>
                                </form>
                            <?php endif; ?>
                            
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="change_status">
                                <input type="hidden" name="course_id" value="<?php echo $course['course_id']; ?>">
                                <select name="new_published" onchange="this.form.submit()">
                                    <option value="">Status</option>
                                    <option value="0">Draft</option>
                                    <option value="1">Published</option>
                                </select>
                            </form>
                            
                            <a href="<?php echo APP_URL; ?>/frontend/public/course_detail.php?id=<?php echo $course['course_id']; ?>" class="btn btn-sm btn-info">View</a>
                            
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure? This will delete all related data.');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="course_id" value="<?php echo $course['course_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
