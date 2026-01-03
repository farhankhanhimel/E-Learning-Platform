<?php
/**
 * Student Functions
 * Handles all student-specific operations
 * Demonstrates: Student role features, CRUD operations, JOINs
 */

require_once __DIR__ . '/../config/db.php';

/**
 * STUDENT FEATURE 1: Enroll in a course
 * Demonstrates: INSERT operation, Many-to-Many relationship
 * 
 * @param int $userId Student user ID
 * @param int $courseId Course ID to enroll in
 * @return array Result with success status and message
 */
function enrollInCourse($userId, $courseId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Check if already enrolled - Demonstrates SELECT with multiple conditions
    $checkQuery = "SELECT enrollment_id FROM enrollments 
                   WHERE user_id = $userId AND course_id = $courseId";
    $result = executeQuery($conn, $checkQuery);
    
    if ($result && count($result) > 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Already enrolled in this course'];
    }
    
    // Check if course exists and is published - Demonstrates JOIN operation
    $courseQuery = "SELECT c.course_id, c.title 
                    FROM courses c 
                    WHERE c.course_id = $courseId AND c.is_published = 1";
    $courseResult = executeQuery($conn, $courseQuery);
    
    if (!$courseResult || count($courseResult) === 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Course not found or not available'];
    }
    
    // Enroll student - Demonstrates INSERT operation (Many-to-Many mapping)
    $enrollQuery = "INSERT INTO enrollments (user_id, course_id, status) 
                    VALUES ($userId, $courseId, 'active')";
    
    $success = executeNonQuery($conn, $enrollQuery);
    
    if ($success) {
        closeDBConnection($conn);
        return ['success' => true, 'message' => 'Enrollment successful!'];
    } else {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Enrollment failed'];
    }
}

/**
 * Get student's enrolled courses
 * Demonstrates: INNER JOIN, SELECT with multiple tables
 * 
 * @param int $userId Student user ID
 * @return array List of enrolled courses with details
 */
function getEnrolledCourses($userId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    // Demonstrates: INNER JOIN to combine users, enrollments, courses, and categories
    $query = "SELECT 
                e.enrollment_id,
                e.enrollment_date,
                e.progress_percentage,
                e.status,
                e.completion_date,
                c.course_id,
                c.course_code,
                c.title,
                c.description,
                c.thumbnail,
                c.difficulty_level,
                c.duration_hours,
                cat.category_name,
                u.full_name AS instructor_name
              FROM enrollments e
              INNER JOIN courses c ON e.course_id = c.course_id
              INNER JOIN users u ON c.instructor_id = u.user_id
              INNER JOIN categories cat ON c.category_id = cat.category_id
              WHERE e.user_id = $userId
              ORDER BY e.enrollment_date DESC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * STUDENT FEATURE 2: Track progress dynamically
 * Mark a lesson as completed and update overall progress
 * Demonstrates: INSERT/UPDATE, Aggregate function (COUNT), Calculated fields
 * 
 * @param int $enrollmentId Enrollment ID
 * @param int $lessonId Lesson ID
 * @param int $timeSpent Time spent in minutes
 * @return array Result with success status and message
 */
function markLessonCompleted($enrollmentId, $lessonId, $timeSpent = 0) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Check if progress record exists
    $checkQuery = "SELECT progress_id, is_completed FROM progress_tracking 
                   WHERE enrollment_id = $enrollmentId AND lesson_id = $lessonId";
    $existing = executeQuery($conn, $checkQuery);
    
    if ($existing && count($existing) > 0) {
        // Update existing progress - Demonstrates UPDATE operation
        if ($existing[0]['is_completed'] == 0) {
            $updateQuery = "UPDATE progress_tracking 
                           SET is_completed = 1, 
                               completed_at = NOW(), 
                               time_spent_minutes = $timeSpent 
                           WHERE progress_id = {$existing[0]['progress_id']}";
            executeNonQuery($conn, $updateQuery);
        }
    } else {
        // Insert new progress record - Demonstrates INSERT operation
        $insertQuery = "INSERT INTO progress_tracking 
                       (enrollment_id, lesson_id, is_completed, completed_at, time_spent_minutes) 
                       VALUES ($enrollmentId, $lessonId, 1, NOW(), $timeSpent)";
        executeNonQuery($conn, $insertQuery);
    }
    
    // Calculate overall progress percentage - Demonstrates Aggregate functions
    // Get course_id from enrollment
    $courseQuery = "SELECT course_id FROM enrollments WHERE enrollment_id = $enrollmentId";
    $courseResult = executeQuery($conn, $courseQuery);
    $courseId = $courseResult[0]['course_id'];
    
    // Count total lessons in course
    $totalLessonsQuery = "SELECT COUNT(*) as total FROM lessons WHERE course_id = $courseId";
    $totalResult = executeQuery($conn, $totalLessonsQuery);
    $totalLessons = $totalResult[0]['total'];
    
    // Count completed lessons
    $completedQuery = "SELECT COUNT(*) as completed 
                       FROM progress_tracking pt
                       INNER JOIN lessons l ON pt.lesson_id = l.lesson_id
                       WHERE pt.enrollment_id = $enrollmentId 
                       AND pt.is_completed = 1 
                       AND l.course_id = $courseId";
    $completedResult = executeQuery($conn, $completedQuery);
    $completedLessons = $completedResult[0]['completed'];
    
    // Calculate percentage
    $progressPercentage = ($totalLessons > 0) ? ($completedLessons / $totalLessons * 100) : 0;
    
    // Update enrollment progress - Demonstrates UPDATE with calculated value
    $status = ($progressPercentage >= 100) ? 'completed' : 'active';
    $completionDate = ($progressPercentage >= 100) ? ", completion_date = NOW()" : "";
    
    $updateEnrollmentQuery = "UPDATE enrollments 
                             SET progress_percentage = $progressPercentage, 
                                 status = '$status' 
                                 $completionDate
                             WHERE enrollment_id = $enrollmentId";
    executeNonQuery($conn, $updateEnrollmentQuery);
    
    closeDBConnection($conn);
    return ['success' => true, 'message' => 'Progress updated', 'progress' => $progressPercentage];
}

