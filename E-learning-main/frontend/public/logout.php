<?php
/**
 * Logout Page
 * Handles user logout
 */

require_once __DIR__ . '/../../backend/config/config.php';
require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/helpers/auth_helper.php';

logoutUser();

header('Location: login.php?message=logged_out');
exit();
?>
