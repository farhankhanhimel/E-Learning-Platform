# E-Learning Platform - Database Systems Course Project

## 📚 Project Overview

A comprehensive e-Learning platform built with **PHP (procedural + minimal OOP)** and **MySQL**, designed specifically to demonstrate database concepts for a Database Systems university course.

## 🎯 Key Database Concepts Demonstrated

✅ **CRUD Operations** - INSERT, SELECT, UPDATE, DELETE throughout  
✅ **JOIN Operations** - INNER, LEFT, SELF JOIN with complex queries  
✅ **Relationship Mapping** - 1:1, 1:M, M:M properly implemented  
✅ **Aggregate Functions** - COUNT, AVG, SUM, MAX, MIN in analytics  
✅ **Constraints** - PRIMARY KEY, FOREIGN KEY, UNIQUE, CHECK, INDEX  
✅ **Normalization** - 3NF across all tables  

## 👥 Three User Roles

### 🎓 STUDENT (3+ features)
- Enroll in courses (Many-to-Many)
- Track progress dynamically with percentages
- Attempt quizzes with scoring
- Download certificates (One-to-One)

### 👨‍🏫 INSTRUCTOR (3+ features)
- Create & manage courses (CRUD)
- View student analytics (Complex JOINs + Aggregates)
- Update course content dynamically
- Create quizzes and questions

### 👑 ADMIN (3+ features)
- Approve instructors
- Platform analytics dashboard (ALL aggregate functions)
- Manage hierarchical categories (Self-JOIN)
- User management with search

## 🚀 Quick Start

### Prerequisites
- XAMPP (PHP 7.4+, MySQL 5.7+)

### Installation
1. Copy project to `C:\xampp\htdocs\a\`
2. Start XAMPP (Apache + MySQL)
3. Import database:
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Import: `database/elearning_db.sql`
4. Access: `http://localhost/a/public/index.php`

## 🔑 Demo Credentials

| Role | Username | Password |
|------|----------|----------|
| Student | `alice_student` | `password` |
| Instructor | `john_instructor` | `password` |
| Admin | `admin` | `password` |

## 📂 Project Structure

```
a/
├── database/elearning_db.sql      # Complete schema (HEAVILY COMMENTED)
├── config/
│   ├── config.php                 # Application settings
│   └── db.php                     # DB connection + helpers
├── modules/
│   ├── student_functions.php     # All student operations
│   ├── instructor_functions.php  # All instructor operations
│   └── admin_functions.php       # All admin operations
├── helpers/auth_helper.php        # Authentication & sessions
└── public/
    ├── index.php                  # Homepage (90% dynamic)
    ├── login.php / register.php   # Auth pages
    └── [student|instructor|admin]/ # Role-specific pages
```

## 📊 Database Schema (14 Tables)

1. **users** - Role-based access (student, instructor, admin)
2. **categories** - Hierarchical (self-referencing FK)
3. **courses** - With instructor FK
4. **lessons** - One-to-Many with courses
5. **enrollments** - Many-to-Many junction table
6. **progress_tracking** - Lesson completion
7. **quizzes** - Course assessments
8. **quiz_questions** - Question bank
9. **quiz_attempts** - Student submissions
10. **quiz_answers** - Detailed responses
11. **certificates** - One-to-One (user + course)
12. **reviews** - Course ratings
13. **announcements** - Course updates
14. **activity_logs** - Audit trail

## 🎓 SQL Examples in Code

### INNER JOIN (Students + Courses)
```sql
SELECT u.full_name, c.title, e.progress_percentage
FROM users u
INNER JOIN enrollments e ON u.user_id = e.user_id
INNER JOIN courses c ON e.course_id = c.course_id;
```

### LEFT JOIN (Courses + Reviews)
```sql
SELECT c.title, COUNT(r.review_id) as total_reviews, AVG(r.rating) as avg
FROM courses c
LEFT JOIN reviews r ON c.course_id = r.course_id
GROUP BY c.course_id;
```

### Aggregates (Platform Analytics)
```sql
SELECT 
    COUNT(*) as total_students,
    AVG(progress_percentage) as avg_progress,
    MAX(quiz_score) as highest_score,
    MIN(quiz_score) as lowest_score
FROM enrollments;
```

## 📝 SQL File Comments

The `database/elearning_db.sql` file contains **heavily commented SQL**:

```sql
-- ===========================
-- JOIN OPERATION DEMONSTRATION  
-- ===========================

-- ===========================
-- AGGREGATE FUNCTIONS: COUNT, AVG
-- ===========================

-- ===========================
-- CONSTRAINT DEMONSTRATION
-- ===========================
```

## 🔒 Security & Best Practices

- ✅ Password hashing (bcrypt)
- ✅ SQL injection prevention
- ✅ Input sanitization
- ✅ Session management with timeout
- ✅ Role-based access control

## 📈 Dynamic vs Static (90/10 Split)

**90% Dynamic:**
- User authentication
- Course listings (from DB)
- Enrollment system
- Progress tracking
- Quiz system
- Analytics dashboards

**10% Static:**
- Homepage hero text
- Feature descriptions
- Footer content

## 🎯 Grading Points Coverage

✅ **Database Theory (40%)** - Full normalization, all constraints, indexes  
✅ **SQL Queries (30%)** - All JOINs, aggregates, subqueries demonstrated  
✅ **PHP Implementation (20%)** - Procedural PHP, role-based access  
✅ **Functionality (10%)** - Complete CRUD workflows, 3 roles  

## 🆘 Troubleshooting

**Can't connect to database:**
- Check XAMPP MySQL is running
- Verify config in `config/config.php`

**Login fails:**
- Use demo credentials above
- Password is literally: `password`

## 📚 Documentation

- Every major SQL query is commented in PHP files
- `database/elearning_db.sql` has example queries
- Function comments explain DB concepts

---

**Created for Database Systems Course** - Demonstrates all required concepts through a real-world application