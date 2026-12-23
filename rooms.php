<?php
/**
 * HostelMate - Page 3: Rooms Management (CRUD)
 *
 * Allows administrators to add, edit, search, filter, and delete hostel rooms.
 * Displays live occupancy computed from Active students assigned to each room.
 */

require_once 'includes/auth_check.php';
require_once 'config/db.php';

$allowed_types    = ['Single', 'Double', 'Triple', 'Four-Bed'];
$allowed_statuses = ['Available', 'Full', 'Maintenance'];

// ---------------------------------------------------------
// 1. Handle Form Submissions (Create / Update / Delete)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id           = (int)($_POST['id'] ?? 0);
        $room_number  = strtoupper(trim($_POST['room_number'] ?? ''));
        $room_type    = $_POST['room_type'] ?? 'Double';
        $capacity     = (int)($_POST['capacity'] ?? 1);
        $monthly_rent = (float)($_POST['monthly_rent'] ?? 0);
        $status       = $_POST['status'] ?? 'Available';

        if ($room_number === '' || !in_array($room_type, $allowed_types, true) || $capacity < 1 || $monthly_rent < 0 || !in_array($status, $allowed_statuses, true)) {
            set_flash('error', 'Please fill in all room details with valid values.');
            header('Location: rooms.php' . ($id > 0 ? '?edit=' . $id : ''));
            exit;
        }

        // Enforce G (Ground), F (First), S (Second) floor format e.g. G15, F08, S18
        if (!preg_match('/^[GFS][0-9]{1,3}$/', $room_number)) {
            set_flash('error', 'Room number must start with G (Ground), F (First), or S (Second) followed by digits (e.g. G15, F08, S18).');
            header('Location: rooms.php' . ($id > 0 ? '?edit=' . $id : ''));
            exit;
        }

        // Check for duplicate room number
        $dup = $conn->prepare("SELECT id FROM rooms WHERE room_number = ? AND id != ? LIMIT 1");
        $dup->bind_param('si', $room_number, $id);
        $dup->execute();
        $exists = $dup->get_result()->fetch_assoc();
        $dup->close();

        if ($exists) {
            set_flash('error', "Room {$room_number} already exists. Please use a unique room number.");
            header('Location: rooms.php' . ($id > 0 ? '?edit=' . $id : ''));
            exit;
        }

        if ($id > 0) {
            // Update existing room
            $stmt = $conn->prepare(
                "UPDATE rooms
                 SET room_number = ?, room_type = ?, capacity = ?, monthly_rent = ?, status = ?
                 WHERE id = ?"
            );
            $stmt->bind_param('ssidsi', $room_number, $room_type, $capacity, $monthly_rent, $status, $id);
            $stmt->execute();
            $stmt->close();

            // Keep Available/Full status accurate unless explicitly set to Maintenance
            if ($status !== 'Maintenance') {
                sync_room_status($conn, $id);
            }

            set_flash('success', "Room {$room_number} updated successfully.");
        } else {
            // Create new room
            $stmt = $conn->prepare(
                "INSERT INTO rooms (room_number, room_type, capacity, monthly_rent, status)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param('ssids', $room_number, $room_type, $capacity, $monthly_rent, $status);
            $stmt->execute();
            $stmt->close();

            set_flash('success', "Room {$room_number} added successfully.");
        }

        header('Location: rooms.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM rooms WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Room deleted successfully. Any assigned students were safely unassigned.');
        }
        header('Location: rooms.php');
        exit;
    }
}

// ---------------------------------------------------------
// 2. Load Room for Editing (if ?edit=ID is present)
// ---------------------------------------------------------
$edit_room = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $edit_id);
    $stmt->execute();
    $edit_room = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ---------------------------------------------------------
// 3. Fetch All Rooms with Live Active Occupancy Count
// ---------------------------------------------------------
$rooms_result = $conn->query(
    "SELECT r.*,
            COUNT(CASE WHEN s.status = 'Active' THEN s.id END) AS occupied_beds
     FROM rooms r
     LEFT JOIN students s ON s.room_id = r.id
     GROUP BY r.id
     ORDER BY FIELD(LEFT(r.room_number, 1), 'G', 'F', 'S'), r.room_number ASC"
);

$page_title  = 'Rooms';
$active_page = 'rooms';
require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Room Management</h1>
    </div>
</div>

