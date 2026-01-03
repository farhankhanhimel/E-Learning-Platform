-- ===========================
-- E-LEARNING PLATFORM DATABASE SCHEMA
-- Course: Database Systems
-- Purpose: Demonstrate comprehensive database concepts
-- ===========================

-- Drop database if exists and create fresh
DROP DATABASE IF EXISTS elearning_platform;
CREATE DATABASE elearning_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE elearning_platform;

-- ===========================
-- TABLE: users
-- Demonstrates: PRIMARY KEY, UNIQUE constraint, CHECK constraint, ENUM for role-based access
-- Relationship: Central entity for authentication and authorization
-- ===========================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('student', 'instructor', 'admin') NOT NULL DEFAULT 'student',
    profile_image VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    -- CONSTRAINT: Instructor approval status (for instructor role only)
    is_approved TINYINT(1) DEFAULT 0,
    date_joined DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    
    -- PRIMARY KEY CONSTRAINT: Uniquely identifies each user
    PRIMARY KEY (user_id),
    
    -- UNIQUE CONSTRAINTS: Ensure no duplicate usernames or emails
    UNIQUE KEY unique_username (username),
    UNIQUE KEY unique_email (email),
    
    -- CHECK CONSTRAINT: Validate email format (MySQL 8.0.16+)
    CONSTRAINT chk_email_format CHECK (email LIKE '%_@_%._%'),
    
    -- CHECK CONSTRAINT: Ensure is_active is boolean
    CONSTRAINT chk_is_active CHECK (is_active IN (0, 1)),
    
    -- INDEX: Speed up queries filtering by role
    INDEX idx_role (role),
    INDEX idx_is_approved (is_approved),
    INDEX idx_date_joined (date_joined)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: categories
-- Demonstrates: PRIMARY KEY, UNIQUE constraint, Self-referencing relationship (hierarchical)
-- Relationship: One-to-Many with courses
-- ===========================
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL,
    category_slug VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    -- SELF-REFERENCING FOREIGN KEY: Allows nested categories (parent-child hierarchy)
    parent_category_id INT DEFAULT NULL,
    icon VARCHAR(50) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (category_id),
    
    -- UNIQUE CONSTRAINT: Category slug must be unique for URLs
    UNIQUE KEY unique_category_slug (category_slug),
    
    -- FOREIGN KEY CONSTRAINT: Self-referencing for hierarchical categories
    FOREIGN KEY (parent_category_id) 
        REFERENCES categories(category_id) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE,
    
    -- INDEX: Speed up parent category lookups
    INDEX idx_parent_category (parent_category_id),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: courses