/**
 * Get course lessons with progress
 * Demonstrates: LEFT JOIN to show all lessons including incomplete ones
 * 
 * @param int $courseId Course ID
 * @param int $enrollmentId Enrollment ID
 * @return array List of lessons with progress status
 */
function getCourseLessonsWithProgress($courseId, $enrollmentId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    // Demonstrates: LEFT JOIN to include lessons even without progress records
    $query = "SELECT 
                l.lesson_id,
                l.lesson_title,
                l.lesson_content,
                l.video_url,
                l.lesson_order,
                l.duration_minutes,
                COALESCE(pt.is_completed, 0) as is_completed,
                pt.completed_at,
                pt.time_spent_minutes
              FROM lessons l
              LEFT JOIN progress_tracking pt ON l.lesson_id = pt.lesson_id 
                  AND pt.enrollment_id = $enrollmentId
              WHERE l.course_id = $courseId
              ORDER BY l.lesson_order";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * STUDENT FEATURE 3: Attempt quiz
 * Demonstrates: INSERT, Complex business logic, Multiple table operations
 * 
 * @param int $quizId Quiz ID
 * @param int $userId Student user ID
 * @param array $answers Array of answers (question_id => user_answer)
 * @return array Result with success, score details
 */
function attemptQuiz($quizId, $userId, $answers) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Check quiz exists and get details
    $quizQuery = "SELECT quiz_id, passing_score, max_attempts FROM quizzes WHERE quiz_id = $quizId";
    $quizResult = executeQuery($conn, $quizQuery);
    
    if (!$quizResult || count($quizResult) === 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Quiz not found'];
    }
    
    $quiz = $quizResult[0];
    
    // Check number of attempts - Demonstrates COUNT aggregate
    $attemptsQuery = "SELECT COUNT(*) as attempts FROM quiz_attempts 
                     WHERE quiz_id = $quizId AND user_id = $userId";
    $attemptsResult = executeQuery($conn, $attemptsQuery);
    $attemptNumber = $attemptsResult[0]['attempts'] + 1;
    
    if ($attemptNumber > $quiz['max_attempts']) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Maximum attempts reached'];
    }
    
    // Get all questions with correct answers
    $questionsQuery = "SELECT question_id, correct_answer, points FROM quiz_questions 
                      WHERE quiz_id = $quizId";
    $questions = executeQuery($conn, $questionsQuery);
    
    // Calculate score
    $totalScore = 0;
    $earnedScore = 0;
    $totalPoints = 0;
    
    foreach ($questions as $question) {
        $totalPoints += $question['points'];
    }
    
    // Create quiz attempt record - Demonstrates INSERT
    $insertAttemptQuery = "INSERT INTO quiz_attempts 
                          (quiz_id, user_id, attempt_number, total_points, started_at) 
                          VALUES ($quizId, $userId, $attemptNumber, $totalPoints, NOW())";
    executeNonQuery($conn, $insertAttemptQuery);
    $attemptId = getLastInsertId($conn);
    
    // Process each answer
    foreach ($questions as $question) {
        $questionId = $question['question_id'];
        $userAnswer = isset($answers[$questionId]) ? escapeString($conn, $answers[$questionId]) : '';
        
        $isCorrect = (strtolower(trim($userAnswer)) === strtolower(trim($question['correct_answer']))) ? 1 : 0;
        $pointsEarned = $isCorrect ? $question['points'] : 0;
        $earnedScore += $pointsEarned;
        
        // Insert answer record - Demonstrates INSERT into junction table
        $insertAnswerQuery = "INSERT INTO quiz_answers 
                             (attempt_id, question_id, user_answer, is_correct, points_earned) 
                             VALUES ($attemptId, $questionId, '$userAnswer', $isCorrect, $pointsEarned)";
        executeNonQuery($conn, $insertAnswerQuery);
    }
    
    // Calculate percentage
    $percentage = ($totalPoints > 0) ? ($earnedScore / $totalPoints * 100) : 0;
    $passed = ($percentage >= $quiz['passing_score']) ? 1 : 0;
    
    // Update attempt with final score - Demonstrates UPDATE
    $updateAttemptQuery = "UPDATE quiz_attempts 
                          SET score = $earnedScore, 
                              percentage = $percentage, 
                              passed = $passed, 
                              completed_at = NOW() 
                          WHERE attempt_id = $attemptId";
    executeNonQuery($conn, $updateAttemptQuery);
    
    closeDBConnection($conn);
    
    return [
        'success' => true,
        'attempt_id' => $attemptId,
        'score' => $earnedScore,
        'total_points' => $totalPoints,
        'percentage' => round($percentage, 2),
        'passed' => $passed
    ];
}