<div class="crud-grid">
    <!-- Left Column (35%): Add / Edit Room Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><?php echo $edit_room ? 'Edit Room: ' . e($edit_room['room_number']) : 'Add New Room'; ?></h2>
            <?php if ($edit_room): ?>
                <a href="rooms.php" class="btn btn-secondary btn-xs">Cancel Edit</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="rooms.php" data-validate="true" novalidate>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?php echo (int)($edit_room['id'] ?? 0); ?>">

                <div class="form-group">
                    <label for="room_number">Room Number</label>
                    <input
                        type="text"
                        id="room_number"
                        name="room_number"
                        class="form-control"
                        placeholder="e.g. G15, F08, S18"
                        value="<?php echo e($edit_room['room_number'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="room_type">Room Type</label>
                        <select id="room_type" name="room_type" class="form-control" required>
                            <?php $current_type = $edit_room['room_type'] ?? 'Double'; ?>
                            <?php foreach ($allowed_types as $type): ?>
                                <option value="<?php echo e($type); ?>" <?php echo $current_type === $type ? 'selected' : ''; ?>>
                                    <?php echo e($type); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="capacity">Bed Capacity</label>
                        <input
                            type="number"
                            id="capacity"
                            name="capacity"
                            class="form-control"
                            min="1"
                            max="10"
                            value="<?php echo e($edit_room['capacity'] ?? 2); ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="monthly_rent">Monthly Rent (Rs.)</label>
                        <input
                            type="number"
                            id="monthly_rent"
                            name="monthly_rent"
                            class="form-control"
                            step="0.01"
                            min="0"
                            placeholder="12000.00"
                            value="<?php echo e($edit_room['monthly_rent'] ?? '12000.00'); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="status">Room Status</label>
                        <select id="status" name="status" class="form-control" required>
                            <?php $current_status = $edit_room['status'] ?? 'Available'; ?>
                            <?php foreach ($allowed_statuses as $st): ?>
                                <option value="<?php echo e($st); ?>" <?php echo $current_status === $st ? 'selected' : ''; ?>>
                                    <?php echo e($st); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_room ? 'Update Room' : 'Add Room'; ?>
                    </button>
                    <?php if ($edit_room): ?>
                        <a href="rooms.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column (65%): Searchable Rooms Table -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">All Hostel Rooms</h2>
            <div class="table-toolbar">
                <input
                    type="search"
                    class="search-input"
                    placeholder="Search room number, type..."
                    data-search-target="#roomsTable"
                    aria-label="Search rooms"
                >
            </div>
        </div>

        <div class="filter-pills">
            <button type="button" class="filter-pill active" data-filter-target="#roomsTable" data-filter-value="all">All</button>
            <button type="button" class="filter-pill" data-filter-target="#roomsTable" data-filter-value="Available">Available</button>
            <button type="button" class="filter-pill" data-filter-target="#roomsTable" data-filter-value="Full">Full</button>
            <button type="button" class="filter-pill" data-filter-target="#roomsTable" data-filter-value="Maintenance">Maintenance</button>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="roomsTable">
                <thead>
                    <tr>
                        <th>Room No.</th>
                        <th>Type</th>
                        <th>Occupancy</th>
                        <th>Monthly Rent</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rooms_result && $rooms_result->num_rows > 0): ?>
                        <?php while ($room = $rooms_result->fetch_assoc()): ?>
                            <?php
                                $badge_class = 'badge-success';
                                if ($room['status'] === 'Full') $badge_class = 'badge-warning';
                                elseif ($room['status'] === 'Maintenance') $badge_class = 'badge-danger';
                            ?>
                            <tr data-status="<?php echo e($room['status']); ?>">
                                <td class="fw-bold"><?php echo e($room['room_number']); ?></td>
                                <td><?php echo e($room['room_type']); ?></td>
                                <td>
                                    <span class="fw-bold"><?php echo (int)$room['occupied_beds']; ?></span>
                                    / <?php echo (int)$room['capacity']; ?> beds
                                </td>
                                <td>Rs. <?php echo number_format((float)$room['monthly_rent'], 2); ?></td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo e($room['status']); ?></span>
                                </td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="rooms.php?edit=<?php echo (int)$room['id']; ?>" class="btn btn-secondary btn-xs">Edit</a>
                                        <form method="POST" action="rooms.php" class="inline-form" data-confirm="Delete room <?php echo e($room['room_number']); ?>? Any assigned students will be unassigned.">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$room['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr class="server-empty-row">
                            <td colspan="6" class="empty-state">No rooms found. Add your first room using the form on the left.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
