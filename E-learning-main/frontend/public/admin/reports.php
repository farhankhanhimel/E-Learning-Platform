<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('admin');

// Enrollment statistics by month
$enrollments_by_month = fetchAll("SELECT DATE_FORMAT(enrollment_date, '%Y-%m') as month, COUNT(*) as count 
                                   FROM enrollments 
                                   GROUP BY month 
                                   ORDER BY month DESC 
                                   LIMIT 12");

// Top courses by enrollment
$top_courses = fetchAll("SELECT c.title, c.price, COUNT(e.enrollment_id) as enrollment_count,
                         SUM(c.price) as total_revenue
                         FROM courses c
                         LEFT JOIN enrollments e ON c.course_id = e.course_id
                         GROUP BY c.course_id
                         ORDER BY enrollment_count DESC
                         LIMIT 10");

// Top instructors
$top_instructors = fetchAll("SELECT u.full_name, COUNT(DISTINCT c.course_id) as course_count,
                             COUNT(DISTINCT e.enrollment_id) as total_students,
                             AVG(r.rating) as avg_rating
                             FROM users u
                             LEFT JOIN courses c ON u.user_id = c.instructor_id
                             LEFT JOIN enrollments e ON c.course_id = e.course_id
                             LEFT JOIN reviews r ON c.course_id = r.course_id
                             WHERE u.role = 'instructor'
                             GROUP BY u.user_id
                             ORDER BY total_students DESC
                             LIMIT 10");

// Category distribution
$category_stats = fetchAll("SELECT cat.category_name, COUNT(c.course_id) as course_count,
                            COUNT(DISTINCT e.enrollment_id) as enrollment_count
                            FROM categories cat
                            LEFT JOIN courses c ON cat.category_id = c.category_id
                            LEFT JOIN enrollments e ON c.course_id = e.course_id
                            GROUP BY cat.category_id
                            ORDER BY course_count DESC");

// Revenue statistics
$revenue = fetchOne("SELECT SUM(c.price) as total_revenue,
                     AVG(c.price) as avg_course_price,
                     COUNT(DISTINCT e.enrollment_id) as total_enrollments
                     FROM courses c
                     JOIN enrollments e ON c.course_id = e.course_id");
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Platform Reports & Analytics</h1>
    </div>

    <!-- Revenue Overview -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Revenue</h3>
            <p class="stat-number">$<?php echo number_format($revenue['total_revenue'] ?? 0, 2); ?></p>
        </div>
        <div class="stat-card">
            <h3>Average Course Price</h3>
            <p class="stat-number">$<?php echo number_format($revenue['avg_course_price'] ?? 0, 2); ?></p>
        </div>
        <div class="stat-card">
            <h3>Total Enrollments</h3>
            <p class="stat-number"><?php echo number_format($revenue['total_enrollments'] ?? 0); ?></p>
        </div>
    </div>

    <!-- Top Courses -->
    <div class="card">
        <div class="card-header">
            <h2>Top 10 Courses by Enrollment</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Course Title</th>
                        <th>Price</th>
                        <th>Enrollments</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_courses as $course): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($course['title']); ?></td>
                        <td>$<?php echo number_format($course['price'], 2); ?></td>
                        <td><?php echo $course['enrollment_count']; ?></td>
                        <td>$<?php echo number_format($course['total_revenue'] ?? 0, 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top Instructors -->
    <div class="card">
        <div class="card-header">
            <h2>Top 10 Instructors by Students</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Instructor Name</th>
                        <th>Courses</th>
                        <th>Total Students</th>
                        <th>Avg Rating</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_instructors as $instructor): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($instructor['full_name']); ?></td>
                        <td><?php echo $instructor['course_count']; ?></td>
                        <td><?php echo $instructor['total_students']; ?></td>
                        <td><?php echo $instructor['avg_rating'] ? number_format($instructor['avg_rating'], 1) : 'N/A'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Category Distribution -->
    <div class="card">
        <div class="card-header">
            <h2>Category Distribution</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Courses</th>
                        <th>Enrollments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($category_stats as $cat): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($cat['category_name']); ?></td>
                        <td><?php echo $cat['course_count']; ?></td>
                        <td><?php echo $cat['enrollment_count']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Enrollment Trends -->
    <div class="card">
        <div class="card-header">
            <h2>Enrollment Trends (Last 12 Months)</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Enrollments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments_by_month as $month): ?>
                    <tr>
                        <td><?php echo date('F Y', strtotime($month['month'] . '-01')); ?></td>
                        <td><?php echo $month['count']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
