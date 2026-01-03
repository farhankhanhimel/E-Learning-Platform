-- ===========================
-- ANALYTICS QUERIES FOR E-LEARNING PLATFORM
-- Purpose: Demonstrate JOIN operations and AGGREGATE functions
-- For use in Admin Dashboard and Instructor Analytics
-- ===========================

USE elearning_platform;

-- ===========================
-- QUERY 1: Platform Overview Statistics
-- Demonstrates: COUNT aggregate function, GROUP BY
-- Purpose: Show total counts for admin dashboard
-- ===========================

-- Total users by role
SELECT 
    role,
    COUNT(*) AS total_users
FROM users
WHERE is_active = 1
GROUP BY role
ORDER BY total_users DESC;

-- ===========================
-- QUERY 2: Course Enrollment Statistics
-- Demonstrates: INNER JOIN, COUNT aggregate, GROUP BY
-- Purpose: Show which courses have the most enrollments
-- ===========================

SELECT 
    c.course_id,
    c.title AS course_title,
    u.full_name AS instructor_name,
    COUNT(e.enrollment_id) AS total_enrollments,
    AVG(e.completion_percentage) AS avg_completion,
    COUNT(CASE WHEN e.is_completed = 1 THEN 1 END) AS completed_enrollments
FROM courses c
INNER JOIN users u ON c.instructor_id = u.user_id
LEFT JOIN enrollments e ON c.course_id = e.course_id
WHERE c.is_published = 1
GROUP BY c.course_id, c.title, u.full_name
ORDER BY total_enrollments DESC;

-- ===========================
-- QUERY 3: Revenue Analysis by Course
-- Demonstrates: INNER JOIN, SUM aggregate, Calculated fields
-- Purpose: Calculate total revenue per course
-- ===========================

SELECT 
    c.course_id,
    c.title AS course_title,
    c.price,
    COUNT(e.enrollment_id) AS total_enrollments,
    SUM(c.price) AS total_revenue,
    ROUND(AVG(c.price), 2) AS avg_price
FROM courses c
INNER JOIN enrollments e ON c.course_id = e.course_id
GROUP BY c.course_id, c.title, c.price
ORDER BY total_revenue DESC;

-- ===========================
-- QUERY 4: Student Performance Analysis
-- Demonstrates: Multiple JOINs, AVG aggregate, HAVING clause
-- Purpose: Find students with average quiz scores
-- ===========================

SELECT 
    u.user_id,
    u.username,
    u.full_name,
    COUNT(DISTINCT qa.quiz_id) AS quizzes_taken,
    COUNT(qa.attempt_id) AS total_attempts,
    ROUND(AVG(qa.percentage), 2) AS avg_score,
    COUNT(CASE WHEN qa.is_passed = 1 THEN 1 END) AS passed_attempts,
    COUNT(CASE WHEN qa.is_passed = 0 THEN 1 END) AS failed_attempts
FROM users u
INNER JOIN quiz_attempts qa ON u.user_id = qa.user_id
WHERE u.role = 'student'
GROUP BY u.user_id, u.username, u.full_name
HAVING avg_score > 0
ORDER BY avg_score DESC;

-- ===========================
-- QUERY 5: Course Rating Analysis
-- Demonstrates: LEFT JOIN, AVG aggregate, COUNT with conditions
-- Purpose: Show course ratings and review counts
-- ===========================

SELECT 
    c.course_id,
    c.title AS course_title,
    COUNT(r.review_id) AS total_reviews,
    ROUND(AVG(r.rating), 2) AS average_rating,
    COUNT(CASE WHEN r.rating >= 4.0 THEN 1 END) AS positive_reviews,
    COUNT(CASE WHEN r.rating < 3.0 THEN 1 END) AS negative_reviews
FROM courses c
LEFT JOIN reviews r ON c.course_id = r.course_id AND r.is_approved = 1
WHERE c.is_published = 1
GROUP BY c.course_id, c.title
ORDER BY average_rating DESC, total_reviews DESC;

-- ===========================
-- QUERY 6: Instructor Performance Dashboard
-- Demonstrates: Multiple JOINs, Multiple aggregates, Complex GROUP BY
-- Purpose: Show comprehensive instructor statistics
-- ===========================

