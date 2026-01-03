<?php
/**
 * Instructor Functions
 * Handles all instructor-specific operations
 * Demonstrates: Instructor role features, Complex JOINs, Aggregate functions
 */

require_once __DIR__ . '/../config/db.php';

/**
 * INSTRUCTOR FEATURE 1: Create a new course
 * Demonstrates: INSERT operation, Foreign key relationships
 * 
 * @param int $instructorId Instructor user ID
 * @param array $courseData Course data array
 * @return array Result with success status and message
 */
function createCourse($instructorId, $courseData) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Extract and sanitize data
    $courseCode = escapeString($conn, sanitizeInput($courseData['course_code']));
    $title = escapeString($conn, sanitizeInput($courseData['title']));
    $description = escapeString($conn, sanitizeInput($courseData['description']));
    $categoryId = (int)$courseData['category_id'];
    $price = (float)$courseData['price'];
    $difficulty = escapeString($conn, $courseData['difficulty_level']);
    $durationHours = (int)$courseData['duration_hours'];
    
    // Validate required fields
    if (empty($courseCode) || empty($title) || empty($categoryId)) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Required fields missing'];
    }
    
    // Check if course code already exists - Demonstrates UNIQUE constraint validation
    $checkQuery = "SELECT course_id FROM courses WHERE course_code = '$courseCode'";
    $existing = executeQuery($conn, $checkQuery);
    
    if ($existing && count($existing) > 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Course code already exists'];
    }
    
    // Insert course - Demonstrates INSERT operation with foreign keys
    $insertQuery = "INSERT INTO courses 
                   (course_code, title, description, instructor_id, category_id, 
                    price, difficulty_level, duration_hours, is_published) 
                   VALUES 
                   ('$courseCode', '$title', '$description', $instructorId, $categoryId, 
                    $price, '$difficulty', $durationHours, 0)";
    
    $success = executeNonQuery($conn, $insertQuery);
    
    if ($success) {
        $courseId = getLastInsertId($conn);
        closeDBConnection($conn);
        return [
            'success' => true, 
            'message' => 'Course created successfully',
            'course_id' => $courseId
        ];
    } else {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Failed to create course'];
    }
}

/**
 * INSTRUCTOR FEATURE 2: Add lesson to course
 * Demonstrates: INSERT operation, One-to-Many relationship
 * 
 * @param int $courseId Course ID
 * @param array $lessonData Lesson data
 * @return array Result with success status and message
 */
function addLesson($courseId, $lessonData) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Sanitize inputs
    $lessonTitle = escapeString($conn, sanitizeInput($lessonData['lesson_title']));
    $lessonContent = escapeString($conn, sanitizeInput($lessonData['lesson_content']));
    $videoUrl = isset($lessonData['video_url']) ? escapeString($conn, $lessonData['video_url']) : '';
    $lessonOrder = (int)$lessonData['lesson_order'];
    $durationMinutes = (int)$lessonData['duration_minutes'];
    
    // Validate required fields
    if (empty($lessonTitle) || empty($lessonContent)) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Title and content are required'];
    }
    
    // Insert lesson - Demonstrates INSERT with One-to-Many relationship
    $insertQuery = "INSERT INTO lessons 
                   (course_id, lesson_title, lesson_content, video_url, lesson_order, duration_minutes) 
                   VALUES 
                   ($courseId, '$lessonTitle', '$lessonContent', '$videoUrl', $lessonOrder, $durationMinutes)";
    
    $success = executeNonQuery($conn, $insertQuery);
    
    if ($success) {
        $lessonId = getLastInsertId($conn);
        closeDBConnection($conn);
        return [
            'success' => true, 
            'message' => 'Lesson added successfully',
            'lesson_id' => $lessonId
        ];
    } else {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Failed to add lesson'];
    }
}

/**
 * Update lesson
 * Demonstrates: UPDATE operation
 * 
 * @param int $lessonId Lesson ID
 * @param array $lessonData Updated lesson data
 * @return array Result with success status and message
 */