/**
 * Get student's quiz attempts
 * Demonstrates: INNER JOIN with multiple tables
 * 
 * @param int $userId Student user ID
 * @return array List of quiz attempts
 */
function getStudentQuizAttempts($userId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    // Demonstrates: Multiple INNER JOINs
    $query = "SELECT 
                qa.attempt_id,
                qa.attempt_number,
                qa.score,
                qa.total_points,
                qa.percentage,
                qa.passed,
                qa.completed_at,
                q.quiz_title,
                c.title as course_title
              FROM quiz_attempts qa
              INNER JOIN quizzes q ON qa.quiz_id = q.quiz_id
              INNER JOIN courses c ON q.course_id = c.course_id
              WHERE qa.user_id = $userId
              ORDER BY qa.completed_at DESC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * STUDENT FEATURE 4: Download certificate
 * Generate certificate if course is completed
 * Demonstrates: INSERT with conditional logic, One-to-One relationship
 * 
 * @param int $userId Student user ID
 * @param int $courseId Course ID
 * @return array Result with success and certificate details
 */
function generateCertificate($userId, $courseId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Check if course is completed - Demonstrates SELECT with JOIN
    $enrollmentQuery = "SELECT enrollment_id, status, completion_date 
                       FROM enrollments 
                       WHERE user_id = $userId 
                       AND course_id = $courseId 
                       AND status = 'completed'";
    $enrollmentResult = executeQuery($conn, $enrollmentQuery);
    
    if (!$enrollmentResult || count($enrollmentResult) === 0) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Course not completed yet'];
    }
    
    $enrollment = $enrollmentResult[0];
    
    // Check if certificate already exists - Demonstrates One-to-One relationship
    $certCheckQuery = "SELECT certificate_id, certificate_code FROM certificates 
                      WHERE user_id = $userId AND course_id = $courseId";
    $certResult = executeQuery($conn, $certCheckQuery);
    
    if ($certResult && count($certResult) > 0) {
        closeDBConnection($conn);
        return [
            'success' => true,
            'message' => 'Certificate already exists',
            'certificate_id' => $certResult[0]['certificate_id'],
            'certificate_code' => $certResult[0]['certificate_code']
        ];
    }
    
    // Generate unique certificate code
    $certificateCode = 'CERT-' . date('Y') . '-' . str_pad($userId, 5, '0', STR_PAD_LEFT) . str_pad($courseId, 5, '0', STR_PAD_LEFT);
    
    // Get quiz average for grade calculation - Demonstrates AVG aggregate function
    $gradeQuery = "SELECT AVG(qa.percentage) as avg_score 
                  FROM quiz_attempts qa
                  INNER JOIN quizzes q ON qa.quiz_id = q.quiz_id
                  WHERE qa.user_id = $userId 
                  AND q.course_id = $courseId 
                  AND qa.passed = 1";
    $gradeResult = executeQuery($conn, $gradeQuery);
    $avgScore = $gradeResult && count($gradeResult) > 0 ? $gradeResult[0]['avg_score'] : 0;
    
    // Determine grade
    $grade = 'Pass';
    if ($avgScore >= 90) $grade = 'A+';
    else if ($avgScore >= 85) $grade = 'A';
    else if ($avgScore >= 80) $grade = 'B+';
    else if ($avgScore >= 75) $grade = 'B';
    else if ($avgScore >= 70) $grade = 'C';
    
    // Insert certificate - Demonstrates INSERT (One-to-One relationship)
    $completionDate = $enrollment['completion_date'] ? $enrollment['completion_date'] : date('Y-m-d');
    $insertCertQuery = "INSERT INTO certificates 
                       (user_id, course_id, certificate_code, completion_date, grade) 
                       VALUES ($userId, $courseId, '$certificateCode', '$completionDate', '$grade')";
    
    $success = executeNonQuery($conn, $insertCertQuery);
    
    if ($success) {
        $certId = getLastInsertId($conn);
        closeDBConnection($conn);
        return [
            'success' => true,
            'message' => 'Certificate generated successfully',
            'certificate_id' => $certId,
            'certificate_code' => $certificateCode,
            'grade' => $grade
        ];
    } else {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Failed to generate certificate'];
    }
}

