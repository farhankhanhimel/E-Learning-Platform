<?php
/**
 * Admin Functions
 * Handles all admin-specific operations
 * Demonstrates: Admin role features, Complex analytics, User management
 */

require_once __DIR__ . '/../config/db.php';

/**
 * ADMIN FEATURE 1: User management - Get all users with statistics
 * Demonstrates: LEFT JOIN with COUNT aggregates
 * 
 * @param string $role Filter by role (optional)
 * @return array List of users with statistics
 */
function getAllUsers($role = null) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    // Build WHERE clause if role filter is provided
    $whereClause = '';
    if ($role) {
        $role = escapeString($conn, $role);
        $whereClause = "WHERE u.role = '$role'";
    }
    
    // Demonstrates: Complex LEFT JOINs with multiple COUNT aggregates
    $query = "SELECT 
                u.user_id,
                u.username,
                u.email,
                u.full_name,
                u.role,
                u.is_approved,
                u.created_at,
                COUNT(DISTINCT CASE WHEN u.role = 'student' THEN e.enrollment_id END) as enrollments_count,
                COUNT(DISTINCT CASE WHEN u.role = 'instructor' THEN c.course_id END) as courses_count,
                COUNT(DISTINCT cert.certificate_id) as certificates_count
              FROM users u
              LEFT JOIN enrollments e ON u.user_id = e.user_id
              LEFT JOIN courses c ON u.user_id = c.instructor_id
              LEFT JOIN certificates cert ON u.user_id = cert.user_id
              $whereClause
              GROUP BY u.user_id
              ORDER BY u.created_at DESC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * ADMIN FEATURE 2: Approve/Reject instructor accounts
 * Demonstrates: UPDATE operation, Authorization workflow
 * 
 * @param int $userId User ID to approve/reject
 * @param bool $approve True to approve, false to reject
 * @return array Result with success status
 */
function approveInstructor($userId, $approve) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Verify user is an instructor
    $checkQuery = "SELECT user_id, role FROM users WHERE user_id = $userId AND role = 'instructor'";
    $user = executeQuery($conn, $checkQuery);
    
    if (!$user || count($user) === 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'User not found or not an instructor'];
    }
    
    // Update approval status - Demonstrates UPDATE operation
    $isApproved = $approve ? 1 : 0;
    $updateQuery = "UPDATE users SET is_approved = $isApproved WHERE user_id = $userId";
    
    $success = executeNonQuery($conn, $updateQuery);
    
    closeDBConnection($conn);
    
    $message = $approve ? 'Instructor approved successfully' : 'Instructor approval revoked';
    
    return $success 
        ? ['success' => true, 'message' => $message]
        : ['success' => false, 'message' => 'Failed to update approval status'];
}

/**
 * Delete user account
 * Demonstrates: DELETE operation with CASCADE effects
 * 
 * @param int $userId User ID to delete
 * @return array Result with success status
 */
function deleteUser($userId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Prevent deleting admin accounts
    $checkQuery = "SELECT role FROM users WHERE user_id = $userId";
    $user = executeQuery($conn, $checkQuery);
    
    if (!$user || count($user) === 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'User not found'];
    }
    
    if ($user[0]['role'] === 'admin') {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Cannot delete admin account'];
    }
    
    // Delete user - Demonstrates DELETE with CASCADE effect
    $deleteQuery = "DELETE FROM users WHERE user_id = $userId";
    
    $success = executeNonQuery($conn, $deleteQuery);
    closeDBConnection($conn);
    
    return $success 
        ? ['success' => true, 'message' => 'User deleted successfully']
        : ['success' => false, 'message' => 'Failed to delete user'];
}

/**
 * ADMIN FEATURE 3: Platform analytics dashboard
 * Demonstrates: Complex aggregates (COUNT, AVG, SUM, MAX, MIN)
 * 
 * @return array Comprehensive platform statistics
 */