function updateLesson($lessonId, $lessonData) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    $updates = [];
    
    if (isset($lessonData['lesson_title'])) {
        $title = escapeString($conn, sanitizeInput($lessonData['lesson_title']));
        $updates[] = "lesson_title = '$title'";
    }
    
    if (isset($lessonData['lesson_content'])) {
        $content = escapeString($conn, sanitizeInput($lessonData['lesson_content']));
        $updates[] = "lesson_content = '$content'";
    }
    
    if (isset($lessonData['video_url'])) {
        $url = escapeString($conn, $lessonData['video_url']);
        $updates[] = "video_url = '$url'";
    }
    
    if (isset($lessonData['duration_minutes'])) {
        $duration = (int)$lessonData['duration_minutes'];
        $updates[] = "duration_minutes = $duration";
    }
    
    if (empty($updates)) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'No data to update'];
    }
    
    // Update query - Demonstrates UPDATE operation
    $updateQuery = "UPDATE lessons SET " . implode(', ', $updates) . " WHERE lesson_id = $lessonId";
    
    $success = executeNonQuery($conn, $updateQuery);
    closeDBConnection($conn);
    
    return $success 
        ? ['success' => true, 'message' => 'Lesson updated successfully']
        : ['success' => false, 'message' => 'Failed to update lesson'];
}

/**
 * Delete lesson
 * Demonstrates: DELETE operation with CASCADE effect
 * 
 * @param int $lessonId Lesson ID
 * @return array Result with success status and message
 */
function deleteLesson($lessonId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Delete lesson - Demonstrates DELETE operation (CASCADE will delete related progress records)
    $deleteQuery = "DELETE FROM lessons WHERE lesson_id = $lessonId";
    
    $success = executeNonQuery($conn, $deleteQuery);
    closeDBConnection($conn);
    
    return $success 
        ? ['success' => true, 'message' => 'Lesson deleted successfully']
        : ['success' => false, 'message' => 'Failed to delete lesson'];
}

/**
 * Get instructor's courses
 * Demonstrates: JOIN operation with aggregate functions
 * 
 * @param int $instructorId Instructor user ID
 * @return array List of courses with statistics
 */
