<?php
/**
 * HostelMate - Shared Top Navigation Bar & HTML Head
 *
 * Expected variables before including this file:
 *   $page_title  (string) - Browser tab title
 *   $active_page (string) - One of: 'dashboard', 'rooms', 'students', 'mess', 'complaints'
 */

$page_title  = $page_title ?? 'HostelMate';
$active_page = $active_page ?? '';
$admin_name  = $_SESSION['admin_name'] ?? 'Admin';
$flash       = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?> — HostelMate</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <!-- Left: Brand Logo -->
            <a href="dashboard.php" class="brand">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 10.5L12 3l9 7.5"></path>
                        <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"></path>
                        <path d="M9 21v-6h6v6"></path>
                    </svg>
                </span>
                <span class="brand-text">HostelMate</span>
            </a>

            <!-- Center: Navigation Links -->
            <nav class="nav-links" aria-label="Main Navigation">
                <a href="dashboard.php" class="nav-link <?php echo $active_page === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
                <a href="rooms.php" class="nav-link <?php echo $active_page === 'rooms' ? 'active' : ''; ?>">Rooms</a>
                <a href="students.php" class="nav-link <?php echo $active_page === 'students' ? 'active' : ''; ?>">Students</a>
                <a href="mess.php" class="nav-link <?php echo $active_page === 'mess' ? 'active' : ''; ?>">Mess Menu</a>
                <a href="notices.php" class="nav-link <?php echo $active_page === 'notices' ? 'active' : ''; ?>">Notices</a>
                <a href="complaints.php" class="nav-link <?php echo $active_page === 'complaints' ? 'active' : ''; ?>">Complaints</a>
            </nav>

            <!-- Right: Admin Label & Logout -->
            <div class="topbar-actions">
                <span class="admin-pill" title="Logged in administrator">
                    <span class="status-dot"></span>
                    <?php echo e($admin_name); ?>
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
