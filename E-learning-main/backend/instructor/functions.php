<?php
/**
 * Instructor Functions
 * Handles instructor-specific operations
 * Demonstrates: CRUD operations, JOINs, Aggregate functions for analytics
 */

require_once __DIR__ . '/../includes/db.php';

/**
 * INSTRUCTOR FEATURE 1: Create a new course
 * Demonstrates: INSERT operation (CREATE in CRUD)
 * 
 * @param int $instructor_id Instructor user ID
 * @param array $course_data Course data
 * @return array Result with success status and course_id
 */
function create_course($instructor_id, $course_data) {
    global $db;
    
    $instructor_id = intval($instructor_id);
    
    // Validate required fields
    $required = ['title', 'category_id', 'description', 'difficulty_level'];
    foreach ($required as $field) {
        if (empty($course_data[$field])) {
            return ['success' => false, 'message' => "Field '$field' is required"];
        }
    }
    
    // Escape inputs
    $title = db_escape($db, $course_data['title']);
    $slug = db_escape($db, create_slug($course_data['title']));
    $category_id = intval($course_data['category_id']);
    $description = db_escape($db, $course_data['description']);
    $short_description = isset($course_data['short_description']) ? 
                         db_escape($db, $course_data['short_description']) : '';
    $price = isset($course_data['price']) ? floatval($course_data['price']) : 0.00;
    $difficulty_level = db_escape($db, $course_data['difficulty_level']);
    $duration_hours = isset($course_data['duration_hours']) ? 
                      floatval($course_data['duration_hours']) : 0.00;
    $requirements = isset($course_data['requirements']) ? 
                    db_escape($db, $course_data['requirements']) : '';
    $learning_outcomes = isset($course_data['learning_outcomes']) ? 
                         db_escape($db, $course_data['learning_outcomes']) : '';
    
    // INSERT course - CREATE operation
    $insert_query = "INSERT INTO courses 
                     (instructor_id, category_id, title, slug, description, short_description, 
                      price, difficulty_level, duration_hours, requirements, learning_outcomes, 
                      is_published, created_at) 
                     VALUES 
                     ($instructor_id, $category_id, '$title', '$slug', '$description', 
                      '$short_description', $price, '$difficulty_level', $duration_hours, 
                      '$requirements', '$learning_outcomes', 0, NOW())";
    
    if (db_execute($db, $insert_query)) {
        $course_id = db_insert_id($db);
        
        // Log activity
        log_activity($db, $instructor_id, 'course_create', "Created course: $title");
        
        return [
            'success' => true,
            'message' => 'Course created successfully',
            'course_id' => $course_id
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to create course'];
}

/**
 * INSTRUCTOR FEATURE 2: Update course content dynamically
 * Demonstrates: UPDATE operation (CRUD)
 * 
 * @param int $course_id Course ID
 * @param int $instructor_id Instructor user ID
 * @param array $course_data Updated course data
 * @return array Result with success status
 */
function update_course($course_id, $instructor_id, $course_data) {
    global $db;
    
    $course_id = intval($course_id);
    $instructor_id = intval($instructor_id);
    
    // Verify ownership
    $check_query = "SELECT course_id FROM courses 
                    WHERE course_id = $course_id AND instructor_id = $instructor_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) === 0) {
        return ['success' => false, 'message' => 'Course not found or access denied'];
    }
    
    // Build UPDATE query dynamically
    $updates = array();
    
    if (isset($course_data['title'])) {
        $title = db_escape($db, $course_data['title']);
        $slug = db_escape($db, create_slug($course_data['title']));
        $updates[] = "title = '$title'";
        $updates[] = "slug = '$slug'";
    }
    
    if (isset($course_data['category_id'])) {
        $category_id = intval($course_data['category_id']);
        $updates[] = "category_id = $category_id";
    }
    
    if (isset($course_data['description'])) {
        $description = db_escape($db, $course_data['description']);
        $updates[] = "description = '$description'";
    }
    
    if (isset($course_data['short_description'])) {
        $short_description = db_escape($db, $course_data['short_description']);
        $updates[] = "short_description = '$short_description'";
    }
    
    if (isset($course_data['price'])) {
        $price = floatval($course_data['price']);
        $updates[] = "price = $price";
    }
    
    if (isset($course_data['difficulty_level'])) {
        $difficulty_level = db_escape($db, $course_data['difficulty_level']);
        $updates[] = "difficulty_level = '$difficulty_level'";
    }
    
    if (isset($course_data['duration_hours'])) {
        $duration_hours = floatval($course_data['duration_hours']);
        $updates[] = "duration_hours = $duration_hours";
    }
    
    if (isset($course_data['requirements'])) {
        $requirements = db_escape($db, $course_data['requirements']);
        $updates[] = "requirements = '$requirements'";
    }
    
    if (isset($course_data['learning_outcomes'])) {
        $learning_outcomes = db_escape($db, $course_data['learning_outcomes']);
        $updates[] = "learning_outcomes = '$learning_outcomes'";
    }
    
    if (isset($course_data['is_published'])) {
        $is_published = intval($course_data['is_published']);
        $updates[] = "is_published = $is_published";
    }
    
    if (empty($updates)) {
        return ['success' => false, 'message' => 'No data to update'];
    }
    
    $update_string = implode(', ', $updates);
    
    // UPDATE query
    $update_query = "UPDATE courses SET $update_string, updated_at = NOW() 
                     WHERE course_id = $course_id";
    
    if (db_execute($db, $update_query)) {
        log_activity($db, $instructor_id, 'course_update', "Updated course ID: $course_id");
        return ['success' => true, 'message' => 'Course updated successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to update course'];
}

/**
 * Delete a course
 * Demonstrates: DELETE operation (CRUD), CASCADE delete
 * 
 * @param int $course_id Course ID
 * @param int $instructor_id Instructor user ID
 * @return array Result with success status
 */
function delete_course($course_id, $instructor_id) {
    global $db;
    
    $course_id = intval($course_id);
    $instructor_id = intval($instructor_id);
    
    // Verify ownership
    $check_query = "SELECT title FROM courses 
                    WHERE course_id = $course_id AND instructor_id = $instructor_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) === 0) {
        return ['success' => false, 'message' => 'Course not found or access denied'];
    }
    
    $course = db_fetch($result);
    
    // DELETE query - Cascades to related records (lessons, enrollments, etc.)
    $delete_query = "DELETE FROM courses WHERE course_id = $course_id";
    
    if (db_execute($db, $delete_query)) {
        log_activity($db, $instructor_id, 'course_delete', "Deleted course: {$course['title']}");
        return ['success' => true, 'message' => 'Course deleted successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to delete course'];
}

