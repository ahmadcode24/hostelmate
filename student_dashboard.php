<?php
/**
 * HostelMate - Student Portal Dashboard
 *
 * Shows the logged-in student's room summary, today's mess menu,
 * latest notice board announcements, and their recent complaints.
 */

require_once 'includes/student_auth.php';
require_once 'config/db.php';

$student_id = (int)$_SESSION['student_id'];
$today_name = date('l');

// 1. Fetch logged-in student's profile & allocated room
$stmt = $conn->prepare(
    "SELECT s.*, r.room_number, r.room_type, r.capacity, r.monthly_rent, r.status AS room_status
     FROM students s
     LEFT JOIN rooms r ON s.room_id = r.id
     WHERE s.id = ? LIMIT 1"
);
$stmt->bind_param('i', $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 2. Fetch Today's Mess Menu
$menu_stmt = $conn->prepare("SELECT day_of_week, breakfast, lunch, dinner FROM mess_menu WHERE day_of_week = ? LIMIT 1");
$menu_stmt->bind_param('s', $today_name);
$menu_stmt->execute();
$today_menu = $menu_stmt->get_result()->fetch_assoc();
$menu_stmt->close();

// 3. Fetch Notice Count & Latest 3 Notices
$notice_count = (int)$conn->query("SELECT COUNT(*) AS cnt FROM notices")->fetch_assoc()['cnt'];
$latest_notices = $conn->query("SELECT id, title, category, content, created_at FROM notices ORDER BY created_at DESC, id DESC LIMIT 3");

// 4. Fetch This Student's Complaint Stats & Latest 4 Complaints
$c_stats_stmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status != 'Resolved' THEN 1 ELSE 0 END) AS open_cnt,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) AS resolved_cnt
     FROM complaints
     WHERE student_id = ?"
);
$c_stats_stmt->bind_param('i', $student_id);
$c_stats_stmt->execute();
$c_stats = $c_stats_stmt->get_result()->fetch_assoc();
$c_stats_stmt->close();

$my_complaints_stmt = $conn->prepare(
    "SELECT category, title, priority, status, admin_remarks, created_at
     FROM complaints
     WHERE student_id = ?
     ORDER BY created_at DESC
     LIMIT 4"
);
$my_complaints_stmt->bind_param('i', $student_id);
$my_complaints_stmt->execute();
$my_complaints = $my_complaints_stmt->get_result();
$my_complaints_stmt->close();

$page_title  = 'Student Dashboard';
$active_page = 'dashboard';
require_once 'includes/student_header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Welcome, <?php echo e($student['full_name'] ?? 'Student'); ?></h1>
    </div>
    <div class="quick-actions">
        <a href="student_room_mess.php" class="btn btn-secondary btn-sm">Room &amp; Weekly Mess</a>
        <a href="student_notices.php" class="btn btn-secondary btn-sm">Notice Board</a>
        <a href="student_complaints.php" class="btn btn-primary btn-sm">+ Register Complaint</a>
    </div>
</div>

<!-- Student KPI Cards -->
<section class="stats-grid" aria-label="Student Overview">
    <div class="stat-card accent-blue">
        <span class="stat-label">My Allocated Room</span>
        <span class="stat-value"><?php echo $student['room_number'] ? e($student['room_number']) : 'Unassigned'; ?></span>
        <span class="stat-meta">
            <?php echo $student['room_number'] ? e(get_floor_label($student['room_number']) . ' • ' . $student['room_type']) : 'Contact Hostel Warden'; ?>
        </span>
    </div>

    <div class="stat-card accent-green">
        <span class="stat-label">Monthly Room Rent</span>
        <span class="stat-value">
            <?php echo $student['monthly_rent'] ? 'Rs. ' . number_format((float)$student['monthly_rent'], 0) : '—'; ?>
        </span>
        <span class="stat-meta">Status: <?php echo e($student['status'] ?? 'Active'); ?></span>
    </div>

    <div class="stat-card accent-blue">
        <span class="stat-label">Notice Board</span>
        <span class="stat-value"><?php echo $notice_count; ?></span>
        <span class="stat-meta">Official hostel announcements</span>
    </div>

    <div class="stat-card accent-amber">
        <span class="stat-label">My Open Complaints</span>
        <span class="stat-value"><?php echo (int)($c_stats['open_cnt'] ?? 0); ?></span>
        <span class="stat-meta">
            <?php echo (int)($c_stats['resolved_cnt'] ?? 0); ?> resolved of <?php echo (int)($c_stats['total'] ?? 0); ?> submitted
        </span>
    </div>
