<?php
/**
 * Student Functions
 * Handles student-specific operations
 * Demonstrates: CRUD operations, JOINs, Many-to-Many relationships
 */

require_once __DIR__ . '/../includes/db.php';

/**
 * STUDENT FEATURE 1: Enroll in a course
 * Demonstrates: INSERT operation (CREATE), Many-to-Many relationship
 * 
 * @param int $user_id Student user ID
 * @param int $course_id Course ID
 * @return array Result with success status and message
 */
function enroll_in_course($user_id, $course_id) {
    global $db;
    
    $user_id = intval($user_id);
    $course_id = intval($course_id);
    
    // Check if already enrolled (demonstrates SELECT with WHERE)
    $check_query = "SELECT enrollment_id FROM enrollments 
                    WHERE user_id = $user_id AND course_id = $course_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) > 0) {
        return ['success' => false, 'message' => 'Already enrolled in this course'];
    }
    
    // Check if course exists and is published
    $course_query = "SELECT title, is_published FROM courses WHERE course_id = $course_id";
    $course_result = db_query($db, $course_query);
    
    if (db_num_rows($course_result) === 0) {
        return ['success' => false, 'message' => 'Course not found'];
    }
    
    $course = db_fetch($course_result);
    
    if ($course['is_published'] == 0) {
        return ['success' => false, 'message' => 'Course is not available for enrollment'];
    }
    
    // INSERT enrollment record - CREATE operation in CRUD
    // Demonstrates MANY-TO-MANY relationship (users <-> courses through enrollments)
    $insert_query = "INSERT INTO enrollments (user_id, course_id, enrolled_at, completion_percentage, is_completed) 
                     VALUES ($user_id, $course_id, NOW(), 0.00, 0)";
    
    if (db_execute($db, $insert_query)) {
        $enrollment_id = db_insert_id($db);
        
        // Log activity
        log_activity($db, $user_id, 'enrollment', "Enrolled in course: {$course['title']}");
        
        return [
            'success' => true, 
            'message' => 'Successfully enrolled in course',
            'enrollment_id' => $enrollment_id
        ];
    }
    
    return ['success' => false, 'message' => 'Enrollment failed'];
}

/**
 * Get student's enrolled courses
 * Demonstrates: INNER JOIN operation, Multiple table relationships
 * 
 * @param int $user_id Student user ID
 * @return array Array of enrolled courses
 */
function get_student_enrollments($user_id) {
    global $db;
    
    $user_id = intval($user_id);
    
    // INNER JOIN - Combines data from enrollments, courses, users, and categories
    // Demonstrates One-to-Many relationships
    $query = "SELECT 
                e.enrollment_id,
                e.enrolled_at,
                e.completion_percentage,
                e.last_accessed,
                e.is_completed,
                e.completed_at,
                c.course_id,
                c.title AS course_title,
                c.description,
                c.thumbnail,
                c.difficulty_level,
                c.duration_hours,
                u.full_name AS instructor_name,
                cat.category_name
              FROM enrollments e
              INNER JOIN courses c ON e.course_id = c.course_id
              INNER JOIN users u ON c.instructor_id = u.user_id
              INNER JOIN categories cat ON c.category_id = cat.category_id
              WHERE e.user_id = $user_id
              ORDER BY e.enrolled_at DESC";
    
    $result = db_query($db, $query);
    return db_fetch_all($result);
}

/**
 * STUDENT FEATURE 2: Track lesson progress dynamically
 * Demonstrates: INSERT/UPDATE, Progress tracking
 * 
 * @param int $enrollment_id Enrollment ID
 * @param int $lesson_id Lesson ID
 * @param bool $is_completed Whether lesson is completed
 * @param int $time_spent Time spent in minutes
 * @return bool Success status
 */