SELECT 
    u.user_id AS instructor_id,
    u.full_name AS instructor_name,
    COUNT(DISTINCT c.course_id) AS total_courses,
    COUNT(DISTINCT e.enrollment_id) AS total_students,
    ROUND(AVG(r.rating), 2) AS avg_rating,
    COUNT(r.review_id) AS total_reviews,
    SUM(c.price * (SELECT COUNT(*) FROM enrollments WHERE course_id = c.course_id)) AS estimated_revenue
FROM users u
INNER JOIN courses c ON u.user_id = c.instructor_id
LEFT JOIN enrollments e ON c.course_id = e.course_id
LEFT JOIN reviews r ON c.course_id = r.course_id AND r.is_approved = 1
WHERE u.role = 'instructor' AND u.is_approved = 1
GROUP BY u.user_id, u.full_name
ORDER BY total_students DESC;

-- ===========================
-- QUERY 7: Course Completion Rate
-- Demonstrates: JOIN operations, Percentage calculations
-- Purpose: Analyze course completion rates for quality assessment
-- ===========================

SELECT 
    c.course_id,
    c.title AS course_title,
    u.full_name AS instructor_name,
    COUNT(e.enrollment_id) AS total_enrollments,
    COUNT(CASE WHEN e.is_completed = 1 THEN 1 END) AS completed,
    ROUND((COUNT(CASE WHEN e.is_completed = 1 THEN 1 END) * 100.0 / COUNT(e.enrollment_id)), 2) AS completion_rate_percentage
FROM courses c
INNER JOIN users u ON c.instructor_id = u.user_id
LEFT JOIN enrollments e ON c.course_id = e.course_id
WHERE c.is_published = 1
GROUP BY c.course_id, c.title, u.full_name
HAVING total_enrollments > 0
ORDER BY completion_rate_percentage DESC;

-- ===========================
-- QUERY 8: Most Popular Categories
-- Demonstrates: JOIN through multiple tables, COUNT aggregate
-- Purpose: Identify trending course categories
-- ===========================

SELECT 
    cat.category_id,
    cat.category_name,
    COUNT(DISTINCT c.course_id) AS total_courses,
    COUNT(DISTINCT e.enrollment_id) AS total_enrollments,
    ROUND(AVG(r.rating), 2) AS avg_category_rating
FROM categories cat
LEFT JOIN courses c ON cat.category_id = c.category_id AND c.is_published = 1
LEFT JOIN enrollments e ON c.course_id = e.course_id
LEFT JOIN reviews r ON c.course_id = r.course_id AND r.is_approved = 1
GROUP BY cat.category_id, cat.category_name
HAVING total_courses > 0
ORDER BY total_enrollments DESC;

-- ===========================
-- QUERY 9: Student Learning Progress
-- Demonstrates: Multiple JOINs, Progress tracking
-- Purpose: Track individual student progress across all courses
-- ===========================

SELECT 
    u.user_id,
    u.full_name AS student_name,
    c.title AS course_title,
    e.enrolled_at,
    e.completion_percentage,
    e.is_completed,
    COUNT(DISTINCT pt.lesson_id) AS lessons_completed,
    COUNT(DISTINCT l.lesson_id) AS total_lessons,
    COUNT(DISTINCT qa.attempt_id) AS quiz_attempts_taken,
    ROUND(AVG(qa.percentage), 2) AS avg_quiz_score
FROM users u
INNER JOIN enrollments e ON u.user_id = e.user_id
INNER JOIN courses c ON e.course_id = c.course_id
LEFT JOIN progress_tracking pt ON e.enrollment_id = pt.enrollment_id AND pt.is_completed = 1
LEFT JOIN lessons l ON c.course_id = l.course_id
LEFT JOIN quiz_attempts qa ON e.enrollment_id = qa.enrollment_id
WHERE u.role = 'student'
GROUP BY u.user_id, u.full_name, c.title, e.enrolled_at, e.completion_percentage, e.is_completed
ORDER BY u.user_id, e.enrolled_at DESC;

