<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>E-Learning Platform</title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/frontend/assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="<?php echo APP_URL; ?>/frontend/public/index.php">E-Learning Platform</a>
            </div>
            <ul class="nav-menu">
                <?php if (isLoggedIn()): ?>
                    <li><a href="<?php echo APP_URL; ?>/frontend/public/courses.php">Browse Courses</a></li>
                    
                    <?php if (hasRole('student')): ?>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/student/dashboard.php">Dashboard</a></li>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/student/my_courses.php">My Courses</a></li>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/student/my_progress.php">My Progress</a></li>
                    <?php endif; ?>
                    
                    <?php if (hasRole('instructor')): ?>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/instructor/dashboard.php">Dashboard</a></li>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/instructor/my_courses.php">My Courses</a></li>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/instructor/create_course.php">Create Course</a></li>
                    <?php endif; ?>
                    
                    <?php if (hasRole('admin')): ?>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/admin/dashboard.php">Dashboard</a></li>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/admin/manage_users.php">Users</a></li>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/admin/manage_courses.php">Courses</a></li>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/admin/reports.php">Reports</a></li>
                        <li><a href="<?php echo APP_URL; ?>/frontend/public/logout.php" class="btn btn-outline">Logout</a></li>
                    <?php else: ?>
                        <li class="dropdown">
                            <a href="#" class="dropbtn"><?php echo getCurrentUserName(); ?></a>
                            <div class="dropdown-content">
                                <a href="<?php echo APP_URL; ?>/frontend/public/profile.php">Profile</a>
                                <a href="<?php echo APP_URL; ?>/frontend/public/logout.php">Logout</a>
                            </div>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <li><a href="<?php echo APP_URL; ?>/frontend/public/courses.php">Browse Courses</a></li>
                    <li><a href="<?php echo APP_URL; ?>/frontend/public/login.php" class="btn btn-outline">Login</a></li>
                    <li><a href="<?php echo APP_URL; ?>/frontend/public/register.php" class="btn btn-gradient">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    
    <main class="main-content">
