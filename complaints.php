<?php
/**
 * HostelMate - Admin Student Complaints Inbox
 *
 * Displays complaints registered by students from the Student Portal.
 * Allows Admin to update complaint status, add remarks, mark Resolved, or delete.
 */

require_once 'includes/auth_check.php';
require_once 'config/db.php';

$allowed_statuses = ['Pending', 'In Progress', 'Resolved'];

// ---------------------------------------------------------
// 1. Handle Admin Actions (Update Status / Quick Resolve / Delete)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_complaint') {
        $id            = (int)($_POST['id'] ?? 0);
        $status        = $_POST['status'] ?? 'Pending';
        $admin_remarks = trim($_POST['admin_remarks'] ?? '');

        if ($id <= 0 || !in_array($status, $allowed_statuses, true)) {
            set_flash('error', 'Invalid complaint update request.');
            header('Location: complaints.php');
            exit;
        }

        $remarks_val = ($admin_remarks !== '') ? $admin_remarks : null;
        $stmt = $conn->prepare("UPDATE complaints SET status = ?, admin_remarks = ? WHERE id = ?");
        $stmt->bind_param('ssi', $status, $remarks_val, $id);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Complaint status and remarks updated.');
        header('Location: complaints.php');
        exit;
    }

    if ($action === 'resolve') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE complaints SET status = 'Resolved' WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Complaint marked as Resolved.');
        }
        header('Location: complaints.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM complaints WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Complaint deleted.');
        }
        header('Location: complaints.php');
        exit;
    }
}