-- ===========================
-- QUERY 10: Top Performing Students (Leaderboard)
-- Demonstrates: Complex JOIN, Multiple aggregates, RANK concept
-- Purpose: Create a student leaderboard based on performance
-- ===========================

SELECT 
    u.user_id,
    u.username,
    u.full_name,
    COUNT(DISTINCT e.course_id) AS courses_enrolled,
    COUNT(CASE WHEN e.is_completed = 1 THEN 1 END) AS courses_completed,
    COUNT(DISTINCT cert.certificate_id) AS certificates_earned,
    ROUND(AVG(qa.percentage), 2) AS avg_quiz_score,
    COUNT(qa.attempt_id) AS total_quiz_attempts
FROM users u
INNER JOIN enrollments e ON u.user_id = e.user_id
LEFT JOIN certificates cert ON e.enrollment_id = cert.enrollment_id
LEFT JOIN quiz_attempts qa ON e.enrollment_id = qa.enrollment_id
WHERE u.role = 'student' AND u.is_active = 1
GROUP BY u.user_id, u.username, u.full_name
HAVING courses_completed > 0
ORDER BY courses_completed DESC, avg_quiz_score DESC, certificates_earned DESC
LIMIT 10;

-- ===========================
-- QUERY 11: Quiz Performance by Course
-- Demonstrates: Multiple JOINs, AVG/MAX/MIN aggregates
-- Purpose: Analyze quiz difficulty and student performance
-- ===========================

SELECT 
    c.course_id,
    c.title AS course_title,
    q.title AS quiz_title,
    q.passing_score AS required_passing_score,
    COUNT(qa.attempt_id) AS total_attempts,
    ROUND(AVG(qa.percentage), 2) AS avg_score,
    ROUND(MAX(qa.percentage), 2) AS highest_score,
    ROUND(MIN(qa.percentage), 2) AS lowest_score,
    COUNT(CASE WHEN qa.is_passed = 1 THEN 1 END) AS passed_count,
    ROUND((COUNT(CASE WHEN qa.is_passed = 1 THEN 1 END) * 100.0 / COUNT(qa.attempt_id)), 2) AS pass_rate_percentage
FROM courses c
INNER JOIN quizzes q ON c.course_id = q.course_id
LEFT JOIN quiz_attempts qa ON q.quiz_id = qa.quiz_id
WHERE c.is_published = 1 AND q.is_active = 1
GROUP BY c.course_id, c.title, q.title, q.passing_score
HAVING total_attempts > 0
ORDER BY c.course_id, avg_score DESC;

-- ===========================
-- QUERY 12: Active Users Report
-- Demonstrates: Date filtering, JOIN, COUNT with time-based conditions
-- Purpose: Show user engagement metrics
-- ===========================

SELECT 
    DATE(al.created_at) AS activity_date,
    COUNT(DISTINCT al.user_id) AS active_users,
    COUNT(CASE WHEN u.role = 'student' THEN 1 END) AS active_students,
    COUNT(CASE WHEN u.role = 'instructor' THEN 1 END) AS active_instructors,
    COUNT(CASE WHEN u.role = 'admin' THEN 1 END) AS active_admins,
    COUNT(al.log_id) AS total_activities
FROM activity_logs al
LEFT JOIN users u ON al.user_id = u.user_id
WHERE al.created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)
GROUP BY DATE(al.created_at)
ORDER BY activity_date DESC;

-- ===========================
-- QUERY 13: Certificates Issued Report
-- Demonstrates: JOIN operation, Date functions
-- Purpose: Track certificate issuance for compliance and reporting
-- ===========================

SELECT 
    u.user_id,
    u.full_name AS student_name,
    c.title AS course_title,
    cert.certificate_code,
    cert.issued_date,
    e.completion_percentage,
    DATEDIFF(cert.issued_date, e.enrolled_at) AS days_to_complete
FROM certificates cert
INNER JOIN enrollments e ON cert.enrollment_id = e.enrollment_id
INNER JOIN users u ON e.user_id = u.user_id
INNER JOIN courses c ON e.course_id = c.course_id
ORDER BY cert.issued_date DESC;