/**
 * Get student's certificates
 * Demonstrates: INNER JOIN with multiple tables
 * 
 * @param int $userId Student user ID
 * @return array List of certificates
 */
function getStudentCertificates($userId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    $query = "SELECT 
                cert.certificate_id,
                cert.certificate_code,
                cert.issued_date,
                cert.completion_date,
                cert.grade,
                c.title as course_title,
                c.course_code
              FROM certificates cert
              INNER JOIN courses c ON cert.course_id = c.course_id
              WHERE cert.user_id = $userId
              ORDER BY cert.issued_date DESC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}

/**
 * Submit course review
 * Demonstrates: INSERT, UNIQUE constraint (one review per user per course)
 * 
 * @param int $userId Student user ID
 * @param int $courseId Course ID
 * @param int $rating Rating (1-5)
 * @param string $reviewText Review text
 * @return array Result with success status and message
 */
function submitReview($userId, $courseId, $rating, $reviewText) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Rating must be between 1 and 5'];
    }
    
    // Check if already reviewed - Demonstrates UNIQUE constraint check
    $checkQuery = "SELECT review_id FROM reviews 
                  WHERE user_id = $userId AND course_id = $courseId";
    $existing = executeQuery($conn, $checkQuery);
    
    if ($existing && count($existing) > 0) {
        // Update existing review - Demonstrates UPDATE
        $reviewTextEscaped = escapeString($conn, sanitizeInput($reviewText));
        $updateQuery = "UPDATE reviews 
                       SET rating = $rating, 
                           review_text = '$reviewTextEscaped', 
                           updated_at = NOW() 
                       WHERE review_id = {$existing[0]['review_id']}";
        $success = executeNonQuery($conn, $updateQuery);
        $message = 'Review updated successfully';
    } else {
        // Insert new review - Demonstrates INSERT
        $reviewTextEscaped = escapeString($conn, sanitizeInput($reviewText));
        $insertQuery = "INSERT INTO reviews (user_id, course_id, rating, review_text) 
                       VALUES ($userId, $courseId, $rating, '$reviewTextEscaped')";
        $success = executeNonQuery($conn, $insertQuery);
        $message = 'Review submitted successfully';
    }
    
    closeDBConnection($conn);
    
    if ($success) {
        return ['success' => true, 'message' => $message];
    } else {
        return ['success' => false, 'message' => 'Failed to submit review'];
    }
}

/**
 * Get available courses for enrollment
 * Demonstrates: LEFT JOIN to exclude already enrolled courses
 * 
 * @param int $userId Student user ID
 * @return array List of available courses
 */
function getAvailableCourses($userId) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [];
    }
    
    // Demonstrates: LEFT JOIN with WHERE to exclude enrolled courses
    $query = "SELECT 
                c.course_id,
                c.course_code,
                c.title,
                c.description,
                c.price,
                c.difficulty_level,
                c.duration_hours,
                c.thumbnail,
                cat.category_name,
                u.full_name as instructor_name,
                COUNT(DISTINCT e.enrollment_id) as total_students,
                COALESCE(AVG(r.rating), 0) as average_rating,
                COUNT(DISTINCT r.review_id) as review_count
              FROM courses c
              INNER JOIN users u ON c.instructor_id = u.user_id
              INNER JOIN categories cat ON c.category_id = cat.category_id
              LEFT JOIN enrollments e ON c.course_id = e.course_id
              LEFT JOIN reviews r ON c.course_id = r.course_id
              WHERE c.is_published = 1
              AND c.course_id NOT IN (
                  SELECT course_id FROM enrollments WHERE user_id = $userId
              )
              GROUP BY c.course_id
              ORDER BY c.created_at DESC";
    
    $result = executeQuery($conn, $query);
    closeDBConnection($conn);
    
    return $result ? $result : [];
}
?>