/**
 * Get instructor's courses
 * Demonstrates: SELECT with JOIN, READ operation
 * 
 * @param int $instructor_id Instructor user ID
 * @return array Array of courses
 */
function get_instructor_courses($instructor_id) {
    global $db;
    
    $instructor_id = intval($instructor_id);
    
    // SELECT with JOIN - Combines courses with category and enrollment count
    // Demonstrates Aggregate function COUNT
    $query = "SELECT 
                c.course_id,
                c.title,
                c.slug,
                c.description,
                c.price,
                c.difficulty_level,
                c.duration_hours,
                c.is_published,
                c.is_featured,
                c.created_at,
                c.updated_at,
                cat.category_name,
                COUNT(DISTINCT e.enrollment_id) AS enrollment_count,
                ROUND(AVG(r.rating), 2) AS avg_rating,
                COUNT(DISTINCT r.review_id) AS review_count
              FROM courses c
              INNER JOIN categories cat ON c.category_id = cat.category_id
              LEFT JOIN enrollments e ON c.course_id = e.course_id
              LEFT JOIN reviews r ON c.course_id = r.course_id AND r.is_approved = 1
              WHERE c.instructor_id = $instructor_id
              GROUP BY c.course_id
              ORDER BY c.created_at DESC";
    
    $result = db_query($db, $query);
    return db_fetch_all($result);
}

/**
 * Create a lesson for a course
 * Demonstrates: INSERT operation, One-to-Many relationship
 * 
 * @param int $course_id Course ID
 * @param int $instructor_id Instructor user ID
 * @param array $lesson_data Lesson data
 * @return array Result with success status
 */
