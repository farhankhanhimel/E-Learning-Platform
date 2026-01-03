-- ===========================================================================================
-- E-LEARNING PLATFORM DATABASE SCHEMA
-- Database Systems Course Project
-- Demonstrates: CRUD, JOINs, Mapping (1-1, 1-M, M-M), Aggregates, Constraints, Normalization
-- ===========================================================================================

DROP DATABASE IF EXISTS elearning_db;
CREATE DATABASE elearning_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE elearning_db;

-- ===========================================================================================
-- TABLE: users
-- PRIMARY KEY: user_id
-- Demonstrates: Entity Integrity, CHECK Constraint, UNIQUE Constraint, ENUM for role-based access
-- ===========================================================================================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('student', 'instructor', 'admin') NOT NULL DEFAULT 'student',
    profile_image VARCHAR(255) DEFAULT 'default.jpg',
    bio TEXT,
    is_approved TINYINT(1) DEFAULT 0 COMMENT 'For instructor approval by admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- CONSTRAINT DEMONSTRATION
    CONSTRAINT chk_email_format CHECK (email LIKE '%_@__%.__%'),
    
    -- INDEX for faster queries on role and approval status
    INDEX idx_role (role),
    INDEX idx_approved (is_approved),
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: categories
-- PRIMARY KEY: category_id
-- Demonstrates: Hierarchical data structure, Self-referencing foreign key (1-M)
-- ===========================================================================================
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    parent_category_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- FOREIGN KEY DEMONSTRATION: Self-referencing (parent-child relationship)
    FOREIGN KEY (parent_category_id) REFERENCES categories(category_id) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE,
    
    INDEX idx_parent (parent_category_id)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: courses
-- PRIMARY KEY: course_id
-- FOREIGN KEYS: instructor_id, category_id
-- Demonstrates: One-to-Many relationships (1 instructor -> many courses, 1 category -> many courses)
-- ===========================================================================================
CREATE TABLE courses (
    course_id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    instructor_id INT NOT NULL,
    category_id INT NOT NULL,
    price DECIMAL(10, 2) DEFAULT 0.00,
    difficulty_level ENUM('beginner', 'intermediate', 'advanced') NOT NULL DEFAULT 'beginner',
    duration_hours INT DEFAULT 0,
    thumbnail VARCHAR(255) DEFAULT 'default_course.jpg',
    is_published TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- FOREIGN KEY DEMONSTRATION: Referential Integrity
    FOREIGN KEY (instructor_id) REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) 
        ON DELETE RESTRICT 
        ON UPDATE CASCADE,
    
    -- CONSTRAINT DEMONSTRATION
    CONSTRAINT chk_price CHECK (price >= 0),
    CONSTRAINT chk_duration CHECK (duration_hours >= 0),
    
    -- INDEX for faster filtering and sorting
    INDEX idx_instructor (instructor_id),
    INDEX idx_category (category_id),
    INDEX idx_published (is_published),
    INDEX idx_difficulty (difficulty_level)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: lessons
