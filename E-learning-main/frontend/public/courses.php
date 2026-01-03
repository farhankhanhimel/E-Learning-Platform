<?php
require_once '../../backend/config/config.php';
require_once '../../backend/config/db.php';
require_once '../../backend/helpers/auth_helper.php';

// Get filter parameters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$level = $_GET['level'] ?? '';

// Build query
$where_clauses = ["c.is_published = 1"];
$params = [];

if ($search) {
    $where_clauses[] = "(c.title LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $where_clauses[] = "c.category_id = ?";
    $params[] = intval($category);
}

if ($level) {
    $where_clauses[] = "c.difficulty_level = ?";
    $params[] = $level;
}

$where_sql = implode(' AND ', $where_clauses);

// Fetch courses
$courses = fetchAll("SELECT c.*, cat.category_name, u.full_name as instructor_name,
                     COUNT(DISTINCT e.enrollment_id) as enrollment_count,
                     AVG(r.rating) as avg_rating
                     FROM courses c
                     LEFT JOIN categories cat ON c.category_id = cat.category_id
                     LEFT JOIN users u ON c.instructor_id = u.user_id
                     LEFT JOIN enrollments e ON c.course_id = e.course_id
                     LEFT JOIN reviews r ON c.course_id = r.course_id
                     WHERE $where_sql
                     GROUP BY c.course_id
                     ORDER BY c.created_at DESC", $params);

// Fetch categories for filter
$categories = fetchAll("SELECT * FROM categories ORDER BY category_name");
?>

<?php include '../includes/header.php'; ?>

<div class="hero">
    <div class="hero-content">
        <h1>Browse Our Courses</h1>
        <p>Discover thousands of courses and start learning today</p>
    </div>
</div>

<div class="container">
    <!-- Filters -->
    <div class="card">
        <div class="card-body">
            <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: end;">
                <div class="form-group" style="flex: 1; min-width: 200px; margin: 0;">
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" placeholder="Search courses..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group" style="min-width: 150px; margin: 0;">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo $category == $cat['category_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group" style="min-width: 150px; margin: 0;">
                    <label for="level">Level</label>
                    <select id="level" name="level">
                        <option value="">All Levels</option>
                        <option value="beginner" <?php echo $level === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
                        <option value="intermediate" <?php echo $level === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                        <option value="advanced" <?php echo $level === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="courses.php" class="btn btn-secondary">Clear</a>
            </form>
        </div>
    </div>

    <!-- Courses Grid -->
    <div class="courses-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px; margin-top: 30px;">
        <?php if (empty($courses)): ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #6b7280;">
                <h2>No courses found</h2>
                <p>Try adjusting your filters or search terms</p>
            </div>
        <?php else: ?>
            <?php foreach ($courses as $course): ?>
            <div class="course-card">
                <div class="course-image" style="height: 180px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                    📚
                </div>
                <div style="padding: 20px;">
                    <span class="badge"><?php echo htmlspecialchars($course['category_name']); ?></span>
                    <span class="badge badge-<?php echo $course['difficulty_level']; ?>"><?php echo ucfirst($course['difficulty_level']); ?></span>
                    
                    <h3 style="margin: 15px 0 10px 0;">
                        <a href="course_detail.php?id=<?php echo $course['course_id']; ?>" style="color: inherit; text-decoration: none;">
                            <?php echo htmlspecialchars($course['title']); ?>
                        </a>
                    </h3>
                    
                    <p style="color: #6b7280; font-size: 0.9rem; margin: 0 0 15px 0;">
                        <?php echo htmlspecialchars(substr($course['description'], 0, 100)) . '...'; ?>
                    </p>
                    
                    <div style="font-size: 0.85rem; color: #6b7280; margin-bottom: 15px;">
                        <div>👨‍🏫 <?php echo htmlspecialchars($course['instructor_name']); ?></div>
                        <div>👥 <?php echo $course['enrollment_count']; ?> students</div>
                        <?php if ($course['avg_rating']): ?>
                            <div>⭐ <?php echo number_format($course['avg_rating'], 1); ?>/5</div>
                        <?php endif; ?>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 1.5rem; font-weight: bold; color: #667eea;">
                            $<?php echo number_format($course['price'], 2); ?>
                        </span>
                        <a href="course_detail.php?id=<?php echo $course['course_id']; ?>" class="btn btn-primary">View Course</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
