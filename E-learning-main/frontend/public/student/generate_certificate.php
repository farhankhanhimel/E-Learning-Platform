<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('student');

$student_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enrollment_id = intval($_POST['enrollment_id']);
    
    // Verify enrollment belongs to student and course is completed
    $enrollment = fetchOne("SELECT e.*, c.title as course_title 
                           FROM enrollments e 
                           JOIN courses c ON e.course_id = c.course_id
                           WHERE e.enrollment_id = ? AND e.user_id = ? AND e.progress_percentage >= 100", 
                          [$enrollment_id, $student_id]);
    
    if (!$enrollment) {
        $_SESSION['error'] = "Invalid enrollment or course not completed yet.";
        header("Location: my_progress.php");
        exit;
    }
    
    // Check if certificate already exists
    $existing = fetchOne("SELECT * FROM certificates WHERE user_id = ? AND course_id = ?", 
                        [$student_id, $enrollment['course_id']]);
    
    if ($existing) {
        $_SESSION['error'] = "Certificate already exists for this course.";
        header("Location: view_certificate.php?id=" . $existing['certificate_id']);
        exit;
    }
    
    // Generate certificate code
    $certificate_code = 'CERT-' . strtoupper(substr(md5($enrollment_id . time()), 0, 12));
    
    // Create certificate
    $sql = "INSERT INTO certificates (enrollment_id, certificate_code, issued_date) 
            VALUES (?, ?, NOW())";
    
    if (execute($sql, [$enrollment_id, $certificate_code])) {
        $certificate_id = getConnection()->insert_id;
        $_SESSION['success'] = "Certificate generated successfully!";
        header("Location: view_certificate.php?id=$certificate_id");
        exit;
    } else {
        $_SESSION['error'] = "Failed to generate certificate. Please try again.";
        header("Location: my_progress.php");
        exit;
    }
} else {
    header("Location: my_progress.php");
    exit;
}
?>