function getPlatformAnalytics() {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    // User statistics - Demonstrates: COUNT with CASE for conditional counting
    $userStatsQuery = "SELECT 
                        COUNT(*) as total_users,
                        SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as total_students,
                        SUM(CASE WHEN role = 'instructor' AND is_approved = 1 THEN 1 ELSE 0 END) as approved_instructors,
                        SUM(CASE WHEN role = 'instructor' AND is_approved = 0 THEN 1 ELSE 0 END) as pending_instructors,
                        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as total_admins
                       FROM users";
    
    $userStats = executeQuery($conn, $userStatsQuery);
    
    // Course statistics - Demonstrates: Multiple aggregate functions
    $courseStatsQuery = "SELECT 
                          COUNT(*) as total_courses,
                          SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) as published_courses,
                          SUM(CASE WHEN is_published = 0 THEN 1 ELSE 0 END) as draft_courses,
                          AVG(price) as avg_course_price,
                          MAX(price) as max_course_price,
                          MIN(price) as min_course_price,
                          SUM(duration_hours) as total_content_hours
                         FROM courses";
    
    $courseStats = executeQuery($conn, $courseStatsQuery);
    
    // Enrollment statistics - Demonstrates: COUNT with JOIN
    $enrollmentStatsQuery = "SELECT 
                              COUNT(*) as total_enrollments,
                              SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_enrollments,
                              SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_enrollments,
                              SUM(CASE WHEN status = 'dropped' THEN 1 ELSE 0 END) as dropped_enrollments,
                              AVG(progress_percentage) as avg_progress
                             FROM enrollments";
    
    $enrollmentStats = executeQuery($conn, $enrollmentStatsQuery);
    
    // Quiz statistics - Demonstrates: AVG, MAX, MIN aggregates
    $quizStatsQuery = "SELECT 
                        COUNT(DISTINCT q.quiz_id) as total_quizzes,
                        COUNT(DISTINCT qa.attempt_id) as total_attempts,
                        AVG(qa.percentage) as avg_score,
                        MAX(qa.percentage) as highest_score,
                        MIN(qa.percentage) as lowest_score,
                        SUM(CASE WHEN qa.passed = 1 THEN 1 ELSE 0 END) as passed_attempts
                       FROM quizzes q
                       LEFT JOIN quiz_attempts qa ON q.quiz_id = qa.quiz_id";
    
    $quizStats = executeQuery($conn, $quizStatsQuery);
    
    // Certificate statistics
    $certStatsQuery = "SELECT COUNT(*) as total_certificates FROM certificates";
    $certStats = executeQuery($conn, $certStatsQuery);
    
    // Revenue statistics (potential) - Demonstrates: SUM aggregate
    $revenueQuery = "SELECT 
                      SUM(c.price) as potential_revenue,
                      COUNT(e.enrollment_id) as paid_enrollments
                     FROM enrollments e
                     INNER JOIN courses c ON e.course_id = c.course_id";
    
    $revenueStats = executeQuery($conn, $revenueQuery);
    
    // Category statistics - Demonstrates: GROUP BY with COUNT
    $categoryStatsQuery = "SELECT 
                            cat.category_name,
                            COUNT(c.course_id) as course_count
                           FROM categories cat
                           LEFT JOIN courses c ON cat.category_id = c.category_id
                           GROUP BY cat.category_id
                           ORDER BY course_count DESC
                           LIMIT 10";
    
    $categoryStats = executeQuery($conn, $categoryStatsQuery);
    
    // Top performing courses - Demonstrates: Complex JOIN with ORDER BY
    $topCoursesQuery = "SELECT 
                          c.title,
                          c.course_code,
                          COUNT(DISTINCT e.enrollment_id) as enrollment_count,
                          AVG(e.progress_percentage) as avg_progress,
                          COALESCE(AVG(r.rating), 0) as avg_rating
                        FROM courses c
                        LEFT JOIN enrollments e ON c.course_id = e.course_id
                        LEFT JOIN reviews r ON c.course_id = r.course_id
                        WHERE c.is_published = 1
                        GROUP BY c.course_id
                        ORDER BY enrollment_count DESC
                        LIMIT 10";
    
    $topCourses = executeQuery($conn, $topCoursesQuery);
    
    // Recent activity - Demonstrates: UNION and ORDER BY
    $recentActivityQuery = "SELECT 
                              'New Enrollment' as activity_type,
                              CONCAT(u.full_name, ' enrolled in ', c.title) as description,
                              e.enrollment_date as activity_date
                            FROM enrollments e
                            INNER JOIN users u ON e.user_id = u.user_id
                            INNER JOIN courses c ON e.course_id = c.course_id
                            ORDER BY e.enrollment_date DESC
                            LIMIT 10";
    
    $recentActivity = executeQuery($conn, $recentActivityQuery);
    
    closeDBConnection($conn);
    
    return [
        'users' => $userStats && count($userStats) > 0 ? $userStats[0] : [],
        'courses' => $courseStats && count($courseStats) > 0 ? $courseStats[0] : [],
        'enrollments' => $enrollmentStats && count($enrollmentStats) > 0 ? $enrollmentStats[0] : [],
        'quizzes' => $quizStats && count($quizStats) > 0 ? $quizStats[0] : [],
        'certificates' => $certStats && count($certStats) > 0 ? $certStats[0] : [],
        'revenue' => $revenueStats && count($revenueStats) > 0 ? $revenueStats[0] : [],
        'categories' => $categoryStats ? $categoryStats : [],
        'top_courses' => $topCourses ? $topCourses : [],
        'recent_activity' => $recentActivity ? $recentActivity : []
    ];
}

