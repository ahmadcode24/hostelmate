<?php
/**
 * HostelMate - Page 4: Students & Room Allocation (CRUD)
 *
 * Manages student records and allocates them to available hostel rooms.
 * Automatically updates room status ('Available' / 'Full') when allocations change.
 */

require_once 'includes/auth_check.php';
require_once 'config/db.php';

$allowed_statuses = ['Active', 'Checked Out'];

// ---------------------------------------------------------
// 1. Handle Form Submissions (Create / Update / Delete)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id             = (int)($_POST['id'] ?? 0);
        $roll_number    = strtolower(trim($_POST['roll_number'] ?? ''));
        $full_name      = trim($_POST['full_name'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $phone          = trim($_POST['phone'] ?? '');
        $department     = trim($_POST['department'] ?? '');
        $room_id_raw    = $_POST['room_id'] ?? '';
        $room_id        = ($room_id_raw !== '' && (int)$room_id_raw > 0) ? (int)$room_id_raw : null;
        $admission_date = $_POST['admission_date'] ?? date('Y-m-d');
        $status         = $_POST['status'] ?? 'Active';

        // If student is Checked Out, release their room automatically
        if ($status === 'Checked Out') {
            $room_id = null;
        }

        if ($roll_number === '' || $full_name === '' || $email === '' || $phone === '' || $department === '' || !in_array($status, $allowed_statuses, true)) {
            set_flash('error', 'Please fill in all required student details.');
            header('Location: students.php' . ($id > 0 ? '?edit=' . $id : ''));
            exit;
        }

        // Validate NUML roll number format (e.g. numl-f24-12345)
        if (!preg_match('/^numl-[a-z][0-9]{2}-[0-9]{4,6}$/', $roll_number)) {
            set_flash('error', 'Roll number must follow the format numl-f24-12345.');
            header('Location: students.php' . ($id > 0 ? '?edit=' . $id : ''));
            exit;
        }

        // Check duplicate roll number
        $dup = $conn->prepare("SELECT id FROM students WHERE roll_number = ? AND id != ? LIMIT 1");
        $dup->bind_param('si', $roll_number, $id);
        $dup->execute();
        if ($dup->get_result()->fetch_assoc()) {
            $dup->close();
            set_flash('error', "Roll number {$roll_number} is already registered.");
            header('Location: students.php' . ($id > 0 ? '?edit=' . $id : ''));
            exit;
        }
        $dup->close();

        // Validate room availability & capacity if a room is chosen for an Active student
        if ($room_id !== null && $status === 'Active') {
            $room_stmt = $conn->prepare("SELECT room_number, capacity, status FROM rooms WHERE id = ? LIMIT 1");
            $room_stmt->bind_param('i', $room_id);
            $room_stmt->execute();
            $target_room = $room_stmt->get_result()->fetch_assoc();
            $room_stmt->close();

            if (!$target_room) {
                set_flash('error', 'Selected room does not exist.');
                header('Location: students.php' . ($id > 0 ? '?edit=' . $id : ''));
                exit;
            }
            if ($target_room['status'] === 'Maintenance') {
                set_flash('error', "Room {$target_room['room_number']} is currently under maintenance.");
                header('Location: students.php' . ($id > 0 ? '?edit=' . $id : ''));
                exit;
            }

            // Count other active students currently in this room
            $occ_stmt = $conn->prepare(
                "SELECT COUNT(*) AS cnt FROM students WHERE room_id = ? AND status = 'Active' AND id != ?"
            );
            $occ_stmt->bind_param('ii', $room_id, $id);
            $occ_stmt->execute();
            $occupied = (int)$occ_stmt->get_result()->fetch_assoc()['cnt'];
            $occ_stmt->close();

            if ($occupied >= (int)$target_room['capacity']) {
                set_flash('error', "Room {$target_room['room_number']} is already full ({$occupied}/{$target_room['capacity']} beds).");
                header('Location: students.php' . ($id > 0 ? '?edit=' . $id : ''));
                exit;
            }
        }

        // Track previous room so we can sync its status if the student moved
        $old_room_id = null;
        if ($id > 0) {
            $prev_stmt = $conn->prepare("SELECT room_id FROM students WHERE id = ? LIMIT 1");
            $prev_stmt->bind_param('i', $id);
            $prev_stmt->execute();
            $prev = $prev_stmt->get_result()->fetch_assoc();
            $prev_stmt->close();
            $old_room_id = $prev ? ($prev['room_id'] ? (int)$prev['room_id'] : null) : null;

            $stmt = $conn->prepare(
                "UPDATE students
                 SET roll_number = ?, full_name = ?, email = ?, phone = ?, department = ?, room_id = ?, admission_date = ?, status = ?
                 WHERE id = ?"
            );
            $stmt->bind_param('sssssissi', $roll_number, $full_name, $email, $phone, $department, $room_id, $admission_date, $status, $id);
            $stmt->execute();
            $stmt->close();

            set_flash('success', "Student {$full_name} updated successfully.");
        } else {
            // Default portal password for newly registered students: student123
            $default_password_hash = password_hash('student123', PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                "INSERT INTO students (roll_number, password_hash, full_name, email, phone, department, room_id, admission_date, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param('ssssssiss', $roll_number, $default_password_hash, $full_name, $email, $phone, $department, $room_id, $admission_date, $status);
            $stmt->execute();
            $stmt->close();

            set_flash('success', "Student {$full_name} registered successfully (Student Portal login: {$roll_number} / student123).");
        }

        // Sync both old and new room statuses
        sync_room_status($conn, $old_room_id);
        sync_room_status($conn, $room_id);

        header('Location: students.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $prev_stmt = $conn->prepare("SELECT room_id FROM students WHERE id = ? LIMIT 1");
            $prev_stmt->bind_param('i', $id);
            $prev_stmt->execute();
            $prev = $prev_stmt->get_result()->fetch_assoc();
            $prev_stmt->close();
            $old_room_id = $prev && $prev['room_id'] ? (int)$prev['room_id'] : null;

            $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            sync_room_status($conn, $old_room_id);
            set_flash('success', 'Student record deleted successfully.');
        }
        header('Location: students.php');
        exit;
    }
}

// ---------------------------------------------------------
// 2. Load Student for Editing (if ?edit=ID)
// ---------------------------------------------------------
$edit_student = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $edit_id);
    $stmt->execute();
    $edit_student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ---------------------------------------------------------
