<?php
/**
 * HostelMate - Page 5: Weekly Mess Menu (CRUD)
 *
 * Dedicated page for managing the 7-day hostel mess meal schedule
 * (Breakfast, Lunch, and Dinner for Monday through Sunday).
 */

require_once 'includes/auth_check.php';
require_once 'config/db.php';

$allowed_days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$today_name   = date('l');

// ---------------------------------------------------------
// 1. Handle Weekly Mess Menu Save
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_menu') {
        $day_of_week = $_POST['day_of_week'] ?? '';
        $breakfast   = trim($_POST['breakfast'] ?? '');
        $lunch       = trim($_POST['lunch'] ?? '');
        $dinner      = trim($_POST['dinner'] ?? '');

        if (!in_array($day_of_week, $allowed_days, true) || $breakfast === '' || $lunch === '' || $dinner === '') {
            set_flash('error', 'Please fill in Breakfast, Lunch, and Dinner for the selected day.');
            header('Location: mess.php');
            exit;
        }

        $stmt = $conn->prepare(
            "INSERT INTO mess_menu (day_of_week, breakfast, lunch, dinner)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                breakfast = VALUES(breakfast),
                lunch     = VALUES(lunch),
                dinner    = VALUES(dinner)"
        );
        $stmt->bind_param('ssss', $day_of_week, $breakfast, $lunch, $dinner);
        $stmt->execute();
        $stmt->close();

        set_flash('success', "{$day_of_week}'s mess menu updated successfully.");
        header('Location: mess.php');
        exit;
    }
}

// ---------------------------------------------------------
// 2. Load Day for Editing (defaults to today)
// ---------------------------------------------------------
$edit_menu = null;
if (isset($_GET['edit_menu'])) {
    $menu_id = (int)$_GET['edit_menu'];
    $stmt = $conn->prepare("SELECT * FROM mess_menu WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $menu_id);
    $stmt->execute();
    $edit_menu = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT * FROM mess_menu WHERE day_of_week = ? LIMIT 1");
    $stmt->bind_param('s', $today_name);
    $stmt->execute();
    $edit_menu = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ---------------------------------------------------------
// 3. Fetch All 7 Days Ordered Monday -> Sunday
// ---------------------------------------------------------
$menu_result = $conn->query(
    "SELECT * FROM mess_menu
     ORDER BY FIELD(day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')"
);

$page_title  = 'Mess Menu';
$active_page = 'mess';
require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Weekly Mess Menu</h1>
    </div>
</div>

<div class="crud-grid">
    <!-- Left Column (35%): Edit Day's Mess Menu -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Update Mess Menu</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="mess.php" data-validate="true" novalidate>
                <input type="hidden" name="action" value="save_menu">

                <div class="form-group">
                    <label for="day_of_week">Day of Week</label>
                    <select id="day_of_week" name="day_of_week" class="form-control" required>
                        <?php $selected_day = $edit_menu['day_of_week'] ?? $today_name; ?>
                        <?php foreach ($allowed_days as $day): ?>
                            <option value="<?php echo e($day); ?>" <?php echo $selected_day === $day ? 'selected' : ''; ?>>
                                <?php echo e($day); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="breakfast">Breakfast</label>
                    <input
                        type="text"
                        id="breakfast"
                        name="breakfast"
                        class="form-control"
                        placeholder="e.g. Aloo Paratha, Dahi & Chai"
                        value="<?php echo e($edit_menu['breakfast'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="lunch">Lunch</label>
                    <input
                        type="text"
                        id="lunch"
                        name="lunch"
                        class="form-control"
                        placeholder="e.g. Daal Chawal, Achar & Salad"
                        value="<?php echo e($edit_menu['lunch'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="dinner">Dinner</label>
                    <input
                        type="text"
                        id="dinner"
                        name="dinner"
                        class="form-control"
                        placeholder="e.g. Chicken Karahi, Roti & Raita"
                        value="<?php echo e($edit_menu['dinner'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Day's Menu</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column (65%): 7-Day Weekly Mess Schedule -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Weekly Mess Schedule</h2>
            <span class="badge badge-info">Today: <?php echo e($today_name); ?></span>
        </div>
        <div class="table-responsive">
            <table class="data-table" id="messMenuTable">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Breakfast</th>
                        <th>Lunch</th>
                        <th>Dinner</th>
                        <th>Action</th>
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
                                <td>
                                    <a href="mess.php?edit_menu=<?php echo (int)$m['id']; ?>" class="btn btn-secondary btn-xs">Edit</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr class="server-empty-row">
                            <td colspan="5" class="empty-state">No mess menu entries yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
