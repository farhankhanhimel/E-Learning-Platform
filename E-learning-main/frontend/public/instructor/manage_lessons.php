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

$success = '';
$error = '';

// Handle lesson actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $lesson_order = intval($_POST['lesson_order']);
        $video_url = trim($_POST['video_url']);
        
        $sql = "INSERT INTO lessons (course_id, lesson_title, lesson_content, lesson_order, video_url) VALUES (?, ?, ?, ?, ?)";
        if (execute($sql, [$course_id, $title, $content, $lesson_order, $video_url])) {
            $success = "Lesson created successfully!";
        } else {
            $error = "Failed to create lesson.";
        }
    } elseif ($action === 'update') {
        $lesson_id = intval($_POST['lesson_id']);
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $lesson_order = intval($_POST['lesson_order']);
        $video_url = trim($_POST['video_url']);
        
        $sql = "UPDATE lessons SET lesson_title = ?, lesson_content = ?, lesson_order = ?, video_url = ? WHERE lesson_id = ?";
        if (execute($sql, [$title, $content, $lesson_order, $video_url, $lesson_id])) {
            $success = "Lesson updated successfully!";
        } else {
            $error = "Failed to update lesson.";
        }
    } elseif ($action === 'delete') {
        $lesson_id = intval($_POST['lesson_id']);
        $sql = "DELETE FROM lessons WHERE lesson_id = ?";
        if (execute($sql, [$lesson_id])) {
            $success = "Lesson deleted successfully!";
        } else {
            $error = "Failed to delete lesson.";
        }
    }
}

// Fetch all lessons for this course
$lessons = fetchAll("SELECT * FROM lessons WHERE course_id = ? ORDER BY lesson_order", [$course_id]);
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Manage Lessons: <?php echo htmlspecialchars($course['title']); ?></h1>
        <a href="my_courses.php" class="btn btn-secondary">Back to My Courses</a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Create New Lesson -->
    <div class="card">
        <div class="card-header">
            <h2>Create New Lesson</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label for="title">Lesson Title *</label>
                    <input type="text" id="title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="content">Content *</label>
                    <textarea id="content" name="content" rows="6" required></textarea>
                </div>
                <div class="form-group">
                    <label for="video_url">Video URL (YouTube, Vimeo, etc.)</label>
                    <input type="url" id="video_url" name="video_url" placeholder="https://youtube.com/...">
                </div>
                <div class="form-group">
                    <label for="lesson_order">Order *</label>
                    <input type="number" id="lesson_order" name="lesson_order" value="<?php echo count($lessons) + 1; ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Create Lesson</button>
            </form>
        </div>
    </div>

    <!-- Existing Lessons -->
    <div class="card">
        <div class="card-header">
            <h2>Course Lessons (<?php echo count($lessons); ?>)</h2>
        </div>
        <div class="card-body">
            <?php if (empty($lessons)): ?>
                <p style="text-align: center; color: #6b7280; padding: 20px;">No lessons yet. Create your first lesson above.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Title</th>
                            <th>Video</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lessons as $lesson): ?>
                        <tr>
                            <td><?php echo $lesson['lesson_order']; ?></td>
                            <td><?php echo htmlspecialchars($lesson['lesson_title']); ?></td>
                            <td><?php echo $lesson['video_url'] ? '✓ Yes' : '✗ No'; ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="editLesson(<?php echo htmlspecialchars(json_encode($lesson)); ?>)">Edit</button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="lesson_id" value="<?php echo $lesson['lesson_id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; overflow-y: auto;">
    <div style="background:white; margin:50px auto; padding:30px; max-width:800px; border-radius:10px;">
        <h2>Edit Lesson</h2>
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" id="edit_lesson_id" name="lesson_id">
            <div class="form-group">
                <label for="edit_title">Lesson Title *</label>
                <input type="text" id="edit_title" name="title" required>
            </div>
            <div class="form-group">
                <label for="edit_content">Content *</label>
                <textarea id="edit_content" name="content" rows="6" required></textarea>
            </div>
            <div class="form-group">
                <label for="edit_video_url">Video URL</label>
                <input type="url" id="edit_video_url" name="video_url">
            </div>
            <div class="form-group">
                <label for="edit_lesson_order">Order *</label>
                <input type="number" id="edit_lesson_order" name="lesson_order" required>
            </div>
            <button type="submit" class="btn btn-primary">Update Lesson</button>
            <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
        </form>
    </div>
</div>

<script>
function editLesson(lesson) {
    document.getElementById('edit_lesson_id').value = lesson.lesson_id;
    document.getElementById('edit_title').value = lesson.title;
    document.getElementById('edit_content').value = lesson.content;
    document.getElementById('edit_video_url').value = lesson.video_url || '';
    document.getElementById('edit_lesson_order').value = lesson.lesson_order;
    document.getElementById('editModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('editModal').style.display = 'none';
}
</script>

<?php include '../../includes/footer.php'; ?>
