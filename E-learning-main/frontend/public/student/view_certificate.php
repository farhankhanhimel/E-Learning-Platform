<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();

$certificate_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch certificate details
$certificate = fetchOne("SELECT cert.*, c.title as course_title, 
                        u.full_name as student_name, inst.full_name as instructor_name
                        FROM certificates cert
                        JOIN courses c ON cert.course_id = c.course_id
                        JOIN users u ON cert.user_id = u.user_id
                        JOIN users inst ON c.instructor_id = inst.user_id
                        WHERE cert.certificate_id = ?", [$certificate_id]);

if (!$certificate) {
    header("Location: my_progress.php");
    exit;
}

// Verify access rights
if (!hasRole('admin') && !hasRole('instructor')) {
    if (!hasRole('student') || $certificate['student_name'] !== getCurrentUserName()) {
        header("Location: " . APP_URL . "/frontend/public/unauthorized.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Completion</title>
    <style>
        body {
            margin: 0;
            padding: 40px;
            font-family: 'Georgia', serif;
            background: #f3f4f6;
        }
        .certificate-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 60px;
            border: 20px solid #667eea;
            border-image: linear-gradient(135deg, #667eea 0%, #764ba2 100%) 1;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        .logo {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .title {
            font-size: 36px;
            font-weight: bold;
            color: #667eea;
            margin: 0;
        }
        .subtitle {
            font-size: 18px;
            color: #6b7280;
            margin: 10px 0 0 0;
        }
        .content {
            text-align: center;
            margin: 60px 0;
        }
        .presented-to {
            font-size: 18px;
            color: #6b7280;
            margin-bottom: 15px;
        }
        .student-name {
            font-size: 48px;
            font-weight: bold;
            color: #1f2937;
            margin: 20px 0;
            font-style: italic;
        }
        .completion-text {
            font-size: 16px;
            color: #6b7280;
            margin: 30px 0;
            line-height: 1.8;
        }
        .course-name {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
            margin: 20px 0;
        }
        .footer {
            display: flex;
            justify-content: space-around;
            margin-top: 60px;
            padding-top: 40px;
            border-top: 2px solid #e5e7eb;
        }
        .signature {
            text-align: center;
        }
        .signature-line {
            width: 200px;
            border-top: 2px solid #1f2937;
            margin: 40px auto 10px;
        }
        .signature-name {
            font-weight: bold;
            font-size: 16px;
            color: #1f2937;
        }
        .signature-title {
            font-size: 14px;
            color: #6b7280;
        }
        .certificate-code {
            text-align: center;
            margin-top: 40px;
            font-size: 12px;
            color: #9ca3af;
        }
        .actions {
            text-align: center;
            margin-top: 30px;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            margin: 0 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            border: none;
            cursor: pointer;
        }
        .btn:hover {
            opacity: 0.9;
        }
        @media print {
            body {
                padding: 0;
                background: white;
            }
            .actions {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="certificate-container" id="certificate">
        <div class="header">
            <div class="logo">🎓</div>
            <h1 class="title">Certificate of Completion</h1>
            <p class="subtitle">This is to certify that</p>
        </div>

        <div class="content">
            <div class="student-name"><?php echo htmlspecialchars($certificate['student_name']); ?></div>
            
            <p class="completion-text">
                has successfully completed the course
            </p>
            
            <div class="course-name"><?php echo htmlspecialchars($certificate['course_title']); ?></div>
            
            <p class="completion-text">
                on <?php echo date('F d, Y', strtotime($certificate['issued_date'])); ?>
            </p>
        </div>

        <div class="footer">
            <div class="signature">
                <div class="signature-line"></div>
                <div class="signature-name"><?php echo htmlspecialchars($certificate['instructor_name']); ?></div>
                <div class="signature-title">Course Instructor</div>
            </div>
            
            <div class="signature">
                <div class="signature-line"></div>
                <div class="signature-name">Platform Administrator</div>
                <div class="signature-title">E-Learning Platform</div>
            </div>
        </div>

        <div class="certificate-code">
            Certificate Code: <?php echo htmlspecialchars($certificate['certificate_code']); ?><br>
            Verify at: <?php echo APP_URL; ?>/verify-certificate/<?php echo htmlspecialchars($certificate['certificate_code']); ?>
        </div>
    </div>

    <div class="actions">
        <button onclick="window.print()" class="btn">🖨️ Print Certificate</button>
        <a href="my_progress.php" class="btn">← Back to Progress</a>
    </div>
</body>
</html>