/**
 * Manage categories - Get all categories with course count
 * Demonstrates: LEFT JOIN with COUNT, Hierarchical data (self-join)
 * 
 * @return array List of categories
 */
function getAllCategories() {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    // Demonstrates: Self-join for hierarchical data
    $query = "SELECT 
                c1.category_id,
                c1.category_name,
                c1.description,
                c2.category_name as parent_name,
                COUNT(DISTINCT co.course_id) as course_count
              FROM categories c1
              LEFT JOIN categories c2 ON c1.parent_category_id = c2.category_id
              LEFT JOIN courses co ON c1.category_id = co.category_id
              GROUP BY c1.category_id
              ORDER BY c2.category_name, c1.category_name";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * Create new category
 * Demonstrates: INSERT operation
 * 
 * @param string $categoryName Category name
 * @param string $description Category description
 * @param int|null $parentCategoryId Parent category ID (for hierarchical structure)
 * @return array Result with success status
 */
function createCategory($categoryName, $description, $parentCategoryId = null) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    $categoryName = escapeString($conn, sanitizeInput($categoryName));
    $description = escapeString($conn, sanitizeInput($description));
    
    // Check if category name already exists - Demonstrates UNIQUE constraint
    $checkQuery = "SELECT category_id FROM categories WHERE category_name = '$categoryName'";
    $existing = executeQuery($conn, $checkQuery);
    
    if ($existing && count($existing) > 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Category name already exists'];
    }
    
    // Insert category - Demonstrates hierarchical data with self-referencing foreign key
    $parentValue = $parentCategoryId ? $parentCategoryId : 'NULL';
    $insertQuery = "INSERT INTO categories (category_name, description, parent_category_id) 
                   VALUES ('$categoryName', '$description', $parentValue)";
    
    $success = executeNonQuery($conn, $insertQuery);
    
    if ($success) {
        $categoryId = getLastInsertId($conn);
        closeDBConnection($conn);
        return [
            'success' => true,
            'message' => 'Category created successfully',
            'category_id' => $categoryId
        ];
    } else {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Failed to create category'];
    }
}

/**
 * Update category
 * Demonstrates: UPDATE operation
 * 
 * @param int $categoryId Category ID
 * @param string $categoryName New category name
 * @param string $description New description
 * @return array Result with success status
 */
function updateCategory($categoryId, $categoryName, $description) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    $categoryName = escapeString($conn, sanitizeInput($categoryName));
    $description = escapeString($conn, sanitizeInput($description));
    
    $updateQuery = "UPDATE categories 
                   SET category_name = '$categoryName', 
                       description = '$description' 
                   WHERE category_id = $categoryId";
    
    $success = executeNonQuery($conn, $updateQuery);
    closeDBConnection($conn);
    
    return $success 
        ? ['success' => true, 'message' => 'Category updated successfully']
        : ['success' => false, 'message' => 'Failed to update category'];
}

/**
 * Delete category
 * Demonstrates: DELETE operation with RESTRICT constraint
 * 
 * @param int $categoryId Category ID
 * @return array Result with success status
 */
function deleteCategory($categoryId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Check if category has courses - Demonstrates RESTRICT constraint behavior
    $checkQuery = "SELECT COUNT(*) as count FROM courses WHERE category_id = $categoryId";
    $result = executeQuery($conn, $checkQuery);
    
    if ($result && $result[0]['count'] > 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Cannot delete category with associated courses'];
    }
    
    // Delete category
    $deleteQuery = "DELETE FROM categories WHERE category_id = $categoryId";
    
    $success = executeNonQuery($conn, $deleteQuery);
    closeDBConnection($conn);
    
    return $success 
        ? ['success' => true, 'message' => 'Category deleted successfully']
        : ['success' => false, 'message' => 'Failed to delete category'];
}