function create_lesson($course_id, $instructor_id, $lesson_data) {
    global $db;
    
    $course_id = intval($course_id);
    $instructor_id = intval($instructor_id);
    
    // Verify course ownership
    $check_query = "SELECT course_id FROM courses 
                    WHERE course_id = $course_id AND instructor_id = $instructor_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) === 0) {
        return ['success' => false, 'message' => 'Course not found or access denied'];
    }
    
    // Validate required fields
    if (empty($lesson_data['title']) || empty($lesson_data['content'])) {
        return ['success' => false, 'message' => 'Title and content are required'];
    }
    
    // Escape inputs
    $title = db_escape($db, $lesson_data['title']);
    $slug = db_escape($db, create_slug($lesson_data['title']));
    $content = db_escape($db, $lesson_data['content']);
    $video_url = isset($lesson_data['video_url']) ? 
                 db_escape($db, $lesson_data['video_url']) : '';
    $duration_minutes = isset($lesson_data['duration_minutes']) ? 
                        intval($lesson_data['duration_minutes']) : 0;
    $order_index = isset($lesson_data['order_index']) ? 
                   intval($lesson_data['order_index']) : 0;
    $is_preview = isset($lesson_data['is_preview']) ? 
                  intval($lesson_data['is_preview']) : 0;
    
    // INSERT lesson - One-to-Many relationship (one course has many lessons)
    $insert_query = "INSERT INTO lessons 
                     (course_id, title, slug, content, video_url, duration_minutes, 
                      order_index, is_preview, created_at) 
                     VALUES 
                     ($course_id, '$title', '$slug', '$content', '$video_url', 
                      $duration_minutes, $order_index, $is_preview, NOW())";
    
    if (db_execute($db, $insert_query)) {
        $lesson_id = db_insert_id($db);
        
        log_activity($db, $instructor_id, 'lesson_create', "Created lesson: $title");
        
        return [
            'success' => true,
            'message' => 'Lesson created successfully',
            'lesson_id' => $lesson_id
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to create lesson'];
}

/**
 * Update a lesson
 * Demonstrates: UPDATE operation
 * 
 * @param int $lesson_id Lesson ID
 * @param int $instructor_id Instructor user ID
 * @param array $lesson_data Updated lesson data
 * @return array Result with success status
 */
function update_lesson($lesson_id, $instructor_id, $lesson_data) {
    global $db;
    
    $lesson_id = intval($lesson_id);
    $instructor_id = intval($instructor_id);
    
    // Verify ownership through course
    $check_query = "SELECT l.lesson_id FROM lessons l 
                    INNER JOIN courses c ON l.course_id = c.course_id 
                    WHERE l.lesson_id = $lesson_id AND c.instructor_id = $instructor_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) === 0) {
        return ['success' => false, 'message' => 'Lesson not found or access denied'];
    }
    
    // Build UPDATE query
    $updates = array();
    
    if (isset($lesson_data['title'])) {
        $title = db_escape($db, $lesson_data['title']);
        $slug = db_escape($db, create_slug($lesson_data['title']));
        $updates[] = "title = '$title'";
        $updates[] = "slug = '$slug'";
    }
    
    if (isset($lesson_data['content'])) {
        $content = db_escape($db, $lesson_data['content']);
        $updates[] = "content = '$content'";
    }
    
    if (isset($lesson_data['video_url'])) {
        $video_url = db_escape($db, $lesson_data['video_url']);
        $updates[] = "video_url = '$video_url'";
    }
    
    if (isset($lesson_data['duration_minutes'])) {
        $duration_minutes = intval($lesson_data['duration_minutes']);
        $updates[] = "duration_minutes = $duration_minutes";
    }
    
    if (isset($lesson_data['order_index'])) {
        $order_index = intval($lesson_data['order_index']);
        $updates[] = "order_index = $order_index";
    }
    
    if (isset($lesson_data['is_preview'])) {
        $is_preview = intval($lesson_data['is_preview']);
        $updates[] = "is_preview = $is_preview";
    }
    
    if (isset($lesson_data['is_published'])) {
        $is_published = intval($lesson_data['is_published']);
        $updates[] = "is_published = $is_published";
    }
    
    if (empty($updates)) {
        return ['success' => false, 'message' => 'No data to update'];
    }
    
    $update_string = implode(', ', $updates);
    
    $update_query = "UPDATE lessons SET $update_string, updated_at = NOW() 
                     WHERE lesson_id = $lesson_id";
    
    if (db_execute($db, $update_query)) {
        log_activity($db, $instructor_id, 'lesson_update', "Updated lesson ID: $lesson_id");
        return ['success' => true, 'message' => 'Lesson updated successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to update lesson'];
}

