<?php
/**
 * HostelMate - Entry Point
 *
 * Redirects visitors to the appropriate starting page:
 *   - Logged-in Admin   -> dashboard.php
 *   - Logged-in Student -> student_dashboard.php
 *   - Guest             -> login.php
 */

session_start();

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

if (!empty($_SESSION['student_id'])) {
    header('Location: student_dashboard.php');
    exit;
}

header('Location: login.php');
exit;