// 3. Fetch Rooms for Dropdown & All Students for Table
// ---------------------------------------------------------
$rooms_dropdown = $conn->query(
    "SELECT r.id, r.room_number, r.room_type, r.capacity, r.status,
            COUNT(CASE WHEN s.status = 'Active' THEN s.id END) AS occupied_beds
     FROM rooms r
     LEFT JOIN students s ON s.room_id = r.id
     GROUP BY r.id
     ORDER BY r.room_number ASC"
);

$students_result = $conn->query(
    "SELECT s.*, r.room_number, r.room_type
     FROM students s
     LEFT JOIN rooms r ON s.room_id = r.id
     ORDER BY s.created_at DESC, s.id DESC"
);

$page_title  = 'Students';
$active_page = 'students';
require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Students &amp; Room Allocation</h1>
    </div>
</div>

<div class="crud-grid">
    <!-- Left Column (35%): Add / Edit Student Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><?php echo $edit_student ? 'Edit Student' : 'Register New Student'; ?></h2>
            <?php if ($edit_student): ?>
                <a href="students.php" class="btn btn-secondary btn-xs">Cancel Edit</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="students.php" data-validate="true" novalidate>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?php echo (int)($edit_student['id'] ?? 0); ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="roll_number">Roll Number</label>
                        <input
                            type="text"
                            id="roll_number"
                            name="roll_number"
                            class="form-control"
                            placeholder="e.g. numl-f24-12345"
                            value="<?php echo e($edit_student['roll_number'] ?? ''); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="admission_date">Admission Date</label>
                        <input
                            type="date"
                            id="admission_date"
                            name="admission_date"
                            class="form-control"
                            value="<?php echo e($edit_student['admission_date'] ?? date('Y-m-d')); ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        class="form-control"
                        placeholder="Student full name"
                        value="<?php echo e($edit_student['full_name'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="student@numl.edu.pk"
                            value="<?php echo e($edit_student['email'] ?? ''); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input
                            type="text"
                            id="phone"
                            name="phone"
                            class="form-control"
                            placeholder="e.g. 0300-1234567"
                            value="<?php echo e($edit_student['phone'] ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="department">Department / Program</label>
                    <input
                        type="text"
                        id="department"
                        name="department"
                        class="form-control"
                        placeholder="e.g. Computer Science"
                        value="<?php echo e($edit_student['department'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="room_id">Allocate Room</label>
                        <select id="room_id" name="room_id" class="form-control">
                            <option value="">-- Unassigned --</option>
                            <?php
                                $selected_room = (int)($edit_student['room_id'] ?? 0);
                                if ($rooms_dropdown):
                                    while ($r = $rooms_dropdown->fetch_assoc()):
                                        $is_current = ($selected_room === (int)$r['id']);
                                        $is_full = ((int)$r['occupied_beds'] >= (int)$r['capacity']) && !$is_current;
                                        $is_maint = ($r['status'] === 'Maintenance') && !$is_current;
                                        $disabled = ($is_full || $is_maint) ? 'disabled' : '';
                                        $label = $r['room_number'] . ' (' . $r['room_type'] . ' — ' . $r['occupied_beds'] . '/' . $r['capacity'] . ')';
                                        if ($r['status'] === 'Maintenance') $label .= ' [Maintenance]';
                                        elseif ($is_full) $label .= ' [Full]';
                            ?>
                                <option value="<?php echo (int)$r['id']; ?>" <?php echo $is_current ? 'selected' : ''; ?> <?php echo $disabled; ?>>
                                    <?php echo e($label); ?>
                                </option>
                            <?php
                                    endwhile;
                                endif;
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status">Resident Status</label>
                        <select id="status" name="status" class="form-control" required>
                            <?php $cur_status = $edit_student['status'] ?? 'Active'; ?>
                            <?php foreach ($allowed_statuses as $st): ?>
                                <option value="<?php echo e($st); ?>" <?php echo $cur_status === $st ? 'selected' : ''; ?>>
                                    <?php echo e($st); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_student ? 'Update Student' : 'Add Student'; ?>
                    </button>
                    <?php if ($edit_student): ?>
                        <a href="students.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column (65%): Searchable Students Table -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Registered Students</h2>
            <div class="table-toolbar">
                <input
                    type="search"
                    class="search-input"
                    placeholder="Search name, roll no, room, dept..."
                    data-search-target="#studentsTable"
                    aria-label="Search students"
                >
            </div>
        </div>

        <div class="filter-pills">
            <button type="button" class="filter-pill active" data-filter-target="#studentsTable" data-filter-value="all">All</button>
            <button type="button" class="filter-pill" data-filter-target="#studentsTable" data-filter-value="Active">Active</button>
            <button type="button" class="filter-pill" data-filter-target="#studentsTable" data-filter-value="Checked Out">Checked Out</button>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="studentsTable">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Department</th>
                        <th>Contact</th>
                        <th>Room</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($students_result && $students_result->num_rows > 0): ?>
                        <?php while ($s = $students_result->fetch_assoc()): ?>
                            <?php $badge_class = ($s['status'] === 'Active') ? 'badge-success' : 'badge-neutral'; ?>
                            <tr data-status="<?php echo e($s['status']); ?>">
                                <td>
                                    <div class="fw-bold"><?php echo e($s['full_name']); ?></div>
                                    <div class="text-muted"><?php echo e($s['roll_number']); ?></div>
                                </td>
                                <td><?php echo e($s['department']); ?></td>
                                <td>
                                    <div><?php echo e($s['phone']); ?></div>
                                    <div class="text-muted"><?php echo e($s['email']); ?></div>
                                </td>
                                <td>
                                    <?php if ($s['room_number']): ?>
                                        <span class="badge badge-info"><?php echo e($s['room_number']); ?></span>
                                        <div class="text-muted"><?php echo e($s['room_type']); ?></div>
                                    <?php else: ?>
                                        <span class="text-muted">Unassigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo e($s['status']); ?></span>
                                </td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="students.php?edit=<?php echo (int)$s['id']; ?>" class="btn btn-secondary btn-xs">Edit</a>
                                        <form method="POST" action="students.php" class="inline-form" data-confirm="Delete student <?php echo e($s['full_name']); ?>? Their complaints will also be removed.">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr class="server-empty-row">
                            <td colspan="6" class="empty-state">No students registered yet. Add a student using the form on the left.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