-- PRIMARY KEY: lesson_id
-- FOREIGN KEY: course_id
-- Demonstrates: One-to-Many relationship (1 course -> many lessons), Ordered content
-- ===========================================================================================
CREATE TABLE lessons (
    lesson_id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    lesson_title VARCHAR(200) NOT NULL,
    lesson_content TEXT NOT NULL,
    video_url VARCHAR(500),
    lesson_order INT NOT NULL DEFAULT 1,
    duration_minutes INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- FOREIGN KEY DEMONSTRATION
    FOREIGN KEY (course_id) REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CONSTRAINT DEMONSTRATION
    CONSTRAINT chk_lesson_order CHECK (lesson_order > 0),
    CONSTRAINT chk_lesson_duration CHECK (duration_minutes >= 0),
    
    -- INDEX for ordering lessons
    INDEX idx_course (course_id),
    INDEX idx_order (course_id, lesson_order)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: enrollments
-- PRIMARY KEY: enrollment_id
-- FOREIGN KEYS: user_id, course_id
-- Demonstrates: MANY-TO-MANY MAPPING (Junction Table) - Students can enroll in many courses
-- ===========================================================================================
CREATE TABLE enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completion_date TIMESTAMP NULL,
    progress_percentage DECIMAL(5, 2) DEFAULT 0.00,
    status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
    
    -- FOREIGN KEY DEMONSTRATION: Many-to-Many relationship implementation
    FOREIGN KEY (user_id) REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- UNIQUE CONSTRAINT: Prevent duplicate enrollments
    UNIQUE KEY unique_enrollment (user_id, course_id),
    
    -- CONSTRAINT DEMONSTRATION
    CONSTRAINT chk_progress CHECK (progress_percentage >= 0 AND progress_percentage <= 100),
    
    -- INDEX for faster queries
    INDEX idx_user (user_id),
    INDEX idx_course (course_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: progress_tracking
-- PRIMARY KEY: progress_id
-- FOREIGN KEYS: enrollment_id, lesson_id
-- Demonstrates: Detailed tracking, One-to-Many from enrollment
-- ===========================================================================================
CREATE TABLE progress_tracking (
    progress_id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT NOT NULL,
    lesson_id INT NOT NULL,
    is_completed TINYINT(1) DEFAULT 0,
    completed_at TIMESTAMP NULL,
    time_spent_minutes INT DEFAULT 0,
    
    -- FOREIGN KEY DEMONSTRATION
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(enrollment_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    FOREIGN KEY (lesson_id) REFERENCES lessons(lesson_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- UNIQUE CONSTRAINT: One progress record per lesson per enrollment
    UNIQUE KEY unique_progress (enrollment_id, lesson_id),
    
    -- CONSTRAINT DEMONSTRATION
    CONSTRAINT chk_time_spent CHECK (time_spent_minutes >= 0),
    
    INDEX idx_enrollment (enrollment_id),
    INDEX idx_lesson (lesson_id),
    INDEX idx_completed (is_completed)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: quizzes
-- PRIMARY KEY: quiz_id
-- FOREIGN KEY: course_id
-- Demonstrates: One-to-Many relationship (1 course -> many quizzes)
-- ===========================================================================================
CREATE TABLE quizzes (
    quiz_id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    quiz_title VARCHAR(200) NOT NULL,
    description TEXT,
    passing_score DECIMAL(5, 2) DEFAULT 70.00,
    time_limit_minutes INT DEFAULT 30,
    max_attempts INT DEFAULT 3,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- FOREIGN KEY DEMONSTRATION
    FOREIGN KEY (course_id) REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CONSTRAINT DEMONSTRATION
    CONSTRAINT chk_passing_score CHECK (passing_score >= 0 AND passing_score <= 100),
    CONSTRAINT chk_time_limit CHECK (time_limit_minutes > 0),
    CONSTRAINT chk_max_attempts CHECK (max_attempts > 0),
    
    INDEX idx_course (course_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: quiz_questions
-- PRIMARY KEY: question_id
-- FOREIGN KEY: quiz_id
-- Demonstrates: One-to-Many relationship (1 quiz -> many questions)
-- ===========================================================================================
CREATE TABLE quiz_questions (
    question_id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT NOT NULL,
    question_text TEXT NOT NULL,
    question_type ENUM('multiple_choice', 'true_false', 'short_answer') DEFAULT 'multiple_choice',
    option_a VARCHAR(500),
    option_b VARCHAR(500),
    option_c VARCHAR(500),
    option_d VARCHAR(500),
    correct_answer VARCHAR(500) NOT NULL,
    points DECIMAL(5, 2) DEFAULT 1.00,
    question_order INT DEFAULT 1,
    
    -- FOREIGN KEY DEMONSTRATION
    FOREIGN KEY (quiz_id) REFERENCES quizzes(quiz_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CONSTRAINT DEMONSTRATION
    CONSTRAINT chk_points CHECK (points > 0),
    CONSTRAINT chk_question_order CHECK (question_order > 0),
    
    INDEX idx_quiz (quiz_id),
    INDEX idx_order (quiz_id, question_order)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: quiz_attempts
-- PRIMARY KEY: attempt_id
-- FOREIGN KEYS: quiz_id, user_id
-- Demonstrates: Many-to-Many relationship with additional attributes
-- ===========================================================================================
CREATE TABLE quiz_attempts (
    attempt_id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT NOT NULL,
    user_id INT NOT NULL,
    attempt_number INT NOT NULL DEFAULT 1,
    score DECIMAL(5, 2) DEFAULT 0.00,
    total_points DECIMAL(5, 2) NOT NULL,
    percentage DECIMAL(5, 2) DEFAULT 0.00,
    passed TINYINT(1) DEFAULT 0,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    time_taken_minutes INT DEFAULT 0,
    
    -- FOREIGN KEY DEMONSTRATION
    FOREIGN KEY (quiz_id) REFERENCES quizzes(quiz_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CONSTRAINT DEMONSTRATION
    CONSTRAINT chk_score CHECK (score >= 0),
    CONSTRAINT chk_percentage CHECK (percentage >= 0 AND percentage <= 100),
    CONSTRAINT chk_attempt_number CHECK (attempt_number > 0),
    
    INDEX idx_quiz (quiz_id),
    INDEX idx_user (user_id),
    INDEX idx_passed (passed)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: quiz_answers
-- PRIMARY KEY: answer_id
-- FOREIGN KEYS: attempt_id, question_id
-- Demonstrates: Detailed answer tracking for each attempt
-- ===========================================================================================
CREATE TABLE quiz_answers (
    answer_id INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id INT NOT NULL,
    question_id INT NOT NULL,
    user_answer VARCHAR(500),
    is_correct TINYINT(1) DEFAULT 0,
    points_earned DECIMAL(5, 2) DEFAULT 0.00,
    
    -- FOREIGN KEY DEMONSTRATION
    FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(attempt_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    FOREIGN KEY (question_id) REFERENCES quiz_questions(question_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- UNIQUE CONSTRAINT: One answer per question per attempt
    UNIQUE KEY unique_answer (attempt_id, question_id),
    
    INDEX idx_attempt (attempt_id),
    INDEX idx_question (question_id)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: certificates
-- PRIMARY KEY: certificate_id
-- FOREIGN KEYS: user_id, course_id
-- Demonstrates: One-to-One relationship (1 certificate per user per course)
-- ===========================================================================================
CREATE TABLE certificates (
    certificate_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    certificate_code VARCHAR(50) NOT NULL UNIQUE,
    issued_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completion_date DATE NOT NULL,
    grade VARCHAR(10) DEFAULT 'Pass',
    certificate_url VARCHAR(500),
    
    -- FOREIGN KEY DEMONSTRATION
    FOREIGN KEY (user_id) REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- UNIQUE CONSTRAINT: One-to-One mapping (one certificate per user per course)
    UNIQUE KEY unique_certificate (user_id, course_id),
    
    INDEX idx_user (user_id),
    INDEX idx_course (course_id),
    INDEX idx_code (certificate_code)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: reviews
-- PRIMARY KEY: review_id
-- FOREIGN KEYS: user_id, course_id
-- Demonstrates: Many-to-Many with rating system
-- ===========================================================================================
CREATE TABLE reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    rating INT NOT NULL,
    review_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- FOREIGN KEY DEMONSTRATION
    FOREIGN KEY (user_id) REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- UNIQUE CONSTRAINT: One review per user per course
    UNIQUE KEY unique_review (user_id, course_id),
    
    -- CONSTRAINT DEMONSTRATION: Rating must be between 1 and 5
    CONSTRAINT chk_rating CHECK (rating >= 1 AND rating <= 5),
    
    INDEX idx_user (user_id),
    INDEX idx_course (course_id),
    INDEX idx_rating (rating)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: announcements
-- PRIMARY KEY: announcement_id
-- FOREIGN KEY: course_id
-- Demonstrates: One-to-Many relationship (1 course -> many announcements)
-- ===========================================================================================
CREATE TABLE announcements (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- FOREIGN KEY DEMONSTRATION
    FOREIGN KEY (course_id) REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    INDEX idx_course (course_id),
    INDEX idx_created_by (created_by)
) ENGINE=InnoDB;

-- ===========================================================================================
-- TABLE: activity_logs
-- PRIMARY KEY: log_id
-- FOREIGN KEY: user_id
-- Demonstrates: Audit trail for system monitoring
-- ===========================================================================================
CREATE TABLE activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- FOREIGN KEY DEMONSTRATION
    FOREIGN KEY (user_id) REFERENCES users(user_id) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE,
    
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ===========================================================================================
-- SAMPLE DATA INSERTION
-- Demonstrates: INSERT operations (CREATE in CRUD)
-- ===========================================================================================

-- Insert Admin User
INSERT INTO users (username, email, password_hash, full_name, role, is_approved, bio) VALUES
('admin', 'admin@elearning.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin', 1, 'Platform administrator'),
('john_instructor', 'john@elearning.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Smith', 'instructor', 1, 'Computer Science expert with 10 years experience'),
('jane_instructor', 'jane@elearning.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Doe', 'instructor', 1, 'Database systems specialist'),
('pending_instructor', 'pending@elearning.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pending Instructor', 'instructor', 0, 'Awaiting approval'),
('alice_student', 'alice@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alice Johnson', 'student', 1, 'Passionate learner'),
('bob_student', 'bob@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bob Williams', 'student', 1, 'Computer enthusiast'),
('carol_student', 'carol@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Carol Davis', 'student', 1, 'Data science learner');

-- Insert Categories (Hierarchical structure demonstration)
INSERT INTO categories (category_name, description, parent_category_id) VALUES
('Technology', 'All technology related courses', NULL),
('Business', 'Business and management courses', NULL),
('Design', 'Creative design courses', NULL),
('Programming', 'Programming and development', 1),
('Database', 'Database management systems', 1),
('Web Development', 'Web technologies and frameworks', 4),
('Mobile Development', 'Mobile app development', 4),
('Marketing', 'Digital marketing courses', 2),
('Finance', 'Financial management', 2);

-- Insert Courses
INSERT INTO courses (course_code, title, description, instructor_id, category_id, price, difficulty_level, duration_hours, is_published) VALUES
('CS101', 'Introduction to Programming', 'Learn the basics of programming using Python', 2, 4, 49.99, 'beginner', 40, 1),
('DB201', 'Database Systems Fundamentals', 'Comprehensive guide to database design and SQL', 3, 5, 79.99, 'intermediate', 60, 1),
('WEB301', 'Advanced Web Development', 'Master modern web development with PHP and MySQL', 2, 6, 99.99, 'advanced', 80, 1),
('MOB101', 'Mobile App Development Basics', 'Introduction to mobile app development', 2, 7, 59.99, 'beginner', 50, 1),
('MKT101', 'Digital Marketing Essentials', 'Learn digital marketing strategies', 3, 8, 39.99, 'beginner', 30, 1),
('DB301', 'Advanced Database Design', 'Advanced topics in database normalization', 3, 5, 89.99, 'advanced', 70, 0);

-- Insert Lessons
INSERT INTO lessons (course_id, lesson_title, lesson_content, video_url, lesson_order, duration_minutes) VALUES
-- Course 1 lessons
(1, 'Introduction to Python', 'Learn Python basics, syntax, and setup', 'https://example.com/vid1', 1, 45),
(1, 'Variables and Data Types', 'Understanding variables, strings, numbers, and booleans', 'https://example.com/vid2', 2, 60),
(1, 'Control Structures', 'If statements, loops, and control flow', 'https://example.com/vid3', 3, 75),
(1, 'Functions and Modules', 'Creating reusable code with functions', 'https://example.com/vid4', 4, 90),
-- Course 2 lessons
(2, 'Introduction to Databases', 'What are databases and why use them', 'https://example.com/vid5', 1, 50),
(2, 'ER Modeling', 'Entity-Relationship diagrams and design', 'https://example.com/vid6', 2, 70),
(2, 'SQL Basics - SELECT', 'Querying data with SELECT statements', 'https://example.com/vid7', 3, 80),
(2, 'SQL Joins', 'Understanding INNER, LEFT, RIGHT, and OUTER joins', 'https://example.com/vid8', 4, 90),
(2, 'Normalization', 'Database normalization and normal forms', 'https://example.com/vid9', 5, 85),
-- Course 3 lessons
(3, 'PHP Fundamentals', 'PHP syntax and basic constructs', 'https://example.com/vid10', 1, 60),
(3, 'MySQL with PHP', 'Connecting PHP to MySQL databases', 'https://example.com/vid11', 2, 90),
(3, 'Security Best Practices', 'SQL injection prevention and security', 'https://example.com/vid12', 3, 75);

-- Insert Enrollments (Many-to-Many demonstration)
INSERT INTO enrollments (user_id, course_id, progress_percentage, status) VALUES
-- Alice enrollments
(5, 1, 75.00, 'active'),
(5, 2, 100.00, 'completed'),
(5, 3, 30.00, 'active'),
-- Bob enrollments
(6, 1, 100.00, 'completed'),
(6, 2, 50.00, 'active'),
(6, 5, 100.00, 'completed'),
-- Carol enrollments
(7, 1, 25.00, 'active'),
(7, 3, 60.00, 'active'),
(7, 4, 0.00, 'active');

-- Insert Progress Tracking
INSERT INTO progress_tracking (enrollment_id, lesson_id, is_completed, completed_at, time_spent_minutes) VALUES
-- Alice's progress in Course 1
(1, 1, 1, '2026-01-01 10:00:00', 45),
(1, 2, 1, '2026-01-01 11:00:00', 60),
(1, 3, 1, '2026-01-02 10:00:00', 75),
-- Alice's progress in Course 2 (completed)
(2, 5, 1, '2025-12-20 10:00:00', 50),
(2, 6, 1, '2025-12-21 10:00:00', 70),
(2, 7, 1, '2025-12-22 10:00:00', 80),
(2, 8, 1, '2025-12-23 10:00:00', 90),
(2, 9, 1, '2025-12-24 10:00:00', 85),
-- Bob's progress in Course 1 (completed)
(4, 1, 1, '2025-12-15 10:00:00', 45),
(4, 2, 1, '2025-12-16 10:00:00', 60),
(4, 3, 1, '2025-12-17 10:00:00', 75),
(4, 4, 1, '2025-12-18 10:00:00', 90);

-- Insert Quizzes
INSERT INTO quizzes (course_id, quiz_title, description, passing_score, time_limit_minutes, max_attempts) VALUES
(1, 'Python Basics Quiz', 'Test your understanding of Python fundamentals', 70.00, 30, 3),
(2, 'Database Design Quiz', 'Quiz on ER modeling and normalization', 75.00, 45, 2),
(2, 'SQL Mastery Quiz', 'Advanced SQL queries and joins', 80.00, 60, 2),
(3, 'PHP Security Quiz', 'Test your knowledge of PHP security', 70.00, 30, 3);

-- Insert Quiz Questions
INSERT INTO quiz_questions (quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer, points, question_order) VALUES
-- Quiz 1 questions
(1, 'What is Python?', 'multiple_choice', 'A snake', 'A programming language', 'A database', 'An operating system', 'B', 10.00, 1),
(1, 'Python is case-sensitive', 'true_false', 'True', 'False', NULL, NULL, 'A', 10.00, 2),
(1, 'Which keyword is used to define a function?', 'multiple_choice', 'func', 'def', 'function', 'define', 'B', 10.00, 3),
-- Quiz 2 questions
(2, 'What does ER stand for?', 'multiple_choice', 'Error Recovery', 'Entity-Relationship', 'Extended Reality', 'External Reference', 'B', 15.00, 1),
(2, 'Primary key can have NULL values', 'true_false', 'True', 'False', NULL, NULL, 'B', 15.00, 2),
(2, 'Which normal form eliminates transitive dependencies?', 'multiple_choice', '1NF', '2NF', '3NF', 'BCNF', 'C', 20.00, 3);

-- Insert Quiz Attempts
INSERT INTO quiz_attempts (quiz_id, user_id, attempt_number, score, total_points, percentage, passed, completed_at, time_taken_minutes) VALUES
(1, 5, 1, 25.00, 30.00, 83.33, 1, '2026-01-02 15:00:00', 25),
(1, 6, 1, 30.00, 30.00, 100.00, 1, '2025-12-18 14:00:00', 20),
(2, 5, 1, 45.00, 50.00, 90.00, 1, '2025-12-24 16:00:00', 40),
(2, 6, 1, 30.00, 50.00, 60.00, 0, '2026-01-01 14:00:00', 45);

-- Insert Certificates
INSERT INTO certificates (user_id, course_id, certificate_code, completion_date, grade) VALUES
(5, 2, 'CERT-2026-00001', '2025-12-24', 'A'),
(6, 1, 'CERT-2025-00002', '2025-12-18', 'A+'),
(6, 5, 'CERT-2026-00003', '2025-12-30', 'B+');

-- Insert Reviews
INSERT INTO reviews (user_id, course_id, rating, review_text) VALUES
(5, 1, 5, 'Excellent course! Very well structured and easy to follow.'),
(5, 2, 5, 'Best database course I have ever taken. Highly recommended!'),
(6, 1, 4, 'Good course, but could use more practical examples.'),
(6, 5, 3, 'Average course, expected more depth in some topics.'),
(7, 1, 5, 'Great for beginners! The instructor explains everything clearly.');

-- Insert Announcements
INSERT INTO announcements (course_id, title, content, created_by) VALUES
(1, 'Welcome to the Course!', 'Welcome everyone! Looking forward to this journey.', 2),
(2, 'Assignment Due Next Week', 'Please submit your ER diagram assignment by next Monday.', 3),
(3, 'Office Hours Update', 'Office hours moved to Fridays 3-5 PM.', 2);

-- ===========================================================================================
-- ADVANCED SQL QUERIES DEMONSTRATING DATABASE CONCEPTS
-- ===========================================================================================

-- ===========================================================================================
-- AGGREGATE FUNCTIONS: COUNT
-- Count total students enrolled per course
-- ===========================================================================================
-- SELECT 
--     c.course_code,
--     c.title,
--     COUNT(e.user_id) AS total_students_enrolled
-- FROM courses c
-- LEFT JOIN enrollments e ON c.course_id = e.course_id
-- GROUP BY c.course_id, c.course_code, c.title
-- ORDER BY total_students_enrolled DESC;

-- ===========================================================================================
-- AGGREGATE FUNCTIONS: AVG
-- Calculate average quiz score per course
-- ===========================================================================================
-- SELECT 
--     c.title AS course_title,
--     q.quiz_title,
--     AVG(qa.percentage) AS average_score,
--     COUNT(qa.attempt_id) AS total_attempts
-- FROM courses c
-- INNER JOIN quizzes q ON c.course_id = q.course_id
-- INNER JOIN quiz_attempts qa ON q.quiz_id = qa.quiz_id
-- GROUP BY c.course_id, q.quiz_id
-- ORDER BY average_score DESC;

-- ===========================================================================================
-- AGGREGATE FUNCTIONS: SUM, MAX, MIN
-- Total revenue per instructor with max and min course prices
-- ===========================================================================================
-- SELECT 
--     u.full_name AS instructor_name,
--     COUNT(c.course_id) AS total_courses,
--     SUM(c.price) AS total_course_value,
--     MAX(c.price) AS most_expensive_course,
--     MIN(c.price) AS cheapest_course,
--     AVG(c.price) AS average_course_price
-- FROM users u
-- INNER JOIN courses c ON u.user_id = c.instructor_id
-- WHERE u.role = 'instructor' AND c.is_published = 1
-- GROUP BY u.user_id
-- ORDER BY total_course_value DESC;

-- ===========================================================================================
-- INNER JOIN: Students with their enrolled courses and progress
-- ===========================================================================================
-- SELECT 
--     u.full_name AS student_name,
--     u.email,
--     c.title AS course_title,
--     e.enrollment_date,
--     e.progress_percentage,
--     e.status
-- FROM users u
-- INNER JOIN enrollments e ON u.user_id = e.user_id
-- INNER JOIN courses c ON e.course_id = c.course_id
-- WHERE u.role = 'student'
-- ORDER BY u.full_name, e.enrollment_date DESC;

-- ===========================================================================================
-- LEFT JOIN: All courses with their review counts and average ratings
-- Demonstrates: LEFT JOIN to include courses even without reviews
-- ===========================================================================================
-- SELECT 
--     c.title AS course_title,
--     c.course_code,
--     COUNT(r.review_id) AS total_reviews,
--     COALESCE(AVG(r.rating), 0) AS average_rating,
--     c.price
-- FROM courses c
-- LEFT JOIN reviews r ON c.course_id = r.course_id
-- WHERE c.is_published = 1
-- GROUP BY c.course_id
-- ORDER BY average_rating DESC, total_reviews DESC;

-- ===========================================================================================
-- MULTIPLE JOINS: Student performance analysis
-- ===========================================================================================
-- SELECT 
--     u.full_name AS student_name,
--     c.title AS course_title,
--     e.progress_percentage,
--     qa.quiz_title,
--     qat.percentage AS quiz_score,
--     qat.passed
-- FROM users u
-- INNER JOIN enrollments e ON u.user_id = e.user_id
-- INNER JOIN courses c ON e.course_id = c.course_id
-- INNER JOIN quizzes qa ON c.course_id = qa.course_id
-- LEFT JOIN quiz_attempts qat ON qa.quiz_id = qat.quiz_id AND u.user_id = qat.user_id
-- WHERE u.role = 'student'
-- ORDER BY u.full_name, c.title;

-- ===========================================================================================
-- SUBQUERY: Find students who scored above average
-- ===========================================================================================
-- SELECT 
--     u.full_name AS student_name,
--     qa.percentage AS quiz_score
-- FROM users u
-- INNER JOIN quiz_attempts qa ON u.user_id = qa.user_id
-- WHERE qa.percentage > (
--     SELECT AVG(percentage) 
--     FROM quiz_attempts
-- )
-- ORDER BY qa.percentage DESC;

-- ===========================================================================================
-- HAVING CLAUSE: Courses with more than 2 enrollments
-- ===========================================================================================
-- SELECT 
--     c.title AS course_title,
--     COUNT(e.enrollment_id) AS enrollment_count
-- FROM courses c
-- INNER JOIN enrollments e ON c.course_id = e.course_id
-- GROUP BY c.course_id
-- HAVING enrollment_count > 2
-- ORDER BY enrollment_count DESC;

-- ===========================================================================================
-- COMPLEX JOIN: Instructor analytics dashboard
-- Shows: Course count, total enrollments, average ratings, total revenue potential
-- ===========================================================================================
-- SELECT 
--     u.full_name AS instructor_name,
--     COUNT(DISTINCT c.course_id) AS total_courses,
--     COUNT(DISTINCT e.enrollment_id) AS total_enrollments,
--     COALESCE(AVG(r.rating), 0) AS average_rating,
--     SUM(c.price) AS total_revenue_potential
-- FROM users u
-- LEFT JOIN courses c ON u.user_id = c.instructor_id
-- LEFT JOIN enrollments e ON c.course_id = e.course_id
-- LEFT JOIN reviews r ON c.course_id = r.course_id
-- WHERE u.role = 'instructor' AND u.is_approved = 1
-- GROUP BY u.user_id
-- ORDER BY total_enrollments DESC;

-- ===========================================================================================
-- SELF JOIN: Categories with their parent categories (Hierarchical data)
-- ===========================================================================================
-- SELECT 
--     c1.category_name AS subcategory,
--     c2.category_name AS parent_category
-- FROM categories c1
-- LEFT JOIN categories c2 ON c1.parent_category_id = c2.category_id
-- ORDER BY c2.category_name, c1.category_name;

-- ===========================================================================================
-- End of SQL Schema and Sample Queries
-- ===========================================================================================