-- ===========================
-- QUERY 14: Revenue by Time Period
-- Demonstrates: Date functions, GROUP BY time periods
-- Purpose: Financial reporting for admin dashboard
-- ===========================

SELECT 
    YEAR(e.enrolled_at) AS year,
    MONTH(e.enrolled_at) AS month,
    MONTHNAME(e.enrolled_at) AS month_name,
    COUNT(e.enrollment_id) AS enrollments,
    SUM(c.price) AS monthly_revenue,
    AVG(c.price) AS avg_course_price
FROM enrollments e
INNER JOIN courses c ON e.course_id = c.course_id
GROUP BY YEAR(e.enrolled_at), MONTH(e.enrolled_at), MONTHNAME(e.enrolled_at)
ORDER BY year DESC, month DESC;

-- ===========================
-- QUERY 15: Instructor Approval Queue
-- Demonstrates: JOIN with filtering, Status tracking
-- Purpose: Admin dashboard for managing instructor applications
-- ===========================

SELECT 
    ia.application_id,
    u.username,
    u.full_name,
    u.email,
    ia.experience_years,
    ia.teaching_areas,
    ia.status,
    ia.applied_at,
    DATEDIFF(CURRENT_DATE, ia.applied_at) AS days_pending,
    reviewer.full_name AS reviewed_by_name,
    ia.reviewed_at
FROM instructor_applications ia
INNER JOIN users u ON ia.user_id = u.user_id
LEFT JOIN users reviewer ON ia.reviewed_by = reviewer.user_id
WHERE ia.status = 'pending'
ORDER BY ia.applied_at ASC;

-- ===========================
-- QUERY 16: Course Engagement Metrics
-- Demonstrates: Complex calculation, Multiple JOINs
-- Purpose: Detailed course analytics for instructors
-- ===========================

SELECT 
    c.course_id,
    c.title AS course_title,
    COUNT(DISTINCT e.user_id) AS unique_students,
    COUNT(DISTINCT l.lesson_id) AS total_lessons,
    COUNT(DISTINCT pt.progress_id) AS total_progress_records,
    ROUND(AVG(pt.time_spent_minutes), 2) AS avg_time_per_lesson,
    SUM(pt.time_spent_minutes) AS total_learning_minutes,
    COUNT(DISTINCT q.quiz_id) AS total_quizzes,
    COUNT(DISTINCT qa.attempt_id) AS total_quiz_attempts
FROM courses c
LEFT JOIN enrollments e ON c.course_id = e.course_id
LEFT JOIN lessons l ON c.course_id = l.course_id
LEFT JOIN progress_tracking pt ON e.enrollment_id = pt.enrollment_id
LEFT JOIN quizzes q ON c.course_id = q.course_id
LEFT JOIN quiz_attempts qa ON q.quiz_id = qa.quiz_id
WHERE c.is_published = 1
GROUP BY c.course_id, c.title
ORDER BY unique_students DESC;

-- ===========================
-- QUERY 17: Student at Risk Report
-- Demonstrates: Complex filtering, Date calculations
-- Purpose: Identify students who may need support
-- ===========================

SELECT 
    u.user_id,
    u.full_name AS student_name,
    u.email,
    c.title AS course_title,
    e.enrolled_at,
    e.last_accessed,
    DATEDIFF(CURRENT_DATE, e.last_accessed) AS days_inactive,
    e.completion_percentage,
    COUNT(qa.attempt_id) AS quiz_attempts,
    ROUND(AVG(qa.percentage), 2) AS avg_quiz_score
FROM users u
INNER JOIN enrollments e ON u.user_id = e.user_id
INNER JOIN courses c ON e.course_id = c.course_id
LEFT JOIN quiz_attempts qa ON e.enrollment_id = qa.enrollment_id
WHERE 
    u.role = 'student' 
    AND e.is_completed = 0
    AND (
        DATEDIFF(CURRENT_DATE, e.last_accessed) > 14
        OR e.completion_percentage < 25
    )
GROUP BY u.user_id, u.full_name, u.email, c.title, e.enrolled_at, e.last_accessed, e.completion_percentage
ORDER BY days_inactive DESC, completion_percentage ASC;

