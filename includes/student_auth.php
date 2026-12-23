<?php
/**
 * HostelMate - Student Portal Authentication Guard
 *
 * Include this file at the top of every Student Portal page.
 * Redirects to login.php?role=student if no student session is active.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['student_id'])) {
    header('Location: login.php?role=student');
    exit;
}
