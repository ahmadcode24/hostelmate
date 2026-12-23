<?php
/**
 * HostelMate - Student Portal Shared Top Navigation Bar & HTML Head
 *
 * Expected variables before including this file:
 *   $page_title  (string) - Browser tab title
 *   $active_page (string) - One of: 'dashboard', 'room_mess', 'complaints', 'notices'
 */

$page_title   = $page_title ?? 'Student Portal';
$active_page  = $active_page ?? '';
$student_name = $_SESSION['student_name'] ?? 'Student';
$student_roll = $_SESSION['student_roll'] ?? '';
$flash        = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?> — HostelMate Student Portal</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <!-- Left: Brand Logo -->
            <a href="student_dashboard.php" class="brand">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 10.5L12 3l9 7.5"></path>
                        <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"></path>
                        <path d="M9 21v-6h6v6"></path>
                    </svg>
                </span>
                <span class="brand-text">HostelMate</span>
            </a>

            <!-- Center: Student Portal Navigation Links -->
            <nav class="nav-links" aria-label="Student Navigation">
                <a href="student_dashboard.php" class="nav-link <?php echo $active_page === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
                <a href="student_room_mess.php" class="nav-link <?php echo $active_page === 'room_mess' ? 'active' : ''; ?>">Room &amp; Mess</a>
                <a href="student_complaints.php" class="nav-link <?php echo $active_page === 'complaints' ? 'active' : ''; ?>">Complaints</a>
                <a href="student_notices.php" class="nav-link <?php echo $active_page === 'notices' ? 'active' : ''; ?>">Notice Board</a>
            </nav>

            <!-- Right: Student Label & Logout -->
            <div class="topbar-actions">
                <span class="admin-pill" title="Logged in student">
                    <span class="status-dot"></span>
                    <?php echo e($student_name); ?>
                    <?php if ($student_roll !== ''): ?>
                        <span class="text-muted">(<?php echo e($student_roll); ?>)</span>
                    <?php endif; ?>
                </span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
            </div>
        </div>
    </header>

    <main class="page-container">
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo e($flash['type']); ?>" role="alert" data-auto-dismiss="5000">
                <span><?php echo e($flash['message']); ?></span>
                <button type="button" class="alert-close" aria-label="Close alert">&times;</button>
            </div>
        <?php endif; ?>
