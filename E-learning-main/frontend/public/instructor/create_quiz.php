<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('instructor');

$instructor_id = $_SESSION['user_id'];

// Fetch instructor's courses for quiz creation
$courses = fetchAll("SELECT course_id, title FROM courses WHERE instructor_id = ? ORDER BY title", [$instructor_id]);

$success = '';
$error = '';
$quiz_id = isset($_GET['id']) ? intval($_GET['id']) : null;
$quiz = null;

// If editing, fetch quiz and questions
if ($quiz_id) {
    $quiz = fetchOne("SELECT q.* FROM quizzes q 
                      JOIN courses c ON q.course_id = c.course_id 
                      WHERE q.quiz_id = ? AND c.instructor_id = ?", [$quiz_id, $instructor_id]);
    if (!$quiz) {
        header("Location: my_quizzes.php");
        exit;
    }
    $questions = fetchAll("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY question_order", [$quiz_id]);
}

// Handle quiz creation/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quiz_action'])) {
    $course_id = intval($_POST['course_id']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $passing_score = intval($_POST['passing_score']);
    $time_limit = intval($_POST['time_limit']);
    
    if ($quiz_id) {
        $sql = "UPDATE quizzes SET title = ?, description = ?, passing_score = ?, time_limit_minutes = ? WHERE quiz_id = ?";
        if (execute($sql, [$title, $description, $passing_score, $time_limit, $quiz_id])) {
            $success = "Quiz updated successfully!";
            $quiz = fetchOne("SELECT * FROM quizzes WHERE quiz_id = ?", [$quiz_id]);
        } else {
            $error = "Failed to update quiz.";
        }
    } else {
        $sql = "INSERT INTO quizzes (course_id, title, description, passing_score, time_limit_minutes) VALUES (?, ?, ?, ?, ?)";
        if (execute($sql, [$course_id, $title, $description, $passing_score, $time_limit])) {
            $quiz_id = getConnection()->insert_id;
            $success = "Quiz created successfully!";
            header("Location: create_quiz.php?id=$quiz_id");
            exit;
        } else {
            $error = "Failed to create quiz.";
        }
    }
}

// Handle question creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['question_action'])) {
    $question_text = trim($_POST['question_text']);
    $question_type = $_POST['question_type'];
    $points = intval($_POST['points']);
    $question_order = intval($_POST['question_order']);
    $correct_answer = trim($_POST['correct_answer']);
    $options = $_POST['options'] ?? [];
    
    $sql = "INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, question_order, correct_answer, options) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $options_json = json_encode(array_filter($options));
    
    if (execute($sql, [$quiz_id, $question_text, $question_type, $points, $question_order, $correct_answer, $options_json])) {
        $success = "Question added successfully!";
        $questions = fetchAll("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY question_order", [$quiz_id]);
    } else {
        $error = "Failed to add question.";
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1><?php echo $quiz_id ? 'Edit Quiz' : 'Create New Quiz'; ?></h1>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Quiz Details Form -->
    <div class="card">
        <div class="card-header">
            <h2>Quiz Details</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="quiz_action" value="1">
                
                <div class="form-group">
                    <label for="course_id">Course *</label>
                    <select id="course_id" name="course_id" required <?php echo $quiz_id ? 'disabled' : ''; ?>>
                        <option value="">Select Course</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['course_id']; ?>" <?php echo (isset($quiz['course_id']) && $quiz['course_id'] == $course['course_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($quiz_id): ?>
                        <input type="hidden" name="course_id" value="<?php echo $quiz['course_id']; ?>">
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="title">Quiz Title *</label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($quiz['title'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($quiz['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="passing_score">Passing Score (%) *</label>
                    <input type="number" id="passing_score" name="passing_score" min="0" max="100" value="<?php echo $quiz['passing_score'] ?? '70'; ?>" required>
                </div>

                <div class="form-group">
                    <label for="time_limit">Time Limit (minutes) *</label>
                    <input type="number" id="time_limit" name="time_limit_minutes" min="1" value="<?php echo $quiz['time_limit_minutes'] ?? '30'; ?>" required>
                </div>

                <button type="submit" class="btn btn-primary"><?php echo $quiz_id ? 'Update Quiz' : 'Create Quiz'; ?></button>
            </form>
        </div>
    </div>

    <?php if ($quiz_id): ?>
    <!-- Add Questions -->
    <div class="card">
        <div class="card-header">
            <h2>Add Question</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="question_action" value="1">
                
                <div class="form-group">
                    <label for="question_text">Question *</label>
                    <textarea id="question_text" name="question_text" rows="3" required></textarea>
                </div>

                <div class="form-group">
                    <label for="question_type">Question Type *</label>
                    <select id="question_type" name="question_type" onchange="toggleOptions()" required>
                        <option value="multiple_choice">Multiple Choice</option>
                        <option value="true_false">True/False</option>
                        <option value="short_answer">Short Answer</option>
                    </select>
                </div>

                <div id="optionsContainer">
                    <div class="form-group">
                        <label>Options (one per line)</label>
                        <input type="text" name="options[]" placeholder="Option 1">
                        <input type="text" name="options[]" placeholder="Option 2">
                        <input type="text" name="options[]" placeholder="Option 3">
                        <input type="text" name="options[]" placeholder="Option 4">
                    </div>
                </div>

                <div class="form-group">
                    <label for="correct_answer">Correct Answer *</label>
                    <input type="text" id="correct_answer" name="correct_answer" required>
                </div>

                <div class="form-group">
                    <label for="points">Points *</label>
                    <input type="number" id="points" name="points" min="1" value="1" required>
                </div>

                <div class="form-group">
                    <label for="question_order">Order *</label>
                    <input type="number" id="question_order" name="question_order" value="<?php echo isset($questions) ? count($questions) + 1 : 1; ?>" required>
                </div>

                <button type="submit" class="btn btn-primary">Add Question</button>
            </form>
        </div>
    </div>

    <!-- Existing Questions -->
    <?php if (isset($questions) && !empty($questions)): ?>
    <div class="card">
        <div class="card-header">
            <h2>Questions (<?php echo count($questions); ?>)</h2>
        </div>
        <div class="card-body">
            <?php foreach ($questions as $index => $question): ?>
            <div style="border: 1px solid #e5e7eb; padding: 15px; margin-bottom: 15px; border-radius: 8px;">
                <strong>Q<?php echo $index + 1; ?>.</strong> <?php echo htmlspecialchars($question['question_text']); ?><br>
                <small style="color: #6b7280;">
                    Type: <?php echo ucwords(str_replace('_', ' ', $question['question_type'])); ?> | 
                    Points: <?php echo $question['points']; ?> | 
                    Correct Answer: <?php echo htmlspecialchars($question['correct_answer']); ?>
                </small>
                <?php if ($question['options']): ?>
                    <ul style="margin-top: 10px;">
                        <?php foreach (json_decode($question['options'], true) as $option): ?>
                            <li><?php echo htmlspecialchars($option); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<script>
function toggleOptions() {
    const type = document.getElementById('question_type').value;
    const container = document.getElementById('optionsContainer');
    container.style.display = (type === 'multiple_choice' || type === 'true_false') ? 'block' : 'none';
}
</script>

<?php include '../../includes/footer.php'; ?>