function getInstructorCourses($instructorId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    // Demonstrates: Multiple LEFT JOINs with COUNT and AVG aggregates
    $query = "SELECT 
                c.course_id,
                c.course_code,
                c.title,
                c.description,
                c.price,
                c.difficulty_level,
                c.duration_hours,
                c.is_published,
                c.created_at,
                cat.category_name,
                COUNT(DISTINCT e.enrollment_id) as total_enrollments,
                COUNT(DISTINCT l.lesson_id) as total_lessons,
                COUNT(DISTINCT q.quiz_id) as total_quizzes,
                COALESCE(AVG(r.rating), 0) as average_rating,
                COUNT(DISTINCT r.review_id) as review_count
              FROM courses c
              LEFT JOIN categories cat ON c.category_id = cat.category_id
              LEFT JOIN enrollments e ON c.course_id = e.course_id
              LEFT JOIN lessons l ON c.course_id = l.course_id
              LEFT JOIN quizzes q ON c.course_id = q.course_id
              LEFT JOIN reviews r ON c.course_id = r.course_id
              WHERE c.instructor_id = $instructorId
              GROUP BY c.course_id
              ORDER BY c.created_at DESC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * Get course lessons
 * Demonstrates: SELECT with ORDER BY
 * 
 * @param int $courseId Course ID
 * @return array List of lessons
 */
function getCourseLessons($courseId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    $query = "SELECT 
                lesson_id,
                lesson_title,
                lesson_content,
                video_url,
                lesson_order,
                duration_minutes,
                created_at
              FROM lessons
              WHERE course_id = $courseId
              ORDER BY lesson_order";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * INSTRUCTOR FEATURE 3: View student performance analytics
 * Demonstrates: Complex JOINs, Multiple aggregate functions (AVG, COUNT, MAX, MIN)
 * 
 * @param int $courseId Course ID
 * @return array Analytics data with student performance
 */
function getCourseAnalytics($courseId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    // Get overall course statistics - Demonstrates: Multiple aggregate functions
    $overallQuery = "SELECT 
                        COUNT(DISTINCT e.enrollment_id) as total_students,
                        AVG(e.progress_percentage) as avg_progress,
                        COUNT(DISTINCT CASE WHEN e.status = 'completed' THEN e.enrollment_id END) as completed_count,
                        COUNT(DISTINCT CASE WHEN e.status = 'active' THEN e.enrollment_id END) as active_count,
                        COUNT(DISTINCT CASE WHEN e.status = 'dropped' THEN e.enrollment_id END) as dropped_count
                     FROM enrollments e
                     WHERE e.course_id = $courseId";
    
    $overallStats = executeQuery($conn, $overallQuery);
    
    // Get quiz statistics - Demonstrates: AVG, MAX, MIN aggregate functions
    $quizQuery = "SELECT 
                    COUNT(DISTINCT qa.attempt_id) as total_attempts,
                    AVG(qa.percentage) as avg_quiz_score,
                    MAX(qa.percentage) as max_quiz_score,
                    MIN(qa.percentage) as min_quiz_score,
                    COUNT(DISTINCT CASE WHEN qa.passed = 1 THEN qa.attempt_id END) as passed_attempts
                  FROM quiz_attempts qa
                  INNER JOIN quizzes q ON qa.quiz_id = q.quiz_id
                  WHERE q.course_id = $courseId";
    
    $quizStats = executeQuery($conn, $quizQuery);
    
    // Get student-level performance - Demonstrates: Complex JOIN with multiple aggregates
    $studentsQuery = "SELECT 
                        u.user_id,
                        u.full_name,
                        u.email,
                        e.enrollment_date,
                        e.progress_percentage,
                        e.status,
                        COUNT(DISTINCT pt.progress_id) as completed_lessons,
                        AVG(qa.percentage) as avg_quiz_score,
                        MAX(qa.percentage) as best_quiz_score,
                        COUNT(DISTINCT qa.attempt_id) as quiz_attempts
                      FROM users u
                      INNER JOIN enrollments e ON u.user_id = e.user_id
                      LEFT JOIN progress_tracking pt ON e.enrollment_id = pt.enrollment_id AND pt.is_completed = 1
                      LEFT JOIN quiz_attempts qa ON u.user_id = qa.user_id 
                          AND qa.quiz_id IN (SELECT quiz_id FROM quizzes WHERE course_id = $courseId)
                      WHERE e.course_id = $courseId
                      GROUP BY u.user_id, e.enrollment_id
                      ORDER BY e.progress_percentage DESC, u.full_name";
    
    $students = executeQuery($conn, $studentsQuery);
    
    closeDBConnection($conn);
    
    return [
        'overall' => $overallStats && count($overallStats) > 0 ? $overallStats[0] : [],
        'quiz_stats' => $quizStats && count($quizStats) > 0 ? $quizStats[0] : [],
        'students' => $students ? $students : []
    ];
}

/**
 * Create quiz for course
 * Demonstrates: INSERT operation
 * 
 * @param int $courseId Course ID
 * @param array $quizData Quiz data
 * @return array Result with success status and quiz_id
 */
function createQuiz($courseId, $quizData) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    $quizTitle = escapeString($conn, sanitizeInput($quizData['quiz_title']));
    $description = escapeString($conn, sanitizeInput($quizData['description']));
    $passingScore = (float)$quizData['passing_score'];
    $timeLimit = (int)$quizData['time_limit_minutes'];
    $maxAttempts = (int)$quizData['max_attempts'];
    
    // Insert quiz
    $insertQuery = "INSERT INTO quizzes 
                   (course_id, quiz_title, description, passing_score, time_limit_minutes, max_attempts) 
                   VALUES 
                   ($courseId, '$quizTitle', '$description', $passingScore, $timeLimit, $maxAttempts)";
    
    $success = executeNonQuery($conn, $insertQuery);
    
    if ($success) {
        $quizId = getLastInsertId($conn);
        closeDBConnection($conn);
        return [
            'success' => true,
            'message' => 'Quiz created successfully',
            'quiz_id' => $quizId
        ];
    } else {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Failed to create quiz'];
    }
}

/**
 * Add question to quiz
 * Demonstrates: INSERT operation
 * 
 * @param int $quizId Quiz ID
 * @param array $questionData Question data
 * @return array Result with success status
 */
function addQuizQuestion($quizId, $questionData) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    $questionText = escapeString($conn, sanitizeInput($questionData['question_text']));
    $questionType = escapeString($conn, $questionData['question_type']);
    $optionA = isset($questionData['option_a']) ? escapeString($conn, $questionData['option_a']) : '';
    $optionB = isset($questionData['option_b']) ? escapeString($conn, $questionData['option_b']) : '';
    $optionC = isset($questionData['option_c']) ? escapeString($conn, $questionData['option_c']) : '';
    $optionD = isset($questionData['option_d']) ? escapeString($conn, $questionData['option_d']) : '';
    $correctAnswer = escapeString($conn, $questionData['correct_answer']);
    $points = (float)$questionData['points'];
    $questionOrder = (int)$questionData['question_order'];
    
    $insertQuery = "INSERT INTO quiz_questions 
                   (quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, 
                    correct_answer, points, question_order) 
                   VALUES 
                   ($quizId, '$questionText', '$questionType', '$optionA', '$optionB', '$optionC', '$optionD', 
                    '$correctAnswer', $points, $questionOrder)";
    
    $success = executeNonQuery($conn, $insertQuery);
    
    if ($success) {
        $questionId = getLastInsertId($conn);
        closeDBConnection($conn);
        return [
            'success' => true,
            'message' => 'Question added successfully',
            'question_id' => $questionId
        ];
    } else {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Failed to add question'];
    }
}