</section>

<!-- Today's Mess Menu & Latest Notices -->
<section class="dashboard-grid">
    <!-- Today's Mess Menu (Read-Only) -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Today's Mess Menu (<?php echo e($today_name); ?>)</h2>
            <a href="student_room_mess.php" class="btn btn-secondary btn-xs">Full Weekly Menu</a>
        </div>
        <div class="card-body">
            <?php if ($today_menu): ?>
                <div class="menu-list">
                    <div class="menu-meal">
                        <div class="menu-meal-label">Breakfast</div>
                        <div class="menu-meal-items"><?php echo e($today_menu['breakfast']); ?></div>
                    </div>
                    <div class="menu-meal">
                        <div class="menu-meal-label">Lunch</div>
                        <div class="menu-meal-items"><?php echo e($today_menu['lunch']); ?></div>
                    </div>
                    <div class="menu-meal">
                        <div class="menu-meal-label">Dinner</div>
                        <div class="menu-meal-items"><?php echo e($today_menu['dinner']); ?></div>
                    </div>
                </div>
            <?php else: ?>
                <p class="empty-state">Mess menu is not available for today.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Latest Notice Board Announcements (Read-Only) -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Latest Notices</h2>
            <a href="student_notices.php" class="btn btn-secondary btn-xs">View All Notices</a>
        </div>
        <div class="card-body">
            <?php if ($latest_notices && $latest_notices->num_rows > 0): ?>
                <div class="menu-list">
                    <?php while ($n = $latest_notices->fetch_assoc()): ?>
                        <?php
                            $n_badge = 'badge-info';
                            if ($n['category'] === 'Urgent') $n_badge = 'badge-danger';
                            elseif ($n['category'] === 'Mess') $n_badge = 'badge-success';
                            elseif ($n['category'] === 'Hostel Rules') $n_badge = 'badge-warning';
                        ?>
                        <div class="menu-meal">
                            <div class="notice-meta">
                                <span class="badge <?php echo $n_badge; ?>"><?php echo e($n['category']); ?></span>
                                <span class="text-muted"><?php echo e(date('d M Y', strtotime($n['created_at']))); ?></span>
                            </div>
                            <div class="fw-bold" style="margin-bottom: 4px;"><?php echo e($n['title']); ?></div>
                            <div class="text-muted"><?php echo e($n['content']); ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="empty-state">No notices posted yet.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- My Recent Complaints -->
<section class="section-spacer">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">My Recent Complaints</h2>
            <a href="student_complaints.php" class="btn btn-primary btn-xs">+ New Complaint</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Issue</th>
                        <th>Category</th>
                        <th>Admin Remarks</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($my_complaints && $my_complaints->num_rows > 0): ?>
                        <?php while ($c = $my_complaints->fetch_assoc()): ?>
                            <?php
                                $badge_class = 'badge-warning';
                                if ($c['status'] === 'Resolved') $badge_class = 'badge-success';
                                elseif ($c['status'] === 'In Progress') $badge_class = 'badge-info';
                            ?>
                            <tr>
                                <td class="fw-bold"><?php echo e($c['title']); ?></td>
                                <td><?php echo e($c['category']); ?></td>
                                <td class="text-muted"><?php echo !empty($c['admin_remarks']) ? e($c['admin_remarks']) : 'Awaiting admin review'; ?></td>
                                <td><span class="badge <?php echo $badge_class; ?>"><?php echo e($c['status']); ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty-state">You have not submitted any complaints yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
