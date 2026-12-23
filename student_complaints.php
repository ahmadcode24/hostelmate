<?php
/**
 * HostelMate - Student Portal Page 2: Register & Track Complaints
 *
 * Students can submit complaints about anything regarding the hostel or mess.
 * Submitted complaints immediately appear on the Admin Portal for review/resolution.
 */

require_once 'includes/student_auth.php';
require_once 'config/db.php';

$student_id         = (int)$_SESSION['student_id'];
$allowed_categories = ['Plumbing', 'Electrical', 'Wi-Fi', 'Mess Food', 'Cleaning', 'Furniture', 'Other'];
$allowed_priorities = ['Low', 'Medium', 'High'];

// ---------------------------------------------------------
// 1. Handle New Complaint Submission
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category    = $_POST['category'] ?? 'Other';
    $priority    = $_POST['priority'] ?? 'Medium';
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (
        $title === '' ||
        $description === '' ||
        !in_array($category, $allowed_categories, true) ||
        !in_array($priority, $allowed_priorities, true)
    ) {
        set_flash('error', 'Please fill in all complaint details before submitting.');
        header('Location: student_complaints.php');
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO complaints (student_id, category, title, description, priority, status)
         VALUES (?, ?, ?, ?, ?, 'Pending')"
    );
    $stmt->bind_param('issss', $student_id, $category, $title, $description, $priority);
    $stmt->execute();
    $stmt->close();

    set_flash('success', 'Your complaint has been registered and sent to the Hostel Admin.');
    header('Location: student_complaints.php');
    exit;
}

// ---------------------------------------------------------
// 2. Fetch Only This Student's Submitted Complaints
// ---------------------------------------------------------
$stmt = $conn->prepare(
    "SELECT id, category, title, description, priority, status, admin_remarks, created_at
     FROM complaints
     WHERE student_id = ?
     ORDER BY FIELD(status, 'Pending', 'In Progress', 'Resolved'), created_at DESC"
);
$stmt->bind_param('i', $student_id);
$stmt->execute();
$my_complaints = $stmt->get_result();
$stmt->close();

$page_title  = 'My Complaints';
$active_page = 'complaints';
require_once 'includes/student_header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Hostel &amp; Mess Complaints</h1>
    </div>
</div>

<div class="crud-grid">
    <!-- Left Column (35%): Register New Complaint Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Register a Complaint</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="student_complaints.php" data-validate="true" novalidate>
                <div class="form-row">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category" class="form-control" required>
                            <?php foreach ($allowed_categories as $cat): ?>
                                <option value="<?php echo e($cat); ?>"><?php echo e($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="priority">Priority</label>
                        <select id="priority" name="priority" class="form-control" required>
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="title">Complaint Subject</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        class="form-control"
                        placeholder="e.g. Wi-Fi not working on First Floor"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="description">Details</label>
                    <textarea
                        id="description"
                        name="description"
                        class="form-control"
                        rows="5"
                        placeholder="Describe your hostel or mess issue clearly so the admin can resolve it quickly..."
                        required
                    ></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block">Submit Complaint to Admin</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column (65%): My Submitted Complaints History -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">My Submitted Complaints</h2>
            <div class="table-toolbar">
                <input
                    type="search"
                    class="search-input"
                    placeholder="Search my complaints..."
                    data-search-target="#studentComplaintsTable"
                    aria-label="Search my complaints"
                >
            </div>
        </div>

        <div class="filter-pills">
            <button type="button" class="filter-pill active" data-filter-target="#studentComplaintsTable" data-filter-value="all">All</button>
            <button type="button" class="filter-pill" data-filter-target="#studentComplaintsTable" data-filter-value="Pending">Pending</button>
            <button type="button" class="filter-pill" data-filter-target="#studentComplaintsTable" data-filter-value="In Progress">In Progress</button>
            <button type="button" class="filter-pill" data-filter-target="#studentComplaintsTable" data-filter-value="Resolved">Resolved</button>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="studentComplaintsTable">
                <thead>
                    <tr>
                        <th>Complaint Details</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($my_complaints && $my_complaints->num_rows > 0): ?>
                        <?php while ($c = $my_complaints->fetch_assoc()): ?>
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
                                        <div class="text-muted" style="color: #1D4ED8; margin-top: 4px;">
                                            <strong>Admin Response:</strong> <?php echo e($c['admin_remarks']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?php echo $prio_badge; ?>"><?php echo e($c['priority']); ?></span></td>
                                <td><span class="badge <?php echo $status_badge; ?>"><?php echo e($c['status']); ?></span></td>
                                <td class="text-muted" style="white-space: nowrap;">
                                    <?php echo e(date('d M Y', strtotime($c['created_at']))); ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr class="server-empty-row">
                            <td colspan="4" class="empty-state">You have not registered any complaints yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
