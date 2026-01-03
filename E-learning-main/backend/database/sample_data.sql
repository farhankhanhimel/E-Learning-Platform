-- ===========================
-- SAMPLE DATA FOR E-LEARNING PLATFORM
-- Purpose: Populate database with test data for demonstration
-- ===========================

USE elearning_platform;

-- ===========================
-- INSERT: users (Demonstrates CRUD - CREATE operation)
-- Role-based access: admin, instructor, student
-- ===========================

-- Admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, role, is_approved, bio, phone) VALUES
('admin', 'admin@elearning.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'System Administrator', 'admin', 1, 'Platform administrator with full access', '555-0001');

-- Instructors (password: instructor123)
INSERT INTO users (username, email, password_hash, full_name, role, is_approved, bio, phone) VALUES
('john_doe', 'john@elearning.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'Dr. John Doe', 'instructor', 1, 'PhD in Computer Science with 10 years teaching experience', '555-1001'),
('sarah_smith', 'sarah@elearning.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'Prof. Sarah Smith', 'instructor', 1, 'Data Science expert and published researcher', '555-1002'),
('mike_johnson', 'mike@elearning.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'Mike Johnson', 'instructor', 1, 'Web development professional with industry experience', '555-1003'),
('emily_brown', 'emily@elearning.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'Emily Brown', 'instructor', 0, 'Pending instructor application - Mobile development specialist', '555-1004');

-- Students (password: student123)
INSERT INTO users (username, email, password_hash, full_name, role, is_approved, bio, phone) VALUES
('alice_wonder', 'alice@student.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'Alice Wonderland', 'student', 0, 'Aspiring software engineer', '555-2001'),
('bob_builder', 'bob@student.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'Bob Builder', 'student', 0, 'Career changer learning programming', '555-2002'),
('carol_king', 'carol@student.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'Carol King', 'student', 0, 'Computer Science undergraduate', '555-2003'),
('david_lee', 'david@student.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'David Lee', 'student', 0, 'Data enthusiast and lifelong learner', '555-2004'),
('emma_davis', 'emma@student.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'Emma Davis', 'student', 0, 'Web design student', '555-2005'),
('frank_miller', 'frank@student.local', '$2y$10$rQ6eXKxU5/8JxYXJ3nXZnO5fYxqJ3h6QVzVHWJxJ7HZqWJyYzJ3Xu', 'Frank Miller', 'student', 0, 'Database systems enthusiast', '555-2006');

-- ===========================
-- INSERT: categories (Demonstrates hierarchical structure)
-- Parent categories and subcategories
-- ===========================
INSERT INTO categories (category_name, category_slug, description, parent_category_id, icon) VALUES
('Programming', 'programming', 'Learn programming languages and software development', NULL, 'fas fa-code'),
('Data Science', 'data-science', 'Data analysis, machine learning, and AI', NULL, 'fas fa-chart-line'),
('Web Development', 'web-development', 'Build modern web applications', NULL, 'fas fa-globe'),
('Business', 'business', 'Business skills and management', NULL, 'fas fa-briefcase'),
('Design', 'design', 'Graphic design and UI/UX', NULL, 'fas fa-palette');

-- Subcategories (demonstrate self-referencing foreign key)
INSERT INTO categories (category_name, category_slug, description, parent_category_id, icon) VALUES
('Python', 'python', 'Python programming language', 1, 'fab fa-python'),
('JavaScript', 'javascript', 'JavaScript and frameworks', 1, 'fab fa-js'),
('Java', 'java', 'Java programming', 1, 'fab fa-java'),
('Machine Learning', 'machine-learning', 'ML algorithms and applications', 2, 'fas fa-robot'),
('Data Visualization', 'data-visualization', 'Visualizing data effectively', 2, 'fas fa-chart-bar'),
('Frontend', 'frontend', 'Frontend web development', 3, 'fas fa-desktop'),
('Backend', 'backend', 'Backend and server development', 3, 'fas fa-server');

-- ===========================
-- INSERT: courses (Demonstrates One-to-Many relationship)
-- Multiple courses by different instructors in various categories
-- ===========================
INSERT INTO courses (instructor_id, category_id, title, slug, description, short_description, price, difficulty_level, duration_hours, language, requirements, learning_outcomes, is_published, is_featured) VALUES
-- John Doe's courses (instructor_id = 2)
(2, 6, 'Complete Python Programming Masterclass', 'python-masterclass', 'Master Python from basics to advanced topics including OOP, file handling, and popular libraries. This comprehensive course covers everything you need to become a proficient Python developer.', 'Learn Python from scratch to advanced level', 49.99, 'beginner', 40.00, 'English', 'Basic computer knowledge; No programming experience required', 'Write Python programs confidently; Understand OOP concepts; Work with files and databases; Use Python libraries', 1, 1),
(2, 9, 'Machine Learning A-Z with Python', 'machine-learning-python', 'Complete machine learning course covering supervised and unsupervised learning, neural networks, and real-world projects using Python and scikit-learn.', 'Become a Machine Learning expert', 79.99, 'intermediate', 50.00, 'English', 'Python programming basics; Basic mathematics and statistics', 'Build ML models; Understand algorithms; Deploy ML solutions; Work with real datasets', 1, 1),

-- Sarah Smith's courses (instructor_id = 3)
(3, 9, 'Data Science Fundamentals', 'data-science-fundamentals', 'Learn data science from scratch including statistics, data visualization, and basic machine learning. Perfect for beginners entering the field.', 'Start your data science journey', 59.99, 'beginner', 35.00, 'English', 'Basic computer skills; High school mathematics', 'Analyze data; Create visualizations; Understand statistics; Build basic ML models', 1, 1),
(3, 10, 'Advanced Data Visualization with Python', 'data-viz-python', 'Master data visualization using Matplotlib, Seaborn, and Plotly. Create stunning interactive visualizations for data storytelling.', 'Create beautiful data visualizations', 44.99, 'intermediate', 20.00, 'English', 'Python basics; Basic data analysis knowledge', 'Create professional charts; Build dashboards; Present data effectively', 1, 0),

-- Mike Johnson's courses (instructor_id = 4)
(4, 11, 'Modern Frontend Development', 'frontend-development', 'Learn HTML5, CSS3, and JavaScript to build responsive and interactive websites. Includes modern frameworks and best practices.', 'Build modern websites from scratch', 54.99, 'beginner', 45.00, 'English', 'Basic computer knowledge; Willingness to learn', 'Build responsive websites; Use CSS frameworks; Write JavaScript; Deploy web apps', 1, 1),
(4, 7, 'JavaScript ES6+ Complete Guide', 'javascript-es6', 'Deep dive into modern JavaScript including ES6+ features, async programming, and functional programming concepts.', 'Master modern JavaScript', 39.99, 'intermediate', 30.00, 'English', 'Basic JavaScript knowledge; HTML/CSS basics', 'Use ES6+ features; Write async code; Apply functional programming; Debug effectively', 1, 0),
(4, 12, 'Node.js Backend Development', 'nodejs-backend', 'Build scalable backend applications with Node.js, Express, and MongoDB. Learn RESTful APIs and authentication.', 'Become a backend developer', 64.99, 'intermediate', 38.00, 'English', 'JavaScript fundamentals; Basic web development', 'Build REST APIs; Work with databases; Implement authentication; Deploy Node apps', 1, 1),

-- More courses for variety
(2, 8, 'Java Programming for Beginners', 'java-beginners', 'Complete Java course from basics to OOP. Perfect for beginners and those preparing for certifications.', 'Learn Java programming', 49.99, 'beginner', 42.00, 'English', 'Basic computer knowledge', 'Write Java programs; Understand OOP; Work with collections; Handle exceptions', 1, 0),
(3, 2, 'SQL and Database Design', 'sql-database-design', 'Master SQL queries, database design, normalization, and optimization. Essential for any developer.', 'Become a database expert', 44.99, 'beginner', 28.00, 'English', 'Basic computer knowledge', 'Write complex SQL queries; Design databases; Optimize queries; Ensure data integrity', 1, 1);

-- ===========================
-- INSERT: lessons (Demonstrates One-to-Many relationship)
-- Multiple lessons per course with ordering
-- ===========================

-- Lessons for "Complete Python Programming Masterclass" (course_id = 1)
INSERT INTO lessons (course_id, title, slug, content, video_url, duration_minutes, order_index, is_preview) VALUES
(1, 'Introduction to Python', 'intro-python', 'Welcome to Python! In this lesson, we cover what Python is, why it''s popular, and how to set up your development environment.', 'https://example.com/video1', 15, 1, 1),
(1, 'Variables and Data Types', 'variables-data-types', 'Learn about Python variables, integers, floats, strings, and booleans. Understand type conversion and best practices.', 'https://example.com/video2', 25, 2, 1),
(1, 'Control Flow - If Statements', 'control-flow-if', 'Master conditional statements in Python. Learn if, elif, else, and nested conditionals with practical examples.', 'https://example.com/video3', 30, 3, 0),
(1, 'Loops - For and While', 'loops-for-while', 'Understand iteration in Python using for and while loops. Learn about break, continue, and loop control.', 'https://example.com/video4', 35, 4, 0),
(1, 'Functions in Python', 'functions-python', 'Create reusable code with functions. Learn parameters, return values, and scope.', 'https://example.com/video5', 40, 5, 0),
(1, 'Lists and Tuples', 'lists-tuples', 'Work with Python lists and tuples. Understand indexing, slicing, and list comprehensions.', 'https://example.com/video6', 45, 6, 0),
(1, 'Dictionaries and Sets', 'dictionaries-sets', 'Master Python dictionaries and sets for efficient data storage and retrieval.', 'https://example.com/video7', 35, 7, 0),
(1, 'Object-Oriented Programming', 'oop-python', 'Learn OOP concepts: classes, objects, inheritance, and polymorphism in Python.', 'https://example.com/video8', 60, 8, 0);

-- Lessons for "Machine Learning A-Z with Python" (course_id = 2)
INSERT INTO lessons (course_id, title, slug, content, video_url, duration_minutes, order_index, is_preview) VALUES
(2, 'Introduction to Machine Learning', 'intro-ml', 'Overview of machine learning, types of learning, and applications in real world.', 'https://example.com/ml1', 20, 1, 1),
(2, 'Data Preprocessing', 'data-preprocessing', 'Learn to clean, normalize, and prepare data for machine learning models.', 'https://example.com/ml2', 40, 2, 0),
(2, 'Linear Regression', 'linear-regression', 'Understand and implement linear regression for predictive modeling.', 'https://example.com/ml3', 50, 3, 0),
(2, 'Classification Algorithms', 'classification', 'Explore logistic regression, decision trees, and SVM for classification tasks.', 'https://example.com/ml4', 55, 4, 0),
(2, 'Neural Networks Basics', 'neural-networks', 'Introduction to artificial neural networks and deep learning fundamentals.', 'https://example.com/ml5', 60, 5, 0);

-- Lessons for "Modern Frontend Development" (course_id = 5)
INSERT INTO lessons (course_id, title, slug, content, video_url, duration_minutes, order_index, is_preview) VALUES
(5, 'HTML5 Fundamentals', 'html5-fundamentals', 'Learn HTML5 structure, semantic elements, and modern best practices.', 'https://example.com/fe1', 30, 1, 1),
(5, 'CSS3 Styling', 'css3-styling', 'Master CSS for styling websites including flexbox and grid layouts.', 'https://example.com/fe2', 40, 2, 0),
(5, 'Responsive Design', 'responsive-design', 'Build websites that work on all devices using media queries and responsive techniques.', 'https://example.com/fe3', 35, 3, 0),
(5, 'JavaScript Basics for Web', 'javascript-basics-web', 'Learn JavaScript for interactive web pages: DOM manipulation and event handling.', 'https://example.com/fe4', 45, 4, 0);

-- Lessons for "Data Science Fundamentals" (course_id = 3)
INSERT INTO lessons (course_id, title, slug, content, video_url, duration_minutes, order_index, is_preview) VALUES
(3, 'Introduction to Data Science', 'intro-data-science', 'What is data science and why it matters in today''s world.', 'https://example.com/ds1', 20, 1, 1),
(3, 'Statistics Basics', 'statistics-basics', 'Essential statistics concepts for data science: mean, median, standard deviation.', 'https://example.com/ds2', 35, 2, 0),
(3, 'Data Cleaning', 'data-cleaning', 'Learn to clean messy data and handle missing values.', 'https://example.com/ds3', 30, 3, 0);

-- ===========================
-- INSERT: enrollments (Demonstrates MANY-TO-MANY relationship)
-- Students enrolled in multiple courses
-- ===========================
INSERT INTO enrollments (user_id, course_id, enrolled_at, completion_percentage, last_accessed, is_completed) VALUES
-- Alice (user_id = 6) enrolled in 3 courses
(6, 1, '2025-12-01 10:00:00', 75.00, '2026-01-01 14:30:00', 0),
(6, 5, '2025-12-05 11:00:00', 50.00, '2025-12-28 16:00:00', 0),
(6, 3, '2025-12-10 09:00:00', 100.00, '2025-12-25 10:00:00', 1),

-- Bob (user_id = 7) enrolled in 2 courses
(7, 1, '2025-12-03 14:00:00', 25.00, '2025-12-20 15:00:00', 0),
(7, 6, '2025-12-15 10:00:00', 60.00, '2025-12-30 11:00:00', 0),

-- Carol (user_id = 8) enrolled in 4 courses
(8, 1, '2025-11-20 08:00:00', 100.00, '2025-12-18 12:00:00', 1),
(8, 2, '2025-12-01 09:00:00', 40.00, '2025-12-28 14:00:00', 0),
(8, 5, '2025-12-08 13:00:00', 75.00, '2025-12-29 09:00:00', 0),
(8, 9, '2025-12-12 10:00:00', 80.00, '2025-12-31 11:00:00', 0),

-- David (user_id = 9) enrolled in 3 courses
(9, 2, '2025-11-25 11:00:00', 80.00, '2025-12-30 10:00:00', 0),
(9, 3, '2025-12-01 12:00:00', 100.00, '2025-12-22 13:00:00', 1),
(9, 4, '2025-12-10 14:00:00', 90.00, '2025-12-31 15:00:00', 0),

-- Emma (user_id = 10) enrolled in 2 courses
(10, 5, '2025-12-02 09:00:00', 100.00, '2025-12-20 16:00:00', 1),
(10, 6, '2025-12-18 11:00:00', 30.00, '2025-12-27 10:00:00', 0),

-- Frank (user_id = 11) enrolled in 1 course
(11, 9, '2025-12-05 10:00:00', 100.00, '2025-12-24 14:00:00', 1);

-- ===========================
-- INSERT: progress_tracking
-- Track lesson completion for enrolled students
-- ===========================

-- Alice's progress in Python Masterclass (enrollment_id = 1, course_id = 1)
INSERT INTO progress_tracking (enrollment_id, lesson_id, is_completed, started_at, completed_at, time_spent_minutes) VALUES
(1, 1, 1, '2025-12-01 10:00:00', '2025-12-01 10:20:00', 18),
(1, 2, 1, '2025-12-01 10:30:00', '2025-12-01 11:00:00', 28),
(1, 3, 1, '2025-12-02 14:00:00', '2025-12-02 14:35:00', 33),
(1, 4, 1, '2025-12-03 09:00:00', '2025-12-03 09:40:00', 38),
(1, 5, 1, '2025-12-04 10:00:00', '2025-12-04 10:50:00', 45),
(1, 6, 1, '2025-12-05 11:00:00', '2025-12-05 11:50:00', 48),
(1, 7, 0, '2025-12-06 13:00:00', NULL, 20);

-- Carol's progress in Python Masterclass (enrollment_id = 4, course_id = 1) - COMPLETED
INSERT INTO progress_tracking (enrollment_id, lesson_id, is_completed, started_at, completed_at, time_spent_minutes) VALUES
(4, 1, 1, '2025-11-20 08:00:00', '2025-11-20 08:18:00', 17),
(4, 2, 1, '2025-11-20 08:30:00', '2025-11-20 09:00:00', 27),
(4, 3, 1, '2025-11-21 10:00:00', '2025-11-21 10:32:00', 31),
(4, 4, 1, '2025-11-22 09:00:00', '2025-11-22 09:38:00', 37),
(4, 5, 1, '2025-11-23 11:00:00', '2025-11-23 11:42:00', 41),
(4, 6, 1, '2025-11-24 10:00:00', '2025-11-24 10:48:00', 46),
(4, 7, 1, '2025-11-25 13:00:00', '2025-11-25 13:38:00', 36),
(4, 8, 1, '2025-11-26 09:00:00', '2025-11-26 10:05:00', 62);

-- Alice's progress in Data Science Fundamentals (enrollment_id = 3, course_id = 3) - COMPLETED
INSERT INTO progress_tracking (enrollment_id, lesson_id, is_completed, started_at, completed_at, time_spent_minutes) VALUES
(3, 16, 1, '2025-12-10 09:00:00', '2025-12-10 09:22:00', 21),
(3, 17, 1, '2025-12-11 10:00:00', '2025-12-11 10:38:00', 36),
(3, 18, 1, '2025-12-12 11:00:00', '2025-12-12 11:32:00', 31);

-- David's progress in Data Science Fundamentals (enrollment_id = 10, course_id = 3) - COMPLETED
INSERT INTO progress_tracking (enrollment_id, lesson_id, is_completed, started_at, completed_at, time_spent_minutes) VALUES
(10, 16, 1, '2025-12-01 12:00:00', '2025-12-01 12:20:00', 20),
(10, 17, 1, '2025-12-02 13:00:00', '2025-12-02 13:36:00', 35),
(10, 18, 1, '2025-12-03 14:00:00', '2025-12-03 14:30:00', 30);

-- Emma's progress in Modern Frontend (enrollment_id = 13, course_id = 5) - COMPLETED
INSERT INTO progress_tracking (enrollment_id, lesson_id, is_completed, started_at, completed_at, time_spent_minutes) VALUES
(13, 11, 1, '2025-12-02 09:00:00', '2025-12-02 09:32:00', 31),
(13, 12, 1, '2025-12-03 10:00:00', '2025-12-03 10:42:00', 41),
(13, 13, 1, '2025-12-04 11:00:00', '2025-12-04 11:37:00', 36),
(13, 14, 1, '2025-12-05 13:00:00', '2025-12-05 13:48:00', 47);

-- ===========================
-- INSERT: quizzes
-- Quizzes for various courses
-- ===========================
INSERT INTO quizzes (course_id, title, description, passing_score, duration_minutes, max_attempts, order_index) VALUES
(1, 'Python Basics Quiz', 'Test your understanding of Python fundamentals', 70.00, 30, 3, 1),
(1, 'Python OOP Quiz', 'Assess your knowledge of Object-Oriented Programming', 75.00, 25, 3, 2),
(2, 'Machine Learning Fundamentals', 'Test your ML knowledge', 70.00, 40, 2, 1),
(3, 'Data Science Basics Quiz', 'Quiz on statistics and data analysis', 70.00, 20, 3, 1),
(5, 'Frontend Development Quiz', 'Test your HTML, CSS, JavaScript knowledge', 70.00, 30, 3, 1);

-- ===========================
-- INSERT: quiz_questions
-- Questions for each quiz
-- ===========================

-- Questions for "Python Basics Quiz" (quiz_id = 1)
INSERT INTO quiz_questions (quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer, explanation, points, order_index) VALUES
(1, 'What is the output of print(type(5))?', 'multiple_choice', '<class ''int''>', '<class ''float''>', '<class ''str''>', '<class ''number''>', 'A', 'In Python, 5 is an integer, so type(5) returns <class ''int''>', 1.00, 1),
(1, 'Which keyword is used to define a function in Python?', 'multiple_choice', 'function', 'def', 'func', 'define', 'B', 'The ''def'' keyword is used to define functions in Python', 1.00, 2),
(1, 'Python is a case-sensitive language.', 'true_false', 'True', 'False', NULL, NULL, 'A', 'Python is case-sensitive: ''variable'' and ''Variable'' are different', 1.00, 3),
(1, 'What does the len() function do?', 'multiple_choice', 'Returns the length of an object', 'Returns the type of an object', 'Converts to integer', 'None of the above', 'A', 'len() returns the number of items in a container', 1.00, 4),
(1, 'Which of the following is a mutable data type?', 'multiple_choice', 'tuple', 'string', 'list', 'int', 'C', 'Lists are mutable, meaning their content can be changed after creation', 1.00, 5);

-- Questions for "Python OOP Quiz" (quiz_id = 2)
INSERT INTO quiz_questions (quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer, explanation, points, order_index) VALUES
(2, 'What is encapsulation in OOP?', 'multiple_choice', 'Hiding internal details', 'Inheriting from parent class', 'Creating multiple forms', 'None of these', 'A', 'Encapsulation is bundling data and methods while hiding internal details', 2.00, 1),
(2, 'Which method is called when an object is created?', 'multiple_choice', '__init__', '__new__', '__create__', '__start__', 'A', '__init__ is the constructor method called when creating objects', 2.00, 2),
(2, 'Inheritance allows code reuse.', 'true_false', 'True', 'False', NULL, NULL, 'A', 'Inheritance enables child classes to reuse code from parent classes', 1.00, 3);

-- Questions for "Machine Learning Fundamentals" (quiz_id = 3)
INSERT INTO quiz_questions (quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer, explanation, points, order_index) VALUES
(3, 'What type of learning uses labeled data?', 'multiple_choice', 'Supervised Learning', 'Unsupervised Learning', 'Reinforcement Learning', 'Deep Learning', 'A', 'Supervised learning uses labeled training data to learn patterns', 2.00, 1),
(3, 'Which algorithm is used for classification?', 'multiple_choice', 'Linear Regression', 'Logistic Regression', 'K-Means', 'PCA', 'B', 'Logistic Regression is a classification algorithm', 2.00, 2);

-- Questions for "Data Science Basics Quiz" (quiz_id = 4)
INSERT INTO quiz_questions (quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer, explanation, points, order_index) VALUES
(4, 'What does ''mean'' represent in statistics?', 'multiple_choice', 'Middle value', 'Average value', 'Most frequent value', 'Range', 'B', 'Mean is the average of all values in a dataset', 1.00, 1),
(4, 'Standard deviation measures spread of data.', 'true_false', 'True', 'False', NULL, NULL, 'A', 'Standard deviation quantifies how spread out data points are from the mean', 1.00, 2);

-- Questions for "Frontend Development Quiz" (quiz_id = 5)
INSERT INTO quiz_questions (quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer, explanation, points, order_index) VALUES
(5, 'What does HTML stand for?', 'multiple_choice', 'Hyper Text Markup Language', 'High Tech Modern Language', 'Home Tool Markup Language', 'None of these', 'A', 'HTML is HyperText Markup Language, the standard for web pages', 1.00, 1),
(5, 'CSS is used for styling web pages.', 'true_false', 'True', 'False', NULL, NULL, 'A', 'CSS (Cascading Style Sheets) controls the visual presentation', 1.00, 2),
(5, 'Which method adds an element to the end of an array in JavaScript?', 'multiple_choice', 'append()', 'push()', 'add()', 'insert()', 'B', 'The push() method adds elements to the end of an array', 1.00, 3);

-- ===========================
-- INSERT: quiz_attempts
-- Student quiz attempts with scores
-- ===========================

-- Alice's quiz attempts
INSERT INTO quiz_attempts (user_id, quiz_id, enrollment_id, score, max_score, percentage, is_passed, attempt_number, started_at, submitted_at, time_taken_minutes) VALUES
(6, 1, 1, 4.00, 5.00, 80.00, 1, 1, '2025-12-08 10:00:00', '2025-12-08 10:25:00', 25),
(6, 4, 3, 2.00, 2.00, 100.00, 1, 1, '2025-12-12 14:00:00', '2025-12-12 14:15:00', 15);

-- Carol's quiz attempts
INSERT INTO quiz_attempts (user_id, quiz_id, enrollment_id, score, max_score, percentage, is_passed, attempt_number, started_at, submitted_at, time_taken_minutes) VALUES
(8, 1, 4, 5.00, 5.00, 100.00, 1, 1, '2025-11-27 10:00:00', '2025-11-27 10:28:00', 28),
(8, 2, 4, 4.00, 5.00, 80.00, 1, 1, '2025-12-01 11:00:00', '2025-12-01 11:22:00', 22);

-- David's quiz attempts
INSERT INTO quiz_attempts (user_id, quiz_id, enrollment_id, score, max_score, percentage, is_passed, attempt_number, started_at, submitted_at, time_taken_minutes) VALUES
(9, 3, 9, 3.50, 4.00, 87.50, 1, 1, '2025-12-15 13:00:00', '2025-12-15 13:35:00', 35),
(9, 4, 10, 2.00, 2.00, 100.00, 1, 1, '2025-12-04 15:00:00', '2025-12-04 15:18:00', 18);

-- Emma's quiz attempts
INSERT INTO quiz_attempts (user_id, quiz_id, enrollment_id, score, max_score, percentage, is_passed, attempt_number, started_at, submitted_at, time_taken_minutes) VALUES
(10, 5, 13, 3.00, 3.00, 100.00, 1, 1, '2025-12-06 10:00:00', '2025-12-06 10:27:00', 27);

-- Bob's quiz attempts (failed first, passed second)
INSERT INTO quiz_attempts (user_id, quiz_id, enrollment_id, score, max_score, percentage, is_passed, attempt_number, started_at, submitted_at, time_taken_minutes) VALUES
(7, 1, 2, 3.00, 5.00, 60.00, 0, 1, '2025-12-10 14:00:00', '2025-12-10 14:28:00', 28),
(7, 1, 2, 4.00, 5.00, 80.00, 1, 2, '2025-12-15 15:00:00', '2025-12-15 15:25:00', 25);

-- ===========================
-- INSERT: certificates (Demonstrates ONE-TO-ONE relationship)
-- Generated for completed enrollments
-- ===========================
INSERT INTO certificates (enrollment_id, certificate_code, issued_date, verification_url) VALUES
(4, 'CERT-2025-00001-PY', '2025-12-18 12:00:00', 'https://elearning.local/verify/CERT-2025-00001-PY'),
(3, 'CERT-2025-00002-DS', '2025-12-25 10:00:00', 'https://elearning.local/verify/CERT-2025-00002-DS'),
(10, 'CERT-2025-00003-DS', '2025-12-22 13:00:00', 'https://elearning.local/verify/CERT-2025-00003-DS'),
(13, 'CERT-2025-00004-FE', '2025-12-20 16:00:00', 'https://elearning.local/verify/CERT-2025-00004-FE'),
(15, 'CERT-2025-00005-SQL', '2025-12-24 14:00:00', 'https://elearning.local/verify/CERT-2025-00005-SQL');

-- ===========================
-- INSERT: reviews
-- Student reviews for courses
-- ===========================
INSERT INTO reviews (user_id, course_id, rating, review_text, is_approved, created_at) VALUES
(6, 1, 4.5, 'Great course! Very comprehensive and well-structured. The instructor explains concepts clearly.', 1, '2025-12-09 11:00:00'),
(8, 1, 5.0, 'Excellent Python course! I learned so much and feel confident writing Python code now.', 1, '2025-12-18 13:00:00'),
(6, 3, 5.0, 'Perfect introduction to data science. The examples were practical and relevant.', 1, '2025-12-25 11:00:00'),
(9, 2, 4.5, 'Very good ML course. Could use more hands-on projects but overall great content.', 1, '2025-12-16 14:00:00'),
(9, 3, 5.0, 'Best data science course for beginners. Highly recommended!', 1, '2025-12-22 14:00:00'),
(10, 5, 4.0, 'Good frontend course. Covers all the basics well. Would like more advanced topics.', 1, '2025-12-20 17:00:00'),
(7, 6, 4.5, 'JavaScript course is very detailed. Love the ES6+ coverage.', 1, '2025-12-30 12:00:00'),
(8, 5, 4.5, 'Great for learning web development fundamentals.', 1, '2025-12-29 10:00:00'),
(11, 9, 5.0, 'SQL course is exactly what I needed. Clear explanations and good examples.', 1, '2025-12-24 15:00:00');

-- ===========================
-- INSERT: course_announcements
-- Instructor announcements
-- ===========================
INSERT INTO course_announcements (course_id, instructor_id, title, content, created_at) VALUES
(1, 2, 'Welcome to the Course!', 'Welcome everyone! I''m excited to have you in this Python course. Please introduce yourself in the discussion forum.', '2025-11-25 09:00:00'),
(1, 2, 'New Practice Exercises Added', 'I''ve added additional practice exercises to help you master Python concepts. Check the resources section!', '2025-12-15 10:00:00'),
(2, 2, 'Office Hours This Week', 'I''ll be hosting live Q&A sessions this Thursday at 3 PM EST. Join to ask questions about ML concepts!', '2025-12-10 08:00:00'),
(5, 4, 'Updated Course Content', 'I''ve updated the CSS section with new Flexbox examples and a grid layout project. Enjoy!', '2025-12-20 11:00:00');

-- ===========================
-- INSERT: instructor_applications
-- Pending instructor application
-- ===========================
INSERT INTO instructor_applications (user_id, qualifications, experience_years, teaching_areas, sample_course_description, status, applied_at) VALUES
(5, 'MS in Mobile Computing, Published apps on iOS and Android stores', 5, 'Mobile Development, iOS, Android, React Native', 'Complete Mobile App Development: Learn to build native iOS and Android apps from scratch, including UI design, API integration, and deployment to app stores.', 'pending', '2025-12-28 14:00:00');

-- ===========================
-- INSERT: activity_logs
-- Sample activity logs for admin monitoring
-- ===========================
INSERT INTO activity_logs (user_id, action_type, action_description, ip_address, created_at) VALUES
(1, 'login', 'Admin logged in', '192.168.1.100', '2026-01-01 08:00:00'),
(2, 'course_create', 'Created course: Python Programming Masterclass', '192.168.1.101', '2025-11-20 10:00:00'),
(6, 'enrollment', 'Enrolled in course: Python Programming Masterclass', '192.168.1.102', '2025-12-01 10:00:00'),
(8, 'certificate_download', 'Downloaded certificate for Python Programming Masterclass', '192.168.1.103', '2025-12-18 12:30:00'),
(1, 'user_approve', 'Approved instructor: john_doe', '192.168.1.100', '2025-11-15 14:00:00');

-- ===========================
-- END OF SAMPLE DATA
-- ===========================
