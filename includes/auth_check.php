<?php
/**
 * HostelMate - Admin Authentication Guard
 *
 * Include this file at the top of every protected admin page.
 * If the user is not logged in, they are redirected to login.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