/**
 * Get course quizzes with statistics
 * Demonstrates: LEFT JOIN with COUNT aggregate
 * 
 * @param int $courseId Course ID
 * @return array List of quizzes
 */
function getCourseQuizzes($courseId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    $query = "SELECT 
                q.quiz_id,
                q.quiz_title,
                q.description,
                q.passing_score,
                q.time_limit_minutes,
                q.max_attempts,
                q.is_active,
                COUNT(DISTINCT qq.question_id) as question_count,
                COUNT(DISTINCT qa.attempt_id) as total_attempts
              FROM quizzes q
              LEFT JOIN quiz_questions qq ON q.quiz_id = qq.quiz_id
              LEFT JOIN quiz_attempts qa ON q.quiz_id = qa.quiz_id
              WHERE q.course_id = $courseId
              GROUP BY q.quiz_id
              ORDER BY q.created_at DESC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * Update course details
 * Demonstrates: UPDATE operation
 * 
 * @param int $courseId Course ID
 * @param array $courseData Updated course data
 * @return array Result with success status
 */
function updateCourse($courseId, $courseData) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    $updates = [];
    
    if (isset($courseData['title'])) {
        $title = escapeString($conn, sanitizeInput($courseData['title']));
        $updates[] = "title = '$title'";
    }
    
    if (isset($courseData['description'])) {
        $desc = escapeString($conn, sanitizeInput($courseData['description']));
        $updates[] = "description = '$desc'";
    }
    
    if (isset($courseData['price'])) {
        $price = (float)$courseData['price'];
        $updates[] = "price = $price";
    }
    
    if (isset($courseData['difficulty_level'])) {
        $difficulty = escapeString($conn, $courseData['difficulty_level']);
        $updates[] = "difficulty_level = '$difficulty'";
    }
    
    if (isset($courseData['is_published'])) {
        $published = (int)$courseData['is_published'];
        $updates[] = "is_published = $published";
    }
    
    if (empty($updates)) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'No data to update'];
    }
    
    $updateQuery = "UPDATE courses SET " . implode(', ', $updates) . " WHERE course_id = $courseId";
    
    $success = executeNonQuery($conn, $updateQuery);
    closeDBConnection($conn);
    
    return $success 
        ? ['success' => true, 'message' => 'Course updated successfully']
        : ['success' => false, 'message' => 'Failed to update course'];
}

/**
 * Publish/Unpublish course
 * Demonstrates: UPDATE operation with status toggle
 * 
 * @param int $courseId Course ID
 * @param bool $publish True to publish, false to unpublish
 * @return array Result with success status
 */
function toggleCoursePublication($courseId, $publish) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    $isPublished = $publish ? 1 : 0;
    $updateQuery = "UPDATE courses SET is_published = $isPublished WHERE course_id = $courseId";
    
    $success = executeNonQuery($conn, $updateQuery);
    closeDBConnection($conn);
    
    $message = $publish ? 'Course published successfully' : 'Course unpublished successfully';
    
    return $success 
        ? ['success' => true, 'message' => $message]
        : ['success' => false, 'message' => 'Failed to update course status'];
}

/**
 * Get course announcements
 * Demonstrates: INNER JOIN
 * 
 * @param int $courseId Course ID
 * @return array List of announcements
 */
function getCourseAnnouncements($courseId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    $query = "SELECT 
                a.announcement_id,
                a.title,
                a.content,
                a.created_at,
                u.full_name as created_by_name
              FROM announcements a
              INNER JOIN users u ON a.created_by = u.user_id
              WHERE a.course_id = $courseId
              ORDER BY a.created_at DESC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * Create announcement
 * Demonstrates: INSERT operation
 * 
 * @param int $courseId Course ID
 * @param int $instructorId Instructor user ID
 * @param string $title Announcement title
 * @param string $content Announcement content
 * @return array Result with success status
 */
function createAnnouncement($courseId, $instructorId, $title, $content) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    $title = escapeString($conn, sanitizeInput($title));
    $content = escapeString($conn, sanitizeInput($content));
    
    $insertQuery = "INSERT INTO announcements (course_id, title, content, created_by) 
                   VALUES ($courseId, '$title', '$content', $instructorId)";
    
    $success = executeNonQuery($conn, $insertQuery);
    
    closeDBConnection($conn);
    
    return $success 
        ? ['success' => true, 'message' => 'Announcement created successfully']
        : ['success' => false, 'message' => 'Failed to create announcement'];
}
?>