function update_lesson_progress($enrollment_id, $lesson_id, $is_completed = false, $time_spent = 0) {
    global $db;
    
    $enrollment_id = intval($enrollment_id);
    $lesson_id = intval($lesson_id);
    $is_completed = $is_completed ? 1 : 0;
    $time_spent = intval($time_spent);
    
    // Check if progress record exists
    $check_query = "SELECT progress_id, is_completed, time_spent_minutes 
                    FROM progress_tracking 
                    WHERE enrollment_id = $enrollment_id AND lesson_id = $lesson_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) > 0) {
        // UPDATE existing progress - UPDATE operation
        $progress = db_fetch($result);
        $new_time = $progress['time_spent_minutes'] + $time_spent;
        $completed_at = $is_completed ? "NOW()" : "NULL";
        
        $update_query = "UPDATE progress_tracking 
                         SET is_completed = $is_completed, 
                             time_spent_minutes = $new_time,
                             completed_at = $completed_at
                         WHERE progress_id = {$progress['progress_id']}";
        
        $success = db_execute($db, $update_query);
    } else {
        // INSERT new progress record - CREATE operation
        $completed_at = $is_completed ? "NOW()" : "NULL";
        
        $insert_query = "INSERT INTO progress_tracking 
                         (enrollment_id, lesson_id, is_completed, started_at, completed_at, time_spent_minutes) 
                         VALUES ($enrollment_id, $lesson_id, $is_completed, NOW(), $completed_at, $time_spent)";
        
        $success = db_execute($db, $insert_query);
    }
    
    if ($success) {
        // Update enrollment completion percentage
        update_enrollment_completion($enrollment_id);
        return true;
    }
    
    return false;
}

/**
 * Calculate and update enrollment completion percentage
 * Demonstrates: Aggregate functions (COUNT), UPDATE operation
 * 
 * @param int $enrollment_id Enrollment ID
 * @return bool Success status
 */
function update_enrollment_completion($enrollment_id) {
    global $db;
    
    $enrollment_id = intval($enrollment_id);
    
    // Get course_id from enrollment
    $query = "SELECT course_id FROM enrollments WHERE enrollment_id = $enrollment_id";
    $result = db_query($db, $query);
    
    if (db_num_rows($result) === 0) {
        return false;
    }
    
    $enrollment = db_fetch($result);
    $course_id = $enrollment['course_id'];
    
    // COUNT total lessons in course - Aggregate function
    $total_query = "SELECT COUNT(*) AS total FROM lessons WHERE course_id = $course_id";
    $total_result = db_query($db, $total_query);
    $total_row = db_fetch($total_result);
    $total_lessons = $total_row['total'];
    
    if ($total_lessons === 0) {
        return false;
    }
    
    // COUNT completed lessons - Aggregate function with JOIN
    $completed_query = "SELECT COUNT(*) AS completed 
                        FROM progress_tracking pt 
                        INNER JOIN lessons l ON pt.lesson_id = l.lesson_id 
                        WHERE pt.enrollment_id = $enrollment_id 
                        AND pt.is_completed = 1 
                        AND l.course_id = $course_id";
    $completed_result = db_query($db, $completed_query);
    $completed_row = db_fetch($completed_result);
    $completed_lessons = $completed_row['completed'];
    
    // Calculate percentage
    $completion_percentage = ($completed_lessons / $total_lessons) * 100;
    $is_completed = ($completion_percentage >= 100) ? 1 : 0;
    $completed_at = $is_completed ? "NOW()" : "NULL";
    
    // UPDATE enrollment - UPDATE operation
    $update_query = "UPDATE enrollments 
                     SET completion_percentage = $completion_percentage, 
                         is_completed = $is_completed,
                         completed_at = $completed_at,
                         last_accessed = NOW()
                     WHERE enrollment_id = $enrollment_id";
    
    return db_execute($db, $update_query);
}

/**
 * Get course lessons with progress
 * Demonstrates: LEFT JOIN to include lessons without progress
 * 
 * @param int $course_id Course ID
 * @param int $enrollment_id Enrollment ID
 * @return array Array of lessons with progress
 */
function get_course_lessons_with_progress($course_id, $enrollment_id) {
    global $db;
    
    $course_id = intval($course_id);
    $enrollment_id = intval($enrollment_id);
    
    // LEFT JOIN - Shows all lessons even if no progress exists
    $query = "SELECT 
                l.lesson_id,
                l.title,
                l.slug,
                l.content,
                l.video_url,
                l.duration_minutes,
                l.order_index,
                l.is_preview,
                pt.progress_id,
                pt.is_completed,
                pt.started_at,
                pt.completed_at,
                pt.time_spent_minutes
              FROM lessons l
              LEFT JOIN progress_tracking pt ON l.lesson_id = pt.lesson_id 
                                             AND pt.enrollment_id = $enrollment_id
              WHERE l.course_id = $course_id AND l.is_published = 1
              ORDER BY l.order_index ASC";
    
    $result = db_query($db, $query);
    return db_fetch_all($result);
}

