<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('student');

$student_id = $_SESSION['user_id'];
$lesson_id = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : 0;
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// If only course_id provided, get first lesson
if ($course_id && !$lesson_id) {
    $first_lesson = fetchOne("SELECT lesson_id FROM lessons WHERE course_id = ? ORDER BY lesson_order LIMIT 1", [$course_id]);
    if ($first_lesson) {
        $lesson_id = $first_lesson['lesson_id'];
    }
}

// Fetch lesson and verify enrollment
if ($lesson_id) {
    $lesson = fetchOne("SELECT l.*, c.title as course_title, c.course_id
                        FROM lessons l
                        JOIN courses c ON l.course_id = c.course_id
                        JOIN enrollments e ON c.course_id = e.course_id
                        WHERE l.lesson_id = ? AND e.user_id = ?", [$lesson_id, $student_id]);
    
    if (!$lesson) {
        header("Location: my_courses.php");
        exit;
    }
    
    $course_id = $lesson['course_id'];
    
    // Get enrollment
    $enrollment = fetchOne("SELECT * FROM enrollments WHERE course_id = ? AND user_id = ?", [$course_id, $student_id]);
    
    // Mark lesson as viewed
    $tracking = fetchOne("SELECT * FROM progress_tracking WHERE enrollment_id = ? AND lesson_id = ?", 
                        [$enrollment['enrollment_id'], $lesson_id]);
    
    if (!$tracking) {
        execute("INSERT INTO progress_tracking (enrollment_id, lesson_id, is_completed) VALUES (?, ?, 1)", 
                    [$enrollment['enrollment_id'], $lesson_id]);
    } else if (!$tracking['is_completed']) {
        execute("UPDATE progress_tracking SET is_completed = 1, completed_at = NOW() WHERE progress_id = ?", 
                    [$tracking['progress_id']]);
    }
    
    // Update enrollment progress
    $progress = fetchOne("SELECT 
                         (COUNT(DISTINCT CASE WHEN pt.is_completed = 1 THEN pt.lesson_id END) * 100.0 / COUNT(DISTINCT l.lesson_id)) as percentage
                         FROM lessons l
                         LEFT JOIN progress_tracking pt ON l.lesson_id = pt.lesson_id AND pt.enrollment_id = ?
                         WHERE l.course_id = ?", [$enrollment['enrollment_id'], $course_id]);
    
    execute("UPDATE enrollments SET progress_percentage = ? WHERE enrollment_id = ?", 
                [round($progress['percentage']), $enrollment['enrollment_id']]);
}

// Get all lessons for navigation
$lessons = fetchAll("SELECT * FROM lessons WHERE course_id = ? ORDER BY lesson_order", [$course_id]);

// Get next and previous lessons
$current_index = array_search($lesson_id, array_column($lessons, 'lesson_id'));
$prev_lesson = $current_index > 0 ? $lessons[$current_index - 1] : null;
$next_lesson = $current_index < count($lessons) - 1 ? $lessons[$current_index + 1] : null;
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div style="display: grid; grid-template-columns: 300px 1fr; gap: 30px;">
        <!-- Lesson Sidebar -->
        <div>
            <div class="card" style="position: sticky; top: 20px;">
                <div class="card-header">
                    <h3 style="font-size: 1rem; margin: 0;"><?php echo htmlspecialchars($lesson['course_title']); ?></h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php 
                    $completed_lessons = fetchAll("SELECT lesson_id FROM progress_tracking 
                                                   WHERE enrollment_id = ? AND is_completed = 1", 
                                                  [$enrollment['enrollment_id']]);
                    $completed_ids = array_column($completed_lessons, 'lesson_id');
                    ?>
                    <?php foreach ($lessons as $l): ?>
                    <a href="view_lesson.php?lesson_id=<?php echo $l['lesson_id']; ?>" 
                       style="display: block; padding: 15px; text-decoration: none; color: inherit; border-bottom: 1px solid #e5e7eb; <?php echo $l['lesson_id'] == $lesson_id ? 'background: #f3f4f6;' : ''; ?>">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 1.2rem;">
                                <?php echo in_array($l['lesson_id'], $completed_ids) ? '✅' : '⭕'; ?>
                            </span>
                            <div style="flex: 1;">
                                <div style="font-size: 0.75rem; color: #6b7280;">Lesson <?php echo $l['lesson_order']; ?></div>
                                <div style="font-size: 0.9rem; font-weight: <?php echo $l['lesson_id'] == $lesson_id ? 'bold' : 'normal'; ?>;">
                                    <?php echo htmlspecialchars($l['lesson_title']); ?>
                                </div>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Lesson Content -->
        <div>
            <div class="card">
                <div class="card-body">
                    <h1 style="margin: 0 0 20px 0;"><?php echo htmlspecialchars($lesson['lesson_title']); ?></h1>
                    
                    <?php if ($lesson['video_url']): ?>
                    <div style="margin-bottom: 30px;">
                        <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 8px; background: #000;">
                            <?php
                            $video_url = $lesson['video_url'];
                            // Convert YouTube URLs to embed format
                            if (strpos($video_url, 'youtube.com') !== false || strpos($video_url, 'youtu.be') !== false) {
                                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video_url, $matches);
                                if (isset($matches[1])) {
                                    $video_url = "https://www.youtube.com/embed/" . $matches[1];
                                }
                            }
                            ?>
                            <iframe src="<?php echo htmlspecialchars($video_url); ?>" 
                                    style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;" 
                                    frameborder="0" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                    allowfullscreen></iframe>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div style="font-size: 1.1rem; line-height: 1.8;">
                        <?php echo nl2br(htmlspecialchars($lesson['lesson_content'])); ?>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; margin-top: 40px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
                        <?php if ($prev_lesson): ?>
                            <a href="view_lesson.php?lesson_id=<?php echo $prev_lesson['lesson_id']; ?>" class="btn btn-secondary">
                                ← Previous Lesson
                            </a>
                        <?php else: ?>
                            <div></div>
                        <?php endif; ?>
                        
                        <?php if ($next_lesson): ?>
                            <a href="view_lesson.php?lesson_id=<?php echo $next_lesson['lesson_id']; ?>" class="btn btn-primary">
                                Next Lesson →
                            </a>
                        <?php else: ?>
                            <a href="my_progress.php" class="btn btn-success">
                                View Progress & Certificate
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