-- Demonstrates: PRIMARY KEY, FOREIGN KEY (1-to-Many), CHECK constraint, DECIMAL for pricing
-- Relationship: Many-to-One with users (instructor), Many-to-One with categories
-- ===========================
CREATE TABLE courses (
    course_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to instructor (One instructor can create Many courses)
    instructor_id INT NOT NULL,
    -- FOREIGN KEY: Links to category (One category can have Many courses)
    category_id INT NOT NULL,
    
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    short_description VARCHAR(500) DEFAULT NULL,
    thumbnail VARCHAR(255) DEFAULT NULL,
    
    -- Demonstrates DECIMAL for monetary values
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    
    difficulty_level ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
    duration_hours DECIMAL(5,2) DEFAULT 0.00,
    language VARCHAR(50) DEFAULT 'English',
    
    -- Requirements and outcomes (stored as text for simplicity)
    requirements TEXT DEFAULT NULL,
    learning_outcomes TEXT DEFAULT NULL,
    
    is_published TINYINT(1) DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (course_id),
    
    -- UNIQUE CONSTRAINT: Course slug for SEO-friendly URLs
    UNIQUE KEY unique_course_slug (slug),
    
    -- FOREIGN KEY CONSTRAINTS: Enforce referential integrity
    FOREIGN KEY (instructor_id) 
        REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    FOREIGN KEY (category_id) 
        REFERENCES categories(category_id) 
        ON DELETE RESTRICT 
        ON UPDATE CASCADE,
    
    -- CHECK CONSTRAINT: Price must be non-negative
    CONSTRAINT chk_price CHECK (price >= 0),
    
    -- CHECK CONSTRAINT: Duration must be positive
    CONSTRAINT chk_duration CHECK (duration_hours >= 0),
    
    -- INDEXES: Speed up common queries
    INDEX idx_instructor (instructor_id),
    INDEX idx_category (category_id),
    INDEX idx_is_published (is_published),
    INDEX idx_is_featured (is_featured),
    INDEX idx_price (price),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: lessons
-- Demonstrates: PRIMARY KEY, FOREIGN KEY (1-to-Many), Composite indexing
-- Relationship: Many-to-One with courses (One course has Many lessons)
-- ===========================
CREATE TABLE lessons (
    lesson_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to course (One course can have Many lessons)
    course_id INT NOT NULL,
    
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL,
    content LONGTEXT NOT NULL,
    video_url VARCHAR(500) DEFAULT NULL,
    duration_minutes INT DEFAULT 0,
    order_index INT DEFAULT 0,
    
    is_preview TINYINT(1) DEFAULT 0, -- Allow free preview
    is_published TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (lesson_id),
    
    -- FOREIGN KEY CONSTRAINT: Enforce referential integrity
    FOREIGN KEY (course_id) 
        REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CHECK CONSTRAINT: Duration must be non-negative
    CONSTRAINT chk_lesson_duration CHECK (duration_minutes >= 0),
    
    -- COMPOSITE INDEX: Speed up ordered lesson retrieval per course
    INDEX idx_course_order (course_id, order_index),
    INDEX idx_is_published (is_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: enrollments (JUNCTION TABLE)
-- Demonstrates: MANY-TO-MANY relationship between users and courses
-- Demonstrates: Composite PRIMARY KEY, Multiple FOREIGN KEYs
-- ===========================
CREATE TABLE enrollments (
    enrollment_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to student
    user_id INT NOT NULL,
    -- FOREIGN KEY: Links to course
    course_id INT NOT NULL,
    
    enrolled_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    completion_percentage DECIMAL(5,2) DEFAULT 0.00,
    last_accessed DATETIME DEFAULT NULL,
    is_completed TINYINT(1) DEFAULT 0,
    completed_at DATETIME DEFAULT NULL,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (enrollment_id),
    
    -- UNIQUE CONSTRAINT: One user can enroll in a course only once
    UNIQUE KEY unique_user_course (user_id, course_id),
    
    -- FOREIGN KEY CONSTRAINTS: Enforce referential integrity
    FOREIGN KEY (user_id) 
        REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    FOREIGN KEY (course_id) 
        REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CHECK CONSTRAINT: Completion percentage must be 0-100
    CONSTRAINT chk_completion_percentage CHECK (completion_percentage BETWEEN 0 AND 100),
    
    -- INDEXES: Speed up common enrollment queries
    INDEX idx_user (user_id),
    INDEX idx_course (course_id),
    INDEX idx_enrolled_at (enrolled_at),
    INDEX idx_is_completed (is_completed)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: progress_tracking
-- Demonstrates: Composite PRIMARY KEY, FOREIGN KEY relationships, UNIQUE constraint
-- Purpose: Track which lessons each student has completed
-- ===========================
CREATE TABLE progress_tracking (
    progress_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to enrollment
    enrollment_id INT NOT NULL,
    -- FOREIGN KEY: Links to lesson
    lesson_id INT NOT NULL,
    
    is_completed TINYINT(1) DEFAULT 0,
    started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME DEFAULT NULL,
    time_spent_minutes INT DEFAULT 0,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (progress_id),
    
    -- UNIQUE CONSTRAINT: One progress record per enrollment-lesson combination
    UNIQUE KEY unique_enrollment_lesson (enrollment_id, lesson_id),
    
    -- FOREIGN KEY CONSTRAINTS
    FOREIGN KEY (enrollment_id) 
        REFERENCES enrollments(enrollment_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    FOREIGN KEY (lesson_id) 
        REFERENCES lessons(lesson_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CHECK CONSTRAINT: Time spent must be non-negative
    CONSTRAINT chk_time_spent CHECK (time_spent_minutes >= 0),
    
    -- INDEXES
    INDEX idx_enrollment (enrollment_id),
    INDEX idx_lesson (lesson_id),
    INDEX idx_is_completed (is_completed)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: quizzes
-- Demonstrates: FOREIGN KEY (1-to-Many relationship)
-- Relationship: One course can have Many quizzes
-- ===========================
CREATE TABLE quizzes (
    quiz_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to course
    course_id INT NOT NULL,
    
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    passing_score DECIMAL(5,2) DEFAULT 70.00,
    duration_minutes INT DEFAULT 30,
    max_attempts INT DEFAULT 3,
    is_active TINYINT(1) DEFAULT 1,
    order_index INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (quiz_id),
    
    -- FOREIGN KEY CONSTRAINT
    FOREIGN KEY (course_id) 
        REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CHECK CONSTRAINTS
    CONSTRAINT chk_passing_score CHECK (passing_score BETWEEN 0 AND 100),
    CONSTRAINT chk_quiz_duration CHECK (duration_minutes > 0),
    CONSTRAINT chk_max_attempts CHECK (max_attempts > 0),
    
    -- INDEXES
    INDEX idx_course (course_id),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: quiz_questions
-- Demonstrates: FOREIGN KEY, ENUM for question types
-- Relationship: One quiz can have Many questions
-- ===========================
CREATE TABLE quiz_questions (
    question_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to quiz
    quiz_id INT NOT NULL,
    
    question_text TEXT NOT NULL,
    question_type ENUM('multiple_choice', 'true_false', 'short_answer') DEFAULT 'multiple_choice',
    
    -- For multiple choice questions (JSON or delimited string)
    option_a VARCHAR(500) DEFAULT NULL,
    option_b VARCHAR(500) DEFAULT NULL,
    option_c VARCHAR(500) DEFAULT NULL,
    option_d VARCHAR(500) DEFAULT NULL,
    
    correct_answer VARCHAR(500) NOT NULL,
    explanation TEXT DEFAULT NULL,
    points DECIMAL(5,2) DEFAULT 1.00,
    order_index INT DEFAULT 0,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (question_id),
    
    -- FOREIGN KEY CONSTRAINT
    FOREIGN KEY (quiz_id) 
        REFERENCES quizzes(quiz_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CHECK CONSTRAINT: Points must be positive
    CONSTRAINT chk_points CHECK (points > 0),
    
    -- INDEXES
    INDEX idx_quiz (quiz_id),
    INDEX idx_quiz_order (quiz_id, order_index)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: quiz_attempts
-- Demonstrates: Multiple FOREIGN KEY relationships, Aggregate calculations
-- Relationship: Many-to-One with users, quizzes, and enrollments
-- ===========================
CREATE TABLE quiz_attempts (
    attempt_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to student
    user_id INT NOT NULL,
    -- FOREIGN KEY: Links to quiz
    quiz_id INT NOT NULL,
    -- FOREIGN KEY: Links to enrollment
    enrollment_id INT NOT NULL,
    
    score DECIMAL(5,2) DEFAULT 0.00,
    max_score DECIMAL(5,2) NOT NULL,
    percentage DECIMAL(5,2) DEFAULT 0.00,
    is_passed TINYINT(1) DEFAULT 0,
    
    attempt_number INT DEFAULT 1,
    started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    submitted_at DATETIME DEFAULT NULL,
    time_taken_minutes INT DEFAULT 0,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (attempt_id),
    
    -- FOREIGN KEY CONSTRAINTS
    FOREIGN KEY (user_id) 
        REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    FOREIGN KEY (quiz_id) 
        REFERENCES quizzes(quiz_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    FOREIGN KEY (enrollment_id) 
        REFERENCES enrollments(enrollment_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CHECK CONSTRAINTS
    CONSTRAINT chk_score CHECK (score >= 0),
    CONSTRAINT chk_max_score CHECK (max_score > 0),
    CONSTRAINT chk_percentage CHECK (percentage BETWEEN 0 AND 100),
    CONSTRAINT chk_attempt_number CHECK (attempt_number > 0),
    
    -- INDEXES: Speed up queries for user quiz history
    INDEX idx_user_quiz (user_id, quiz_id),
    INDEX idx_enrollment (enrollment_id),
    INDEX idx_submitted_at (submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: quiz_responses
-- Demonstrates: Detailed tracking of individual question responses
-- Relationship: Many-to-One with quiz_attempts and quiz_questions
-- ===========================
CREATE TABLE quiz_responses (
    response_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to attempt
    attempt_id INT NOT NULL,
    -- FOREIGN KEY: Links to question
    question_id INT NOT NULL,
    
    user_answer TEXT DEFAULT NULL,
    is_correct TINYINT(1) DEFAULT 0,
    points_earned DECIMAL(5,2) DEFAULT 0.00,
    answered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (response_id),
    
    -- UNIQUE CONSTRAINT: One response per attempt-question combination
    UNIQUE KEY unique_attempt_question (attempt_id, question_id),
    
    -- FOREIGN KEY CONSTRAINTS
    FOREIGN KEY (attempt_id) 
        REFERENCES quiz_attempts(attempt_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    FOREIGN KEY (question_id) 
        REFERENCES quiz_questions(question_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CHECK CONSTRAINT
    CONSTRAINT chk_points_earned CHECK (points_earned >= 0),
    
    -- INDEXES
    INDEX idx_attempt (attempt_id),
    INDEX idx_question (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: certificates
-- Demonstrates: ONE-TO-ONE relationship (each enrollment gets one certificate)
-- Purpose: Track course completion certificates
-- ===========================
CREATE TABLE certificates (
    certificate_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to enrollment (ONE-TO-ONE relationship)
    enrollment_id INT NOT NULL,
    
    certificate_code VARCHAR(50) NOT NULL,
    issued_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    verification_url VARCHAR(500) DEFAULT NULL,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (certificate_id),
    
    -- UNIQUE CONSTRAINT: One certificate per enrollment (ONE-TO-ONE mapping)
    UNIQUE KEY unique_enrollment_certificate (enrollment_id),
    
    -- UNIQUE CONSTRAINT: Certificate code must be unique for verification
    UNIQUE KEY unique_certificate_code (certificate_code),
    
    -- FOREIGN KEY CONSTRAINT: Enforce ONE-TO-ONE relationship
    FOREIGN KEY (enrollment_id) 
        REFERENCES enrollments(enrollment_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- INDEX
    INDEX idx_issued_date (issued_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: reviews
-- Demonstrates: Multiple FOREIGN KEYs, CHECK constraint for ratings
-- Relationship: Many-to-One with users and courses
-- ===========================
CREATE TABLE reviews (
    review_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to student
    user_id INT NOT NULL,
    -- FOREIGN KEY: Links to course
    course_id INT NOT NULL,
    
    rating DECIMAL(2,1) NOT NULL,
    review_text TEXT DEFAULT NULL,
    is_approved TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (review_id),
    
    -- UNIQUE CONSTRAINT: One review per user per course
    UNIQUE KEY unique_user_course_review (user_id, course_id),
    
    -- FOREIGN KEY CONSTRAINTS
    FOREIGN KEY (user_id) 
        REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    FOREIGN KEY (course_id) 
        REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- CHECK CONSTRAINT: Rating must be between 1 and 5 (in 0.5 increments)
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1.0 AND 5.0),
    
    -- INDEXES
    INDEX idx_user (user_id),
    INDEX idx_course (course_id),
    INDEX idx_rating (rating),
    INDEX idx_is_approved (is_approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: course_announcements
-- Demonstrates: One-to-Many relationship
-- Purpose: Instructors can post announcements for their courses
-- ===========================
CREATE TABLE course_announcements (
    announcement_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to course
    course_id INT NOT NULL,
    -- FOREIGN KEY: Links to instructor
    instructor_id INT NOT NULL,
    
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    is_published TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (announcement_id),
    
    -- FOREIGN KEY CONSTRAINTS
    FOREIGN KEY (course_id) 
        REFERENCES courses(course_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    FOREIGN KEY (instructor_id) 
        REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- INDEXES
    INDEX idx_course (course_id),
    INDEX idx_instructor (instructor_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: instructor_applications
-- Demonstrates: Status tracking with ENUM
-- Purpose: Track instructor approval workflow
-- ===========================
CREATE TABLE instructor_applications (
    application_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to user applying
    user_id INT NOT NULL,
    
    qualifications TEXT NOT NULL,
    experience_years INT DEFAULT 0,
    teaching_areas TEXT DEFAULT NULL,
    sample_course_description TEXT DEFAULT NULL,
    
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT DEFAULT NULL,
    -- FOREIGN KEY: Admin who reviewed the application
    reviewed_by INT DEFAULT NULL,
    
    applied_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME DEFAULT NULL,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (application_id),
    
    -- FOREIGN KEY CONSTRAINTS
    FOREIGN KEY (user_id) 
        REFERENCES users(user_id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    FOREIGN KEY (reviewed_by) 
        REFERENCES users(user_id) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE,
    
    -- CHECK CONSTRAINT
    CONSTRAINT chk_experience_years CHECK (experience_years >= 0),
    
    -- INDEXES
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_applied_at (applied_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: activity_logs
-- Demonstrates: Audit trail for important actions
-- Purpose: Track user activities for admin monitoring
-- ===========================
CREATE TABLE activity_logs (
    log_id INT AUTO_INCREMENT,
    -- FOREIGN KEY: Links to user (can be NULL for system events)
    user_id INT DEFAULT NULL,
    
    action_type VARCHAR(50) NOT NULL,
    action_description TEXT NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (log_id),
    
    -- FOREIGN KEY CONSTRAINT
    FOREIGN KEY (user_id) 
        REFERENCES users(user_id) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE,
    
    -- INDEXES: Speed up log queries by user and date
    INDEX idx_user (user_id),
    INDEX idx_action_type (action_type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- TABLE: system_settings
-- Demonstrates: Key-value storage pattern
-- Purpose: Store platform-wide configuration
-- ===========================
CREATE TABLE system_settings (
    setting_id INT AUTO_INCREMENT,
    setting_key VARCHAR(100) NOT NULL,
    setting_value TEXT DEFAULT NULL,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    description TEXT DEFAULT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- PRIMARY KEY CONSTRAINT
    PRIMARY KEY (setting_id),
    
    -- UNIQUE CONSTRAINT: One value per setting key
    UNIQUE KEY unique_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================
-- END OF SCHEMA DEFINITION
-- ===========================

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('platform_name', 'E-Learning Platform', 'string', 'Name of the platform'),
('admin_email', 'admin@elearning.local', 'string', 'Administrator email'),
('require_instructor_approval', '1', 'boolean', 'Require admin approval for instructor accounts'),
('enable_certificates', '1', 'boolean', 'Enable certificate generation'),
('passing_grade', '70', 'number', 'Default passing grade percentage');
