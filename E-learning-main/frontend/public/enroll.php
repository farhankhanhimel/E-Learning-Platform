<?php
require_once '../../backend/config/config.php';
require_once '../../backend/config/db.php';
require_once '../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('student');

$student_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = intval($_POST['course_id']);
    
    // Check if already enrolled
    $existing = fetchOne("SELECT * FROM enrollments WHERE course_id = ? AND user_id = ?", 
                        [$course_id, $student_id]);
    
    if ($existing) {
        $_SESSION['error'] = "You are already enrolled in this course!";
        header("Location: course_detail.php?id=$course_id");
        exit;
    }
    
    // Create enrollment
    $sql = "INSERT INTO enrollments (course_id, user_id, enrollment_date, progress_percentage) 
            VALUES (?, ?, NOW(), 0)";
    
    if (execute($sql, [$course_id, $student_id])) {
        // Log activity
        $description = "Student enrolled in course ID: $course_id";
        execute("INSERT INTO activity_logs (user_id, activity_type, description, ip_address) 
                      VALUES (?, 'enrollment', ?, ?)", 
                     [$student_id, $description, $_SERVER['REMOTE_ADDR']]);
        
        $_SESSION['success'] = "Successfully enrolled in the course!";
        header("Location: student/my_courses.php");
        exit;
    } else {
        $_SESSION['error'] = "Failed to enroll in the course. Please try again.";
        header("Location: course_detail.php?id=$course_id");
        exit;
    }
} else {
    header("Location: courses.php");
    exit;
}
?>
