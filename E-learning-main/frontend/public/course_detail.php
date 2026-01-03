<?php
require_once '../../backend/config/config.php';
require_once '../../backend/config/db.php';
require_once '../../backend/helpers/auth_helper.php';

$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$success = '';
$error = '';

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (isLoggedIn() && hasRole('student')) {
        $rating = intval($_POST['rating']);
        $review_text = trim($_POST['review_text']);
        $user_id = $_SESSION['user_id'];
        
        // Check if student is enrolled
        $enrolled = fetchOne("SELECT * FROM enrollments WHERE course_id = ? AND user_id = ?", [$course_id, $user_id]);
        
        if (!$enrolled) {
            $error = "You must be enrolled in this course to leave a review.";
        } elseif ($rating < 1 || $rating > 5) {
            $error = "Rating must be between 1 and 5.";
        } else {
            // Check if review already exists
            $existing = fetchOne("SELECT * FROM reviews WHERE user_id = ? AND course_id = ?", [$user_id, $course_id]);
            
            if ($existing) {
                // Update existing review
                $sql = "UPDATE reviews SET rating = ?, review_text = ?, updated_at = NOW() WHERE review_id = ?";
                if (execute($sql, [$rating, $review_text, $existing['review_id']])) {
                    $success = "Your review has been updated!";
                } else {
                    $error = "Failed to update review.";
                }
            } else {
                // Insert new review
                $sql = "INSERT INTO reviews (user_id, course_id, rating, review_text) VALUES (?, ?, ?, ?)";
                if (execute($sql, [$user_id, $course_id, $rating, $review_text])) {
                    $success = "Thank you for your review!";
                } else {
                    $error = "Failed to submit review.";
                }
            }
        }
    }
}