/**
 * STUDENT FEATURE 3: Attempt quiz and store score
 * Demonstrates: INSERT, Complex business logic, Transactions
 * 
 * @param int $user_id Student user ID
 * @param int $quiz_id Quiz ID
 * @param int $enrollment_id Enrollment ID
 * @param array $answers Array of answers [question_id => answer]
 * @return array Result with success, score, and details
 */
function submit_quiz_attempt($user_id, $quiz_id, $enrollment_id, $answers) {
    global $db;
    
    $user_id = intval($user_id);
    $quiz_id = intval($quiz_id);
    $enrollment_id = intval($enrollment_id);
    
    // Begin transaction for data consistency
    db_begin_transaction($db);
    
    try {
        // Get quiz details
        $quiz_query = "SELECT title, passing_score, max_attempts FROM quizzes WHERE quiz_id = $quiz_id";
        $quiz_result = db_query($db, $quiz_query);
        
        if (db_num_rows($quiz_result) === 0) {
            throw new Exception('Quiz not found');
        }
        
        $quiz = db_fetch($quiz_result);
        
        // Check attempt count
        $attempt_count_query = "SELECT COUNT(*) AS attempts FROM quiz_attempts 
                                WHERE user_id = $user_id AND quiz_id = $quiz_id";
        $attempt_result = db_query($db, $attempt_count_query);
        $attempt_data = db_fetch($attempt_result);
        
        if ($attempt_data['attempts'] >= $quiz['max_attempts']) {
            throw new Exception('Maximum attempts exceeded');
        }
        
        $attempt_number = $attempt_data['attempts'] + 1;
        
        // Get all questions with correct answers and points
        $questions_query = "SELECT question_id, correct_answer, points 
                            FROM quiz_questions 
                            WHERE quiz_id = $quiz_id 
                            ORDER BY order_index";
        $questions_result = db_query($db, $questions_query);
        $questions = db_fetch_all($questions_result);
        
        $total_score = 0;
        $max_score = 0;
        
        // Calculate scores
        foreach ($questions as $question) {
            $max_score += $question['points'];
        }
        
        // INSERT quiz attempt record - CREATE operation
        $attempt_query = "INSERT INTO quiz_attempts 
                          (user_id, quiz_id, enrollment_id, score, max_score, percentage, 
                           is_passed, attempt_number, started_at, submitted_at) 
                          VALUES ($user_id, $quiz_id, $enrollment_id, 0, $max_score, 0, 0, 
                                  $attempt_number, NOW(), NOW())";
        
        if (!db_execute($db, $attempt_query)) {
            throw new Exception('Failed to create quiz attempt');
        }
        
        $attempt_id = db_insert_id($db);
        
        // Process each answer and calculate score
        foreach ($questions as $question) {
            $question_id = $question['question_id'];
            $correct_answer = strtoupper(trim($question['correct_answer']));
            $user_answer = isset($answers[$question_id]) ? strtoupper(trim($answers[$question_id])) : '';
            
            $is_correct = ($user_answer === $correct_answer) ? 1 : 0;
            $points_earned = $is_correct ? $question['points'] : 0;
            $total_score += $points_earned;
            
            $user_answer_escaped = db_escape($db, $user_answer);
            
            // INSERT quiz response - Track individual question answers
            $response_query = "INSERT INTO quiz_responses 
                               (attempt_id, question_id, user_answer, is_correct, points_earned) 
                               VALUES ($attempt_id, $question_id, '$user_answer_escaped', 
                                       $is_correct, $points_earned)";
            
            if (!db_execute($db, $response_query)) {
                throw new Exception('Failed to save quiz response');
            }
        }
        
        // Calculate percentage and pass/fail
        $percentage = ($max_score > 0) ? ($total_score / $max_score) * 100 : 0;
        $is_passed = ($percentage >= $quiz['passing_score']) ? 1 : 0;
        
        // UPDATE quiz attempt with final score - UPDATE operation
        $update_attempt_query = "UPDATE quiz_attempts 
                                 SET score = $total_score, 
                                     percentage = $percentage, 
                                     is_passed = $is_passed 
                                 WHERE attempt_id = $attempt_id";
        
        if (!db_execute($db, $update_attempt_query)) {
            throw new Exception('Failed to update quiz score');
        }
        
        // If passed and course is complete, generate certificate
        if ($is_passed) {
            check_and_generate_certificate($enrollment_id);
        }
        
        // Commit transaction
        db_commit($db);
        
        // Log activity
        log_activity($db, $user_id, 'quiz_attempt', "Completed quiz: {$quiz['title']}, Score: $percentage%");
        
        return [
            'success' => true,
            'message' => $is_passed ? 'Quiz passed!' : 'Quiz not passed. Try again.',
            'attempt_id' => $attempt_id,
            'score' => $total_score,
            'max_score' => $max_score,
            'percentage' => $percentage,
            'is_passed' => $is_passed,
            'passing_score' => $quiz['passing_score']
        ];
        
    } catch (Exception $e) {
        // Rollback on error
        db_rollback($db);
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Get student quiz attempts with scores
 * Demonstrates: JOIN operations, Aggregate functions
 * 
 * @param int $user_id Student user ID
 * @param int $course_id Course ID (optional)
 * @return array Array of quiz attempts
 */
function get_student_quiz_attempts($user_id, $course_id = null) {
    global $db;
    
    $user_id = intval($user_id);
    
    $where_clause = "WHERE qa.user_id = $user_id";
    if ($course_id !== null) {
        $course_id = intval($course_id);
        $where_clause .= " AND c.course_id = $course_id";
    }
    
    // INNER JOIN - Combines quiz attempts with quiz, course information
    $query = "SELECT 
                qa.attempt_id,
                qa.quiz_id,
                qa.score,
                qa.max_score,
                qa.percentage,
                qa.is_passed,
                qa.attempt_number,
                qa.submitted_at,
                q.title AS quiz_title,
                q.passing_score,
                c.title AS course_title
              FROM quiz_attempts qa
              INNER JOIN quizzes q ON qa.quiz_id = q.quiz_id
              INNER JOIN courses c ON q.course_id = c.course_id
              $where_clause
              ORDER BY qa.submitted_at DESC";
    
    $result = db_query($db, $query);
    return db_fetch_all($result);
}

/**
 * STUDENT FEATURE 4: Download certificate after completion
 * Demonstrates: ONE-TO-ONE relationship, Certificate generation
 * 
 * @param int $enrollment_id Enrollment ID
 * @return array|null Certificate data or null
 */
function get_student_certificate($enrollment_id) {
    global $db;
    
    $enrollment_id = intval($enrollment_id);
    
    // Check if enrollment is completed
    $enrollment_query = "SELECT is_completed, user_id, course_id FROM enrollments 
                         WHERE enrollment_id = $enrollment_id";
    $enrollment_result = db_query($db, $enrollment_query);
    
    if (db_num_rows($enrollment_result) === 0) {
        return null;
    }
    
    $enrollment = db_fetch($enrollment_result);
    
    if ($enrollment['is_completed'] == 0) {
        return null; // Course not completed
    }
    
    // Get certificate - demonstrates ONE-TO-ONE relationship
    // One enrollment has exactly one certificate
    $cert_query = "SELECT 
                    cert.certificate_id,
                    cert.certificate_code,
                    cert.issued_date,
                    cert.verification_url,
                    u.full_name AS student_name,
                    c.title AS course_title,
                    c.duration_hours,
                    i.full_name AS instructor_name
                   FROM certificates cert
                   INNER JOIN enrollments e ON cert.enrollment_id = e.enrollment_id
                   INNER JOIN users u ON e.user_id = u.user_id
                   INNER JOIN courses c ON e.course_id = c.course_id
                   INNER JOIN users i ON c.instructor_id = i.user_id
                   WHERE cert.enrollment_id = $enrollment_id";
    
    $result = db_query($db, $cert_query);
    
    if (db_num_rows($result) > 0) {
        return db_fetch($result);
    }
    
    return null;
}

/**
 * Check course completion and generate certificate if eligible
 * Demonstrates: INSERT operation, Certificate generation logic
 * 
 * @param int $enrollment_id Enrollment ID
 * @return bool True if certificate generated
 */
function check_and_generate_certificate($enrollment_id) {
    global $db;
    
    $enrollment_id = intval($enrollment_id);
    
    // Check if enrollment is 100% complete
    $enrollment_query = "SELECT user_id, course_id, is_completed, completion_percentage 
                         FROM enrollments 
                         WHERE enrollment_id = $enrollment_id 
                         AND is_completed = 1 
                         AND completion_percentage >= 100";
    
    $enrollment_result = db_query($db, $enrollment_query);
    
    if (db_num_rows($enrollment_result) === 0) {
        return false; // Not eligible for certificate
    }
    
    $enrollment = db_fetch($enrollment_result);
    
    // Check if certificate already exists (ONE-TO-ONE relationship)
    $check_cert_query = "SELECT certificate_id FROM certificates 
                         WHERE enrollment_id = $enrollment_id";
    $check_result = db_query($db, $check_cert_query);
    
    if (db_num_rows($check_result) > 0) {
        return true; // Certificate already exists
    }
    
    // Generate unique certificate code
    $certificate_code = 'CERT-' . date('Y') . '-' . str_pad($enrollment_id, 5, '0', STR_PAD_LEFT);
    $certificate_code .= '-' . strtoupper(substr(md5(uniqid()), 0, 4));
    
    $verification_url = APP_URL . "/verify_certificate.php?code=" . urlencode($certificate_code);
    $verification_url = db_escape($db, $verification_url);
    
    // INSERT certificate - CREATE operation (ONE-TO-ONE with enrollment)
    $insert_query = "INSERT INTO certificates (enrollment_id, certificate_code, issued_date, verification_url) 
                     VALUES ($enrollment_id, '$certificate_code', NOW(), '$verification_url')";
    
    if (db_execute($db, $insert_query)) {
        // Log activity
        log_activity($db, $enrollment['user_id'], 'certificate_generated', 
                     "Certificate generated for course completion");
        return true;
    }
    
    return false;
}

/**
 * Get all certificates for a student
 * Demonstrates: JOIN operations
 * 
 * @param int $user_id Student user ID
 * @return array Array of certificates
 */
function get_student_certificates($user_id) {
    global $db;
    
    $user_id = intval($user_id);
    
    // JOIN multiple tables to get certificate details
    $query = "SELECT 
                cert.certificate_id,
                cert.certificate_code,
                cert.issued_date,
                cert.verification_url,
                c.title AS course_title,
                c.duration_hours,
                i.full_name AS instructor_name
              FROM certificates cert
              INNER JOIN enrollments e ON cert.enrollment_id = e.enrollment_id
              INNER JOIN courses c ON e.course_id = c.course_id
              INNER JOIN users i ON c.instructor_id = i.user_id
              WHERE e.user_id = $user_id
              ORDER BY cert.issued_date DESC";
    
    $result = db_query($db, $query);
    return db_fetch_all($result);
}

/**
 * Submit course review
 * Demonstrates: INSERT operation, Rating system
 * 
 * @param int $user_id Student user ID
 * @param int $course_id Course ID
 * @param float $rating Rating (1-5)
 * @param string $review_text Review text
 * @return array Result with success status
 */
function submit_course_review($user_id, $course_id, $rating, $review_text = '') {
    global $db;
    
    $user_id = intval($user_id);
    $course_id = intval($course_id);
    $rating = floatval($rating);
    
    // Validate rating
    if ($rating < 1.0 || $rating > 5.0) {
        return ['success' => false, 'message' => 'Rating must be between 1 and 5'];
    }
    
    // Check if already reviewed
    $check_query = "SELECT review_id FROM reviews 
                    WHERE user_id = $user_id AND course_id = $course_id";
    $result = db_query($db, $check_query);
    
    if (db_num_rows($result) > 0) {
        return ['success' => false, 'message' => 'You have already reviewed this course'];
    }
    
    // Check if enrolled
    $enrollment_check = "SELECT enrollment_id FROM enrollments 
                         WHERE user_id = $user_id AND course_id = $course_id";
    $enrollment_result = db_query($db, $enrollment_check);
    
    if (db_num_rows($enrollment_result) === 0) {
        return ['success' => false, 'message' => 'You must be enrolled to review this course'];
    }
    
    $review_text_escaped = db_escape($db, $review_text);
    
    // INSERT review - CREATE operation
    $insert_query = "INSERT INTO reviews (user_id, course_id, rating, review_text, is_approved) 
                     VALUES ($user_id, $course_id, $rating, '$review_text_escaped', 0)";
    
    if (db_execute($db, $insert_query)) {
        log_activity($db, $user_id, 'review_submitted', "Submitted review for course ID: $course_id");
        
        return [
            'success' => true,
            'message' => 'Review submitted successfully. It will be visible after admin approval.'
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to submit review'];
}
?>