-- ===========================
-- QUERY 18: Most Difficult Quizzes
-- Demonstrates: Statistical analysis, Aggregate functions
-- Purpose: Help instructors identify quizzes that need revision
-- ===========================

SELECT 
    q.quiz_id,
    c.title AS course_title,
    q.title AS quiz_title,
    q.passing_score,
    COUNT(qa.attempt_id) AS total_attempts,
    ROUND(AVG(qa.percentage), 2) AS avg_score,
    ROUND(STDDEV(qa.percentage), 2) AS score_std_dev,
    COUNT(CASE WHEN qa.is_passed = 0 THEN 1 END) AS failed_attempts,
    ROUND((COUNT(CASE WHEN qa.is_passed = 0 THEN 1 END) * 100.0 / COUNT(qa.attempt_id)), 2) AS failure_rate
FROM quizzes q
INNER JOIN courses c ON q.course_id = c.course_id
LEFT JOIN quiz_attempts qa ON q.quiz_id = qa.quiz_id
WHERE q.is_active = 1
GROUP BY q.quiz_id, c.title, q.title, q.passing_score
HAVING total_attempts >= 3
ORDER BY failure_rate DESC, avg_score ASC
LIMIT 10;

-- ===========================
-- QUERY 19: Learning Path Analysis
-- Demonstrates: Subqueries, Complex JOIN logic
-- Purpose: Understand student learning journeys
-- ===========================

SELECT 
    u.user_id,
    u.full_name AS student_name,
    COUNT(DISTINCT e.course_id) AS total_courses,
    GROUP_CONCAT(DISTINCT cat.category_name ORDER BY cat.category_name SEPARATOR ', ') AS categories_studied,
    MIN(e.enrolled_at) AS first_enrollment,
    MAX(e.enrolled_at) AS latest_enrollment,
    DATEDIFF(MAX(e.enrolled_at), MIN(e.enrolled_at)) AS learning_span_days,
    SUM(c.duration_hours) AS total_course_hours
FROM users u
INNER JOIN enrollments e ON u.user_id = e.user_id
INNER JOIN courses c ON e.course_id = c.course_id
INNER JOIN categories cat ON c.category_id = cat.category_id
WHERE u.role = 'student'
GROUP BY u.user_id, u.full_name
ORDER BY total_courses DESC, total_course_hours DESC;

-- ===========================
-- QUERY 20: Platform Growth Metrics
-- Demonstrates: Time-series analysis, Multiple aggregates
-- Purpose: Track platform growth over time for strategic planning
-- ===========================

SELECT 
    DATE_FORMAT(enrolled_at, '%Y-%m') AS month,
    COUNT(DISTINCT user_id) AS new_students,
    COUNT(enrollment_id) AS new_enrollments,
    COUNT(DISTINCT course_id) AS unique_courses_enrolled,
    SUM(
        (SELECT price FROM courses WHERE course_id = enrollments.course_id)
    ) AS revenue
FROM enrollments
GROUP BY DATE_FORMAT(enrolled_at, '%Y-%m')
ORDER BY month DESC;

-- ===========================
-- END OF ANALYTICS QUERIES
-- ===========================

-- NOTES FOR INSTRUCTORS:
-- These queries demonstrate:
-- 1. INNER JOIN - Combines rows from tables with matching values
-- 2. LEFT JOIN - Returns all rows from left table, matched rows from right
-- 3. COUNT() - Counts number of rows
-- 4. AVG() - Calculates average value
-- 5. SUM() - Adds up values
-- 6. MAX()/MIN() - Finds maximum/minimum values
-- 7. GROUP BY - Groups rows sharing a property
-- 8. HAVING - Filters groups (WHERE filters rows)
-- 9. CASE WHEN - Conditional logic in SELECT
-- 10. Subqueries - Queries within queries
-- 11. Date functions - DATEDIFF, DATE_FORMAT, etc.
-- 12. String functions - CONCAT, GROUP_CONCAT
-- 13. Aggregate with conditions - COUNT(CASE WHEN...)
