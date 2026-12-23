<?php
/**
 * HostelMate - Admin Dashboard & Summary
 *
 * Displays live KPI cards (Rooms, Active Students, Notices, Open Complaints),
 * Today's Mess Menu, Recent Student Complaints, and Latest Notice Board Posts.
 */

require_once 'includes/auth_check.php';
require_once 'config/db.php';

// ---------------------------------------------------------
// 1. Fetch Dashboard Summary Metrics
// ---------------------------------------------------------
$room_stats = $conn->query(
    "SELECT
        COUNT(*) AS total_rooms,
        SUM(CASE WHEN status = 'Available' THEN 1 ELSE 0 END) AS available_rooms,
        COALESCE(SUM(capacity), 0) AS total_beds
     FROM rooms"
)->fetch_assoc();

$student_stats = $conn->query(
    "SELECT
        COUNT(*) AS total_students,
        SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_students,
        SUM(CASE WHEN status = 'Active' AND room_id IS NOT NULL THEN 1 ELSE 0 END) AS occupied_beds
     FROM students"
)->fetch_assoc();

$notice_stats = $conn->query(
    "SELECT COUNT(*) AS total_notices FROM notices"
)->fetch_assoc();

$complaint_stats = $conn->query(
    "SELECT
        COUNT(*) AS total_complaints,
        SUM(CASE WHEN status != 'Resolved' THEN 1 ELSE 0 END) AS open_complaints,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) AS resolved_complaints
     FROM complaints"
)->fetch_assoc();

// ---------------------------------------------------------
// 2. Fetch Today's Mess Menu
// ---------------------------------------------------------
$today_name = date('l');
$menu_stmt = $conn->prepare("SELECT day_of_week, breakfast, lunch, dinner FROM mess_menu WHERE day_of_week = ? LIMIT 1");
$menu_stmt->bind_param('s', $today_name);
$menu_stmt->execute();
$today_menu = $menu_stmt->get_result()->fetch_assoc();
$menu_stmt->close();

// ---------------------------------------------------------
// 3. Fetch Latest Student Complaints (Top 5)
// ---------------------------------------------------------
$recent_complaints = $conn->query(
    "SELECT c.id, c.category, c.title, c.priority, c.status, c.created_at,
            s.full_name AS student_name, s.roll_number, r.room_number
     FROM complaints c
     INNER JOIN students s ON c.student_id = s.id
     LEFT JOIN rooms r ON s.room_id = r.id
     ORDER BY FIELD(c.status, 'Pending', 'In Progress', 'Resolved'), c.created_at DESC
     LIMIT 5"
);

// ---------------------------------------------------------
// 4. Fetch Latest Notices (Top 4)
// ---------------------------------------------------------
$recent_notices = $conn->query(
    "SELECT id, title, category, content, posted_by, created_at
     FROM notices
     ORDER BY created_at DESC, id DESC
     LIMIT 4"
);

$available_beds = max(0, (int)$room_stats['total_beds'] - (int)$student_stats['occupied_beds']);

$page_title  = 'Admin Dashboard';
$active_page = 'dashboard';
require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Admin Dashboard</h1>
    </div>
    <div class="quick-actions">
        <a href="rooms.php" class="btn btn-secondary btn-sm">+ Add Room</a>
        <a href="students.php" class="btn btn-primary btn-sm">+ Register Student</a>
        <a href="notices.php" class="btn btn-secondary btn-sm">+ Post Notice</a>
        <a href="complaints.php" class="btn btn-secondary btn-sm">View Complaints</a>
    </div>
</div>

<!-- KPI Summary Cards -->
<section class="stats-grid" aria-label="Key Statistics">
    <div class="stat-card accent-blue">
        <span class="stat-label">Total Rooms</span>
        <span class="stat-value"><?php echo (int)$room_stats['total_rooms']; ?></span>
        <span class="stat-meta">
            <?php echo (int)$room_stats['available_rooms']; ?> available &bull; <?php echo $available_beds; ?> free beds
        </span>
    </div>

    <div class="stat-card accent-green">
        <span class="stat-label">Active Students</span>
        <span class="stat-value"><?php echo (int)$student_stats['active_students']; ?></span>
        <span class="stat-meta">
            <?php echo (int)$student_stats['occupied_beds']; ?> / <?php echo (int)$room_stats['total_beds']; ?> beds occupied
        </span>
    </div>

    <div class="stat-card accent-blue">
        <span class="stat-label">Notice Board</span>
        <span class="stat-value"><?php echo (int)$notice_stats['total_notices']; ?></span>
        <span class="stat-meta">Published announcements</span>
    </div>

    <div class="stat-card accent-red">
        <span class="stat-label">Open Complaints</span>
        <span class="stat-value"><?php echo (int)$complaint_stats['open_complaints']; ?></span>
        <span class="stat-meta">
            <?php echo (int)$complaint_stats['resolved_complaints']; ?> resolved of <?php echo (int)$complaint_stats['total_complaints']; ?> total
        </span>
    </div>
</section>

<!-- Today's Mess Menu & Recent Student Complaints -->
<section class="dashboard-grid">
    <!-- Today's Mess Menu -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Today's Mess Menu (<?php echo e($today_name); ?>)</h2>
            <a href="mess.php" class="btn btn-secondary btn-xs">Edit Weekly Menu</a>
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
                <p class="empty-state">No menu scheduled for today. Visit Mess Menu to add one.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Student Complaints -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Student Complaints</h2>
            <a href="complaints.php" class="btn btn-secondary btn-xs">Manage All</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Complaint</th>
                        <th>Student</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_complaints && $recent_complaints->num_rows > 0): ?>
                        <?php while ($c = $recent_complaints->fetch_assoc()): ?>
                            <?php
                                $badge_class = 'badge-warning';
                                if ($c['status'] === 'Resolved') $badge_class = 'badge-success';
                                elseif ($c['status'] === 'In Progress') $badge_class = 'badge-info';
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?php echo e($c['title']); ?></div>
                                    <div class="text-muted"><?php echo e($c['category']); ?> &bull; <?php echo e($c['priority']); ?> Priority</div>
                                </td>
                                <td>
                                    <div><?php echo e($c['student_name']); ?></div>
                                    <div class="text-muted"><?php echo $c['room_number'] ? 'Room ' . e($c['room_number']) : e($c['roll_number']); ?></div>
                                </td>
                                <td><span class="badge <?php echo $badge_class; ?>"><?php echo e($c['status']); ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="empty-state">No complaints submitted yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Latest Notice Board Posts -->
<section class="section-spacer">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Latest Notice Board Announcements</h2>
            <a href="notices.php" class="btn btn-secondary btn-xs">Manage Notice Board</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Notice</th>
                        <th>Category</th>
                        <th>Posted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_notices && $recent_notices->num_rows > 0): ?>
                        <?php while ($n = $recent_notices->fetch_assoc()): ?>
                            <?php
                                $n_badge = 'badge-info';
                                if ($n['category'] === 'Urgent') $n_badge = 'badge-danger';
                                elseif ($n['category'] === 'Mess') $n_badge = 'badge-success';
                                elseif ($n['category'] === 'Hostel Rules') $n_badge = 'badge-warning';
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?php echo e($n['title']); ?></div>
                                    <div class="text-muted"><?php echo e($n['content']); ?></div>
                                </td>
                                <td><span class="badge <?php echo $n_badge; ?>"><?php echo e($n['category']); ?></span></td>
                                <td class="text-muted"><?php echo e(date('d M Y', strtotime($n['created_at']))); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="empty-state">No notices posted yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
