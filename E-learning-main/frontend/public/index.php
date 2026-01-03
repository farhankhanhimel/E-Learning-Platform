<?php
/**
 * Homepage
 * Static content with dynamic course listings
 */

require_once __DIR__ . '/../../backend/config/config.php';
require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/helpers/auth_helper.php';

$pageTitle = 'Home';

// Get featured courses - Dynamic content
$conn = getDBConnection();
$featuredCourses = [];

if ($conn) {
    // Demonstrates: Complex JOIN with aggregates for featured courses
    $query = "SELECT 
                c.course_id,
                c.title,
                c.description,
                c.thumbnail,
                c.price,
                c.difficulty_level,
                u.full_name as instructor_name,
                cat.category_name,
                COUNT(DISTINCT e.enrollment_id) as student_count,
                COALESCE(AVG(r.rating), 0) as avg_rating
              FROM courses c
              INNER JOIN users u ON c.instructor_id = u.user_id
              INNER JOIN categories cat ON c.category_id = cat.category_id
              LEFT JOIN enrollments e ON c.course_id = e.course_id
              LEFT JOIN reviews r ON c.course_id = r.course_id
              WHERE c.is_published = 1
              GROUP BY c.course_id
              ORDER BY student_count DESC
              LIMIT 6";
    
    $featuredCourses = executeQuery($conn, $query);
    closeDBConnection($conn);
}

include __DIR__ . '/../includes/header.php';
?>

<!-- Hero Section - Static Content -->
<section class="hero">
    <div class="container">
        <div class="hero-content">
            <h1>Welcome to E-Learning Platform</h1>
            <p>Master new skills and advance your career with our comprehensive online courses</p>
            <a href="courses.php" class="btn-primary">Browse Courses</a>
        </div>
    </div>
</section>

<!-- Statistics Section - Dynamic Content -->
<?php
if ($conn = getDBConnection()) {
    // Get platform statistics - Demonstrates: Aggregate functions
    $statsQuery = "SELECT 
                    (SELECT COUNT(*) FROM users WHERE role = 'student') as total_students,
                    (SELECT COUNT(*) FROM courses WHERE is_published = 1) as total_courses,
                    (SELECT COUNT(*) FROM users WHERE role = 'instructor' AND is_approved = 1) as total_instructors,
                    (SELECT COUNT(*) FROM certificates) as total_certificates";
    
    $stats = executeQuery($conn, $statsQuery);
    closeDBConnection($conn);
    
    if ($stats && count($stats) > 0):
        $stat = $stats[0];
?>
<section class="stats-section">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stat['total_students']); ?></div>
                <div class="stat-label">Active Students</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stat['total_courses']); ?></div>
                <div class="stat-label">Available Courses</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stat['total_instructors']); ?></div>
                <div class="stat-label">Expert Instructors</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stat['total_certificates']); ?></div>
                <div class="stat-label">Certificates Issued</div>
            </div>
        </div>
    </div>
</section>
<?php 
    endif;
}
?>

<!-- Featured Courses Section - Dynamic Content -->
<section class="courses-section">
    <div class="container">
        <div class="section-header">
            <h2>Featured Courses</h2>
            <p>Explore our most popular courses taught by expert instructors</p>
        </div>
        <div class="courses-grid">
            <?php if ($featuredCourses && count($featuredCourses) > 0): ?>
                <?php foreach ($featuredCourses as $course): ?>
                    <div class="course-card">
                        <div class="course-image">
                            <?php echo strtoupper(substr($course['title'], 0, 2)); ?>
                        </div>
                        <div class="course-content">
                            <span class="course-category"><?php echo htmlspecialchars($course['category_name']); ?></span>
                            <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                            <p class="course-instructor"><?php echo htmlspecialchars($course['instructor_name']); ?></p>
                            <div class="course-meta">
                                <div>
                                    <span class="course-rating"><?php echo number_format($course['avg_rating'], 1); ?></span>
                                    <div class="course-students"><?php echo number_format($course['student_count']); ?> students</div>
                                </div>
                                <span class="course-price">$<?php echo number_format($course['price'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No courses available at the moment.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