/**
 * Get all courses for moderation
 * Demonstrates: Complex JOIN with aggregates
 * 
 * @return array List of all courses with details
 */
function getAllCoursesForModeration() {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    $query = "SELECT 
                c.course_id,
                c.course_code,
                c.title,
                c.description,
                c.price,
                c.difficulty_level,
                c.is_published,
                c.created_at,
                u.full_name as instructor_name,
                u.email as instructor_email,
                cat.category_name,
                COUNT(DISTINCT e.enrollment_id) as enrollment_count,
                COUNT(DISTINCT l.lesson_id) as lesson_count,
                COALESCE(AVG(r.rating), 0) as avg_rating
              FROM courses c
              INNER JOIN users u ON c.instructor_id = u.user_id
              INNER JOIN categories cat ON c.category_id = cat.category_id
              LEFT JOIN enrollments e ON c.course_id = e.course_id
              LEFT JOIN lessons l ON c.course_id = l.course_id
              LEFT JOIN reviews r ON c.course_id = r.course_id
              GROUP BY c.course_id
              ORDER BY c.created_at DESC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * Delete course (admin moderation)
 * Demonstrates: DELETE operation with CASCADE
 * 
 * @param int $courseId Course ID
 * @return array Result with success status
 */
function deleteCourse($courseId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Delete course - CASCADE will handle related records
    $deleteQuery = "DELETE FROM courses WHERE course_id = $courseId";
    
    $success = executeNonQuery($conn, $deleteQuery);
    closeDBConnection($conn);
    
    return $success 
        ? ['success' => true, 'message' => 'Course deleted successfully']
        : ['success' => false, 'message' => 'Failed to delete course'];
}

/**
 * Get activity logs for monitoring
 * Demonstrates: JOIN with ORDER BY and LIMIT
 * 
 * @param int $limit Number of records to retrieve
 * @return array List of activity logs
 */
function getActivityLogs($limit = 100) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    $query = "SELECT 
                al.log_id,
                al.action,
                al.table_name,
                al.record_id,
                al.details,
                al.ip_address,
                al.created_at,
                u.full_name as user_name,
                u.role as user_role
              FROM activity_logs al
              LEFT JOIN users u ON al.user_id = u.user_id
              ORDER BY al.created_at DESC
              LIMIT $limit";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * Get pending instructor approvals
 * Demonstrates: SELECT with WHERE clause for filtering
 * 
 * @return array List of pending instructors
 */
function getPendingInstructors() {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    $query = "SELECT 
                user_id,
                username,
                email,
                full_name,
                bio,
                created_at
              FROM users
              WHERE role = 'instructor' AND is_approved = 0
              ORDER BY created_at ASC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * Get instructor performance report
 * Demonstrates: Complex aggregates with multiple JOINs
 * 
 * @return array List of instructors with performance metrics
 */
function getInstructorPerformanceReport() {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    $query = "SELECT 
                u.user_id,
                u.full_name,
                u.email,
                COUNT(DISTINCT c.course_id) as total_courses,
                SUM(CASE WHEN c.is_published = 1 THEN 1 ELSE 0 END) as published_courses,
                COUNT(DISTINCT e.enrollment_id) as total_enrollments,
                COALESCE(AVG(r.rating), 0) as avg_rating,
                COUNT(DISTINCT r.review_id) as total_reviews,
                SUM(c.price * (SELECT COUNT(*) FROM enrollments WHERE course_id = c.course_id)) as total_revenue
              FROM users u
              LEFT JOIN courses c ON u.user_id = c.instructor_id
              LEFT JOIN enrollments e ON c.course_id = e.course_id
              LEFT JOIN reviews r ON c.course_id = r.course_id
              WHERE u.role = 'instructor' AND u.is_approved = 1
              GROUP BY u.user_id
              ORDER BY total_enrollments DESC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * Search users by name or email
 * Demonstrates: SELECT with LIKE operator for pattern matching
 * 
 * @param string $searchTerm Search term
 * @return array List of matching users
 */
function searchUsers($searchTerm) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    $searchTerm = escapeString($conn, sanitizeInput($searchTerm));
    
    $query = "SELECT 
                user_id,
                username,
                email,
                full_name,
                role,
                is_approved,
                created_at
              FROM users
              WHERE full_name LIKE '%$searchTerm%' 
                 OR email LIKE '%$searchTerm%'
                 OR username LIKE '%$searchTerm%'
              ORDER BY full_name";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}
?>
