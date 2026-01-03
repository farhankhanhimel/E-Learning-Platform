<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('instructor');

$instructor_id = $_SESSION['user_id'];
$success = '';
$error = '';
$course = null;
$course_id = isset($_GET['id']) ? intval($_GET['id']) : null;

// Check if editing existing course
if ($course_id) {
    $course = fetchOne("SELECT * FROM courses WHERE course_id = ? AND instructor_id = ?", [$course_id, $instructor_id]);
    if (!$course) {
        header("Location: my_courses.php");
        exit;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = intval($_POST['category_id']);
    $price = floatval($_POST['price']);
    $difficulty_level = $_POST['difficulty_level'];
    $is_published = intval($_POST['is_published']);
    
    if ($course_id) {
        // Update existing course
        $sql = "UPDATE courses SET title = ?, description = ?, category_id = ?, price = ?, 
                difficulty_level = ?, is_published = ? WHERE course_id = ? AND instructor_id = ?";
        if (execute($sql, [$title, $description, $category_id, $price, $difficulty_level, $is_published, $course_id, $instructor_id])) {
            $success = "Course updated successfully!";
            $course = fetchOne("SELECT * FROM courses WHERE course_id = ?", [$course_id]);
        } else {
            $error = "Failed to update course.";
        }
    } else {
        // Create new course - need to generate course_code
        $course_code = 'CRS' . time() . rand(100, 999);
        $sql = "INSERT INTO courses (course_code, title, description, instructor_id, category_id, price, difficulty_level, is_published) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        if (execute($sql, [$course_code, $title, $description, $instructor_id, $category_id, $price, $difficulty_level, $is_published])) {
            $course_id = getConnection()->insert_id;
            $success = "Course created successfully!";
            header("Location: edit_course.php?id=$course_id");
            exit;
        } else {
            $error = "Failed to create course.";
        }
    }
}

// Fetch categories
$categories = fetchAll("SELECT * FROM categories ORDER BY category_name");
?>

<?php include '../../includes/header.php'; ?>

<div class="container" style="padding: 60px 30px;">
    <div class="page-header">
        <h1><?php echo $course_id ? 'Edit Course' : 'Create New Course'; ?></h1>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label for="title">Course Title *</label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($course['title'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" rows="6" required><?php echo htmlspecialchars($course['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="category_id">Category *</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo (isset($course['category_id']) && $course['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="price">Price (USD) *</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo $course['price'] ?? '0.00'; ?>" required>
                </div>

                <div class="form-group">
                    <label for="difficulty_level">Difficulty Level *</label>
                    <select id="difficulty_level" name="difficulty_level" required>
                        <option value="beginner" <?php echo (isset($course['difficulty_level']) && $course['difficulty_level'] === 'beginner') ? 'selected' : ''; ?>>Beginner</option>
                        <option value="intermediate" <?php echo (isset($course['difficulty_level']) && $course['difficulty_level'] === 'intermediate') ? 'selected' : ''; ?>>Intermediate</option>
                        <option value="advanced" <?php echo (isset($course['difficulty_level']) && $course['difficulty_level'] === 'advanced') ? 'selected' : ''; ?>>Advanced</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="is_published">Status *</label>
                    <select id="is_published" name="is_published" required>
                        <option value="0" <?php echo (isset($course['is_published']) && $course['is_published'] == 0) ? 'selected' : ''; ?>>Draft</option>
                        <option value="1" <?php echo (isset($course['is_published']) && $course['is_published'] == 1) ? 'selected' : ''; ?>>Published</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $course_id ? 'Update Course' : 'Create Course'; ?>
                    </button>
                    <a href="my_courses.php" class="btn btn-secondary">Cancel</a>
                    <?php if ($course_id): ?>
                        <a href="manage_lessons.php?course_id=<?php echo $course_id; ?>" class="btn btn-info">Manage Lessons</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