// ---------------------------------------------------------
// 2. Load Selected Complaint for Review/Response (if ?review=ID)
// ---------------------------------------------------------
$review_complaint = null;
if (isset($_GET['review'])) {
    $review_id = (int)$_GET['review'];
    $stmt = $conn->prepare(
        "SELECT c.*, s.full_name AS student_name, s.roll_number, r.room_number
         FROM complaints c
         INNER JOIN students s ON c.student_id = s.id
         LEFT JOIN rooms r ON s.room_id = r.id
         WHERE c.id = ? LIMIT 1"
    );
    $stmt->bind_param('i', $review_id);
    $stmt->execute();
    $review_complaint = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ---------------------------------------------------------
// 3. Fetch All Student Complaints
// ---------------------------------------------------------
$complaints_result = $conn->query(
    "SELECT c.*, s.full_name AS student_name, s.roll_number, r.room_number
     FROM complaints c
     INNER JOIN students s ON c.student_id = s.id
     LEFT JOIN rooms r ON s.room_id = r.id
     ORDER BY FIELD(c.status, 'Pending', 'In Progress', 'Resolved'), c.created_at DESC"
);

$page_title  = 'Student Complaints';
$active_page = 'complaints';
require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Student Complaints</h1>
    </div>
</div>

<div class="crud-grid">
    <!-- Left Column (35%): Review & Respond Panel -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><?php echo $review_complaint ? 'Respond to Complaint' : 'Complaint Review'; ?></h2>
            <?php if ($review_complaint): ?>
                <a href="complaints.php" class="btn btn-secondary btn-xs">Clear</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if ($review_complaint): ?>
                <div class="menu-meal" style="margin-bottom: 14px;">
                    <div class="menu-meal-label"><?php echo e($review_complaint['category']); ?> &bull; <?php echo e($review_complaint['priority']); ?> Priority</div>
                    <div class="fw-bold" style="margin-bottom: 4px;"><?php echo e($review_complaint['title']); ?></div>
                    <div class="text-muted" style="margin-bottom: 6px;"><?php echo e($review_complaint['description']); ?></div>
                    <div class="text-muted">
                        <strong>Student:</strong> <?php echo e($review_complaint['student_name']); ?> (<?php echo e($review_complaint['roll_number']); ?>)
                        <?php if ($review_complaint['room_number']): ?>
                            &bull; Room <?php echo e($review_complaint['room_number']); ?>
                        <?php endif; ?>
                    </div>
                </div>

                <form method="POST" action="complaints.php" data-validate="true" novalidate>
                    <input type="hidden" name="action" value="update_complaint">
                    <input type="hidden" name="id" value="<?php echo (int)$review_complaint['id']; ?>">

                    <div class="form-group">
                        <label for="status">Update Status</label>
                        <select id="status" name="status" class="form-control" required>
                            <?php foreach ($allowed_statuses as $st): ?>
                                <option value="<?php echo e($st); ?>" <?php echo $review_complaint['status'] === $st ? 'selected' : ''; ?>>
                                    <?php echo e($st); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="admin_remarks">Admin Remarks (Visible to Student)</label>
                        <textarea
                            id="admin_remarks"
                            name="admin_remarks"
                            class="form-control"
                            rows="4"
                            placeholder="e.g. Electrician assigned to inspect Room G15 tomorrow morning."
                        ><?php echo e($review_complaint['admin_remarks'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save Response</button>
                        <a href="complaints.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            <?php else: ?>
                <p class="text-muted" style="margin-top: 0;">
                    Click <strong>Respond</strong> on any complaint in the table to update its status or leave remarks for the student, or click <strong>Resolve</strong> for one-click completion.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column (65%): All Student Complaints Table -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Incoming Student Complaints</h2>
            <div class="table-toolbar">
                <input
                    type="search"
                    class="search-input"
                    placeholder="Search title, category, student, room..."
                    data-search-target="#complaintsTable"
                    aria-label="Search complaints"
                >
            </div>
        </div>

        <div class="filter-pills">
            <button type="button" class="filter-pill active" data-filter-target="#complaintsTable" data-filter-value="all">All</button>
            <button type="button" class="filter-pill" data-filter-target="#complaintsTable" data-filter-value="Pending">Pending</button>
            <button type="button" class="filter-pill" data-filter-target="#complaintsTable" data-filter-value="In Progress">In Progress</button>
            <button type="button" class="filter-pill" data-filter-target="#complaintsTable" data-filter-value="Resolved">Resolved</button>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="complaintsTable">
                <thead>
                    <tr>
                        <th>Complaint</th>
                        <th>Student</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($complaints_result && $complaints_result->num_rows > 0): ?>
                        <?php while ($c = $complaints_result->fetch_assoc()): ?>
                            <?php
                                $status_badge = 'badge-warning';
                                if ($c['status'] === 'Resolved') $status_badge = 'badge-success';
                                elseif ($c['status'] === 'In Progress') $status_badge = 'badge-info';

                                $prio_badge = 'badge-neutral';
                                if ($c['priority'] === 'High') $prio_badge = 'badge-danger';
                                elseif ($c['priority'] === 'Medium') $prio_badge = 'badge-warning';
                            ?>
                            <tr data-status="<?php echo e($c['status']); ?>">
                                <td>
                                    <div class="fw-bold"><?php echo e($c['title']); ?></div>
                                    <div class="text-muted"><?php echo e($c['category']); ?> &bull; <?php echo e($c['description']); ?></div>
                                    <?php if (!empty($c['admin_remarks'])): ?>
                                        <div class="text-muted" style="color: #1D4ED8; margin-top: 3px;">
                                            <strong>Remarks:</strong> <?php echo e($c['admin_remarks']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><?php echo e($c['student_name']); ?></div>
                                    <div class="text-muted">
                                        <?php echo e($c['roll_number']); ?>
                                        <?php if ($c['room_number']): ?>
                                            &bull; Room <?php echo e($c['room_number']); ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><span class="badge <?php echo $prio_badge; ?>"><?php echo e($c['priority']); ?></span></td>
                                <td><span class="badge <?php echo $status_badge; ?>"><?php echo e($c['status']); ?></span></td>
                                <td>
                                    <div class="actions-cell">
                                        <?php if ($c['status'] !== 'Resolved'): ?>
                                            <form method="POST" action="complaints.php" class="inline-form">
                                                <input type="hidden" name="action" value="resolve">
                                                <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                                <button type="submit" class="btn btn-success btn-xs">Resolve</button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="complaints.php?review=<?php echo (int)$c['id']; ?>" class="btn btn-secondary btn-xs">Respond</a>
                                        <form method="POST" action="complaints.php" class="inline-form" data-confirm="Delete complaint '<?php echo e($c['title']); ?>'?">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr class="server-empty-row">
                            <td colspan="5" class="empty-state">No complaints submitted by students yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