/**
 * Delete a lesson
 * Demonstrates: DELETE operation
 * 
 * @param int $lesson_id Lesson ID
 * @param int $instructor_id Instructor user ID
 * @return array Result with success status
 */
function delete_lesson($lesson_id, $instructor_id) {
    global $db;
    
    $lesson_id = intval($lesson_id);
    $instructor_id = intval($instructor_id);
    
    // Verify ownership
    $check_query = "SELECT l.lesson_id, l.title FROM lessons l 
                    INNER JOIN courses c ON l.course_id = c.course_id 
                    WHERE l.lesson_id = $lesson_id AND c.instructor_id = $instructor_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) === 0) {
        return ['success' => false, 'message' => 'Lesson not found or access denied'];
    }
    
    $lesson = db_fetch($result);
    
    // DELETE query
    $delete_query = "DELETE FROM lessons WHERE lesson_id = $lesson_id";
    
    if (db_execute($db, $delete_query)) {
        log_activity($db, $instructor_id, 'lesson_delete', "Deleted lesson: {$lesson['title']}");
        return ['success' => true, 'message' => 'Lesson deleted successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to delete lesson'];
}

/**
 * Get lessons for a course
 * Demonstrates: SELECT with ORDER BY
 * 
 * @param int $course_id Course ID
 * @param int $instructor_id Instructor user ID
 * @return array Array of lessons
 */
function get_course_lessons($course_id, $instructor_id) {
    global $db;
    
    $course_id = intval($course_id);
    $instructor_id = intval($instructor_id);
    
    // Verify ownership
    $check_query = "SELECT course_id FROM courses 
                    WHERE course_id = $course_id AND instructor_id = $instructor_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) === 0) {
        return array();
    }
    
    // SELECT lessons ordered by order_index
    $query = "SELECT 
                lesson_id,
                title,
                slug,
                duration_minutes,
                order_index,
                is_preview,
                is_published,
                created_at,
                updated_at
              FROM lessons
              WHERE course_id = $course_id
              ORDER BY order_index ASC, lesson_id ASC";
    
    $result = db_query($db, $query);
    return db_fetch_all($result);
}

/**
 * INSTRUCTOR FEATURE 3: View student performance analytics
 * Demonstrates: Complex JOIN, Multiple aggregate functions (AVG, COUNT, MAX, MIN)
 * 
 * @param int $instructor_id Instructor user ID
 * @param int $course_id Optional course ID to filter
 * @return array Analytics data
 */