// Fetch course details
$course = fetchOne("SELECT c.*, cat.category_name, u.full_name as instructor_name, u.bio as instructor_bio
                    FROM courses c
                    LEFT JOIN categories cat ON c.category_id = cat.category_id
                    LEFT JOIN users u ON c.instructor_id = u.user_id
                    WHERE c.course_id = ? AND c.is_published = 1", [$course_id]);

if (!$course) {
    header("Location: courses.php");
    exit;
}

// Fetch lessons
$lessons = fetchAll("SELECT * FROM lessons WHERE course_id = ? ORDER BY lesson_order", [$course_id]);

// Fetch reviews
$reviews = fetchAll("SELECT r.*, u.full_name 
                     FROM reviews r 
                     JOIN users u ON r.user_id = u.user_id 
                     WHERE r.course_id = ? 
                     ORDER BY r.created_at DESC 
                     LIMIT 10", [$course_id]);

// Check if student is enrolled
$is_enrolled = false;
if (isLoggedIn() && hasRole('student')) {
    $enrollment = fetchOne("SELECT * FROM enrollments WHERE course_id = ? AND user_id = ?", 
                           [$course_id, $_SESSION['user_id']]);
    $is_enrolled = !empty($enrollment);
}

// Get enrollment count and average rating
$stats = fetchOne("SELECT COUNT(DISTINCT e.enrollment_id) as enrollment_count,
                   AVG(r.rating) as avg_rating,
                   COUNT(DISTINCT r.review_id) as review_count
                   FROM courses c
                   LEFT JOIN enrollments e ON c.course_id = e.course_id
                   LEFT JOIN reviews r ON c.course_id = r.course_id
                   WHERE c.course_id = ?", [$course_id]);
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Course Header -->
    <div class="card">
        <div class="card-body">
            <div style="display: grid; grid-template-columns: 1fr 300px; gap: 30px;">
                <div>
                    <div style="margin-bottom: 15px;">
                        <span class="badge"><?php echo htmlspecialchars($course['category_name']); ?></span>
                        <span class="badge badge-<?php echo $course['difficulty_level']; ?>"><?php echo ucfirst($course['difficulty_level']); ?></span>
                    </div>
                    
                    <h1 style="margin: 0 0 15px 0;"><?php echo htmlspecialchars($course['title']); ?></h1>
                    <p style="font-size: 1.1rem; color: #6b7280; margin-bottom: 20px;">
                        <?php echo nl2br(htmlspecialchars($course['description'])); ?>
                    </p>
                    
                    <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                        <div>👨‍🏫 <?php echo htmlspecialchars($course['instructor_name']); ?></div>
                        <div>👥 <?php echo $stats['enrollment_count']; ?> students</div>
                        <div>📚 <?php echo count($lessons); ?> lessons</div>
                        <?php if ($stats['avg_rating']): ?>
                            <div>⭐ <?php echo number_format($stats['avg_rating'], 1); ?>/5 (<?php echo $stats['review_count']; ?> reviews)</div>
                        <?php endif; ?>
                    </div>
                    
                    <div style="padding: 15px; background: #f9fafb; border-radius: 8px;">
                        <strong>What you'll learn:</strong>
                        <ul style="margin: 10px 0 0 20px;">
                            <li>Comprehensive understanding of <?php echo htmlspecialchars($course['title']); ?></li>
                            <li>Hands-on practice with real-world examples</li>
                            <li>Certificate of completion</li>
                            <li>Lifetime access to course materials</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Enrollment Card -->
                <div>
                    <div class="card" style="position: sticky; top: 20px;">
                        <div style="height: 180px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 64px;">
                            📚
                        </div>
                        <div style="padding: 20px;">
                            <div style="font-size: 2rem; font-weight: bold; margin-bottom: 15px;">
                                $<?php echo number_format($course['price'], 2); ?>
                            </div>
                            
                            <?php if ($is_enrolled): ?>
                                <a href="my_courses.php" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;">Go to My Courses</a>
                                <a href="view_lesson.php?course_id=<?php echo $course_id; ?>" class="btn btn-info" style="width: 100%;">Continue Learning</a>
                            <?php else: ?>
                                <?php if (isLoggedIn() && hasRole('student')): ?>
                                    <form method="POST" action="enroll.php">
                                        <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                                        <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;">Enroll Now</button>
                                    </form>
                                <?php else: ?>
                                    <a href="<?php echo APP_URL; ?>/frontend/public/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;">Login to Enroll</a>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <div style="font-size: 0.85rem; color: #6b7280; margin-top: 15px;">
                                <div style="margin-bottom: 8px;">✓ Lifetime access</div>
                                <div style="margin-bottom: 8px;">✓ Certificate of completion</div>
                                <div style="margin-bottom: 8px;">✓ 30-day money-back guarantee</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Course Content -->
    <div class="card">
        <div class="card-header">
            <h2>Course Content</h2>
        </div>
        <div class="card-body">
            <?php if (empty($lessons)): ?>
                <p style="text-align: center; color: #6b7280;">No lessons available yet.</p>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php foreach ($lessons as $lesson): ?>
                    <div style="padding: 15px; border: 1px solid #e5e7eb; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong>Lesson <?php echo $lesson['lesson_order']; ?>:</strong>
                            <?php echo htmlspecialchars($lesson['lesson_title']); ?>
                            <?php if ($lesson['video_url']): ?>
                                <span style="margin-left: 10px;">🎥</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($is_enrolled): ?>
                            <a href="view_lesson.php?lesson_id=<?php echo $lesson['lesson_id']; ?>" class="btn btn-sm btn-primary">View</a>
                        <?php else: ?>
                            <span style="color: #6b7280; font-size: 0.9rem;">🔒 Enroll to access</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Reviews -->
    <div class="card">
        <div class="card-header">
            <h2>Student Reviews</h2>
        </div>
        <div class="card-body">
            <?php 
            // Check if student can write a review
            $can_review = false;
            $user_review = null;
            if (isLoggedIn() && hasRole('student') && $is_enrolled) {
                $can_review = true;
                $user_review = fetchOne("SELECT * FROM reviews WHERE user_id = ? AND course_id = ?", 
                                       [$_SESSION['user_id'], $course_id]);
            }
            ?>
            
            <?php if ($can_review): ?>
            <!-- Review Form -->
            <div style="padding: 20px; background: #f9fafb; border-radius: 8px; margin-bottom: 30px;">
                <h3 style="margin: 0 0 15px 0; font-size: 1.1rem;">
                    <?php echo $user_review ? 'Update Your Review' : 'Write a Review'; ?>
                </h3>
                <form method="POST">
                    <input type="hidden" name="submit_review" value="1">
                    
                    <div class="form-group">
                        <label for="rating">Rating *</label>
                        <select id="rating" name="rating" required style="max-width: 200px;">
                            <option value="">Select Rating</option>
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <option value="<?php echo $i; ?>" <?php echo ($user_review && $user_review['rating'] == $i) ? 'selected' : ''; ?>>
                                    <?php echo str_repeat('★', $i) . str_repeat('☆', 5-$i); ?> (<?php echo $i; ?>)
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="review_text">Your Review</label>
                        <textarea id="review_text" name="review_text" rows="4" placeholder="Share your experience with this course..."><?php echo $user_review ? htmlspecialchars($user_review['review_text']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <?php echo $user_review ? 'Update Review' : 'Submit Review'; ?>
                    </button>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Existing Reviews -->
            <h3 style="margin: 0 0 20px 0; font-size: 1rem; color: #6b7280;">
                All Reviews (<?php echo count($reviews); ?>)
            </h3>
            
            <?php if (empty($reviews)): ?>
                <p style="text-align: center; color: #6b7280;">No reviews yet. Be the first to review this course!</p>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                <div style="padding: 15px; border-bottom: 1px solid #e5e7eb;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <strong><?php echo htmlspecialchars($review['full_name']); ?></strong>
                        <div style="color: #f59e0b;">
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <?php echo $i < $review['rating'] ? '★' : '☆'; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <p style="margin: 0; color: #6b7280;"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                    <small style="color: #9ca3af;"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
