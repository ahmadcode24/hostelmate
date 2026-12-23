<?php
/**
 * HostelMate - Student Portal Page 1: Room Details & Weekly Mess Menu (Read-Only)
 *
 * Students can view their allocated room details, roommates, and the full 7-day
 * mess menu updated by Admin. Strictly view-only (not editable).
 */

require_once 'includes/student_auth.php';
require_once 'config/db.php';

$student_id = (int)$_SESSION['student_id'];
$today_name = date('l');

// 1. Fetch Student & Allocated Room Details
$stmt = $conn->prepare(
    "SELECT s.full_name, s.roll_number, s.department, s.admission_date, s.room_id,
            r.room_number, r.room_type, r.capacity, r.monthly_rent, r.status AS room_status
     FROM students s
     LEFT JOIN rooms r ON s.room_id = r.id
     WHERE s.id = ? LIMIT 1"
);
$stmt->bind_param('i', $student_id);
$stmt->execute();
$info = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 2. Fetch Roommates (other Active students in the same room)
$roommates = [];
if (!empty($info['room_id'])) {
    $rm_stmt = $conn->prepare(
        "SELECT full_name, roll_number, department
         FROM students
         WHERE room_id = ? AND status = 'Active' AND id != ?
         ORDER BY full_name ASC"
    );
    $rm_stmt->bind_param('ii', $info['room_id'], $student_id);
    $rm_stmt->execute();
    $res = $rm_stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $roommates[] = $row;
    }
    $rm_stmt->close();
}

// 3. Fetch Full 7-Day Weekly Mess Menu (Read-Only)
$menu_result = $conn->query(
    "SELECT day_of_week, breakfast, lunch, dinner
     FROM mess_menu
     ORDER BY FIELD(day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')"
);

$page_title  = 'Room Details & Mess Menu';
$active_page = 'room_mess';
require_once 'includes/student_header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Room Details &amp; Weekly Mess Menu</h1>
    </div>
</div>

<!-- Section 1: My Room Details (Read-Only) -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">My Allocated Room Details</h2>
        <?php if (!empty($info['room_number'])): ?>
            <span class="badge badge-info">Room <?php echo e($info['room_number']); ?></span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (!empty($info['room_number'])): ?>
            <div class="detail-grid">
                <div class="detail-item">
                    <div class="detail-label">Room Number</div>
                    <div class="detail-value"><?php echo e($info['room_number']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Floor</div>
                    <div class="detail-value"><?php echo e(get_floor_label($info['room_number'])); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Room Type</div>
                    <div class="detail-value"><?php echo e($info['room_type']); ?> (<?php echo (int)$info['capacity']; ?> Bed<?php echo (int)$info['capacity'] > 1 ? 's' : ''; ?>)</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Monthly Rent</div>
                    <div class="detail-value">Rs. <?php echo number_format((float)$info['monthly_rent'], 2); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Admission Date</div>
                    <div class="detail-value"><?php echo e(date('d M Y', strtotime($info['admission_date']))); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Roommates</div>
                    <div class="detail-value" style="font-size: 14px; font-weight: 500;">
                        <?php if (count($roommates) > 0): ?>
                            <?php
                                $names = array_map(fn($r) => $r['full_name'] . ' (' . $r['roll_number'] . ')', $roommates);
                                echo e(implode(', ', $names));
                            ?>
                        <?php else: ?>
                            <span class="text-muted">No other roommates currently assigned</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <p class="empty-state">You have not been allocated a room yet. Please contact the Hostel Warden.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Section 2: Weekly Mess Menu (Read-Only) -->
<section class="section-spacer">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Weekly Mess Menu</h2>
            <span class="badge badge-info">Today: <?php echo e($today_name); ?></span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Breakfast</th>
                        <th>Lunch</th>
                        <th>Dinner</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($menu_result && $menu_result->num_rows > 0): ?>
                        <?php while ($m = $menu_result->fetch_assoc()): ?>
                            <?php $is_today = ($m['day_of_week'] === $today_name); ?>
                            <tr class="<?php echo $is_today ? 'row-highlight' : ''; ?>">
                                <td class="fw-bold">
                                    <?php echo e($m['day_of_week']); ?>
                                    <?php if ($is_today): ?>
                                        <span class="badge badge-info" style="margin-left: 4px;">Today</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo e($m['breakfast']); ?></td>
                                <td><?php echo e($m['lunch']); ?></td>
                                <td><?php echo e($m['dinner']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty-state">Weekly mess menu has not been published yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