function get_student_performance_analytics($instructor_id, $course_id = null) {
    global $db;
    
    $instructor_id = intval($instructor_id);
    
    $where_clause = "WHERE c.instructor_id = $instructor_id";
    if ($course_id !== null) {
        $course_id = intval($course_id);
        $where_clause .= " AND c.course_id = $course_id";
    }
    
    // Complex query with multiple JOINs and Aggregate functions
    // Demonstrates: INNER JOIN, LEFT JOIN, COUNT, AVG, MAX, MIN
    $query = "SELECT 
                c.course_id,
                c.title AS course_title,
                COUNT(DISTINCT e.user_id) AS total_students,
                COUNT(DISTINCT CASE WHEN e.is_completed = 1 THEN e.user_id END) AS completed_students,
                ROUND(AVG(e.completion_percentage), 2) AS avg_completion_rate,
                ROUND(MIN(e.completion_percentage), 2) AS min_completion,
                ROUND(MAX(e.completion_percentage), 2) AS max_completion,
                COUNT(DISTINCT qa.attempt_id) AS total_quiz_attempts,
                ROUND(AVG(qa.percentage), 2) AS avg_quiz_score,
                COUNT(DISTINCT CASE WHEN qa.is_passed = 1 THEN qa.attempt_id END) AS passed_attempts,
                COUNT(DISTINCT cert.certificate_id) AS certificates_issued,
                ROUND(AVG(r.rating), 2) AS avg_rating,
                COUNT(DISTINCT r.review_id) AS total_reviews
              FROM courses c
              LEFT JOIN enrollments e ON c.course_id = e.course_id
              LEFT JOIN quiz_attempts qa ON e.enrollment_id = qa.enrollment_id
              LEFT JOIN certificates cert ON e.enrollment_id = cert.enrollment_id
              LEFT JOIN reviews r ON c.course_id = r.course_id AND r.is_approved = 1
              $where_clause
              GROUP BY c.course_id, c.title
              ORDER BY total_students DESC";
    
    $result = db_query($db, $query);
    return db_fetch_all($result);
}

/**
 * Get detailed student list for a course with individual performance
 * Demonstrates: JOIN operations, Subqueries
 * 
 * @param int $course_id Course ID
 * @param int $instructor_id Instructor user ID
 * @return array Array of student performance data
 */
function get_course_students_detail($course_id, $instructor_id) {
    global $db;
    
    $course_id = intval($course_id);
    $instructor_id = intval($instructor_id);
    
    // Verify ownership
    $check_query = "SELECT course_id FROM courses 
                    WHERE course_id = $course_id AND instructor_id = $instructor_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) === 0) {
        return array();
    }
    
    // Complex query showing individual student performance
    // Demonstrates multiple JOINs and aggregate functions
    $query = "SELECT 
                u.user_id,
                u.username,
                u.full_name,
                u.email,
                e.enrollment_id,
                e.enrolled_at,
                e.completion_percentage,
                e.last_accessed,
                e.is_completed,
                COUNT(DISTINCT pt.progress_id) AS lessons_completed,
                COUNT(DISTINCT qa.attempt_id) AS quiz_attempts,
                ROUND(AVG(qa.percentage), 2) AS avg_quiz_score,
                MAX(qa.percentage) AS best_quiz_score,
                cert.certificate_code,
                cert.issued_date AS certificate_issued
              FROM enrollments e
              INNER JOIN users u ON e.user_id = u.user_id
              LEFT JOIN progress_tracking pt ON e.enrollment_id = pt.enrollment_id 
                                             AND pt.is_completed = 1
              LEFT JOIN quiz_attempts qa ON e.enrollment_id = qa.enrollment_id
              LEFT JOIN certificates cert ON e.enrollment_id = cert.enrollment_id
              WHERE e.course_id = $course_id
              GROUP BY u.user_id, e.enrollment_id
              ORDER BY e.enrolled_at DESC";
    
    $result = db_query($db, $query);
    return db_fetch_all($result);
}

/**
 * Get quiz statistics for instructor's courses
 * Demonstrates: Aggregate functions for quiz analysis
 * 
 * @param int $instructor_id Instructor user ID
 * @param int $quiz_id Optional quiz ID
 * @return array Quiz statistics
 */
function get_quiz_statistics($instructor_id, $quiz_id = null) {
    global $db;
    
    $instructor_id = intval($instructor_id);
    
    $where_clause = "WHERE c.instructor_id = $instructor_id";
    if ($quiz_id !== null) {
        $quiz_id = intval($quiz_id);
        $where_clause .= " AND q.quiz_id = $quiz_id";
    }
    
    // Query demonstrating multiple aggregate functions
    $query = "SELECT 
                q.quiz_id,
                q.title AS quiz_title,
                c.title AS course_title,
                q.passing_score,
                COUNT(qa.attempt_id) AS total_attempts,
                ROUND(AVG(qa.percentage), 2) AS avg_score,
                ROUND(MAX(qa.percentage), 2) AS highest_score,
                ROUND(MIN(qa.percentage), 2) AS lowest_score,
                ROUND(STDDEV(qa.percentage), 2) AS score_std_deviation,
                COUNT(CASE WHEN qa.is_passed = 1 THEN 1 END) AS passed_count,
                COUNT(CASE WHEN qa.is_passed = 0 THEN 1 END) AS failed_count,
                ROUND((COUNT(CASE WHEN qa.is_passed = 1 THEN 1 END) * 100.0 / 
                       NULLIF(COUNT(qa.attempt_id), 0)), 2) AS pass_rate_percentage
              FROM quizzes q
              INNER JOIN courses c ON q.course_id = c.course_id
              LEFT JOIN quiz_attempts qa ON q.quiz_id = qa.quiz_id
              $where_clause
              GROUP BY q.quiz_id
              ORDER BY c.course_id, q.order_index";
    
    $result = db_query($db, $query);
    return db_fetch_all($result);
}

/**
 * Create course announcement
 * Demonstrates: INSERT operation
 * 
 * @param int $course_id Course ID
 * @param int $instructor_id Instructor user ID
 * @param string $title Announcement title
 * @param string $content Announcement content
 * @return array Result with success status
 */
function create_announcement($course_id, $instructor_id, $title, $content) {
    global $db;
    
    $course_id = intval($course_id);
    $instructor_id = intval($instructor_id);
    
    // Verify ownership
    $check_query = "SELECT course_id FROM courses 
                    WHERE course_id = $course_id AND instructor_id = $instructor_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) === 0) {
        return ['success' => false, 'message' => 'Course not found or access denied'];
    }
    
    if (empty($title) || empty($content)) {
        return ['success' => false, 'message' => 'Title and content are required'];
    }
    
    $title_escaped = db_escape($db, $title);
    $content_escaped = db_escape($db, $content);
    
    // INSERT announcement
    $insert_query = "INSERT INTO course_announcements 
                     (course_id, instructor_id, title, content, created_at) 
                     VALUES ($course_id, $instructor_id, '$title_escaped', '$content_escaped', NOW())";
    
    if (db_execute($db, $insert_query)) {
        log_activity($db, $instructor_id, 'announcement_create', "Created announcement for course ID: $course_id");
        return ['success' => true, 'message' => 'Announcement created successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to create announcement'];
}

/**
 * Helper function to create URL-friendly slug
 * 
 * @param string $string Input string
 * @return string URL-friendly slug
 */
function create_slug($string) {
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug;
}

/**
 * Apply to become an instructor
 * Demonstrates: INSERT operation for application workflow
 * 
 * @param int $user_id User ID
 * @param array $application_data Application data
 * @return array Result with success status
 */
function submit_instructor_application($user_id, $application_data) {
    global $db;
    
    $user_id = intval($user_id);
    
    // Check if user already has a pending application
    $check_query = "SELECT application_id FROM instructor_applications 
                    WHERE user_id = $user_id AND status = 'pending'";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) > 0) {
        return ['success' => false, 'message' => 'You already have a pending application'];
    }
    
    // Validate required fields
    if (empty($application_data['qualifications'])) {
        return ['success' => false, 'message' => 'Qualifications are required'];
    }
    
    $qualifications = db_escape($db, $application_data['qualifications']);
    $experience_years = isset($application_data['experience_years']) ? 
                        intval($application_data['experience_years']) : 0;
    $teaching_areas = isset($application_data['teaching_areas']) ? 
                      db_escape($db, $application_data['teaching_areas']) : '';
    $sample_description = isset($application_data['sample_course_description']) ? 
                          db_escape($db, $application_data['sample_course_description']) : '';
    
    // INSERT application
    $insert_query = "INSERT INTO instructor_applications 
                     (user_id, qualifications, experience_years, teaching_areas, 
                      sample_course_description, status, applied_at) 
                     VALUES ($user_id, '$qualifications', $experience_years, '$teaching_areas', 
                             '$sample_description', 'pending', NOW())";
    
    if (db_execute($db, $insert_query)) {
        log_activity($db, $user_id, 'instructor_application', "Submitted instructor application");
        return ['success' => true, 'message' => 'Application submitted successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to submit application'];
}
?>
