<?php
/**
 * HostelMate - Admin Notice Board Management (CRUD)
 *
 * Allows administrators to post, edit, and delete hostel announcements.
 * All published notices are immediately visible (read-only) to students.
 */

require_once 'includes/auth_check.php';
require_once 'config/db.php';

$allowed_categories = ['General', 'Mess', 'Hostel Rules', 'Urgent'];

// ---------------------------------------------------------
// 1. Handle Form Submissions (Create / Update / Delete)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id        = (int)($_POST['id'] ?? 0);
        $title     = trim($_POST['title'] ?? '');
        $category  = $_POST['category'] ?? 'General';
        $content   = trim($_POST['content'] ?? '');
        $posted_by = $_SESSION['admin_name'] ?? 'Hostel Warden';

        if ($title === '' || $content === '' || !in_array($category, $allowed_categories, true)) {
            set_flash('error', 'Please enter a valid notice title, category, and message.');
            header('Location: notices.php' . ($id > 0 ? '?edit=' . $id : ''));
            exit;
        }

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE notices SET title = ?, category = ?, content = ? WHERE id = ?");
            $stmt->bind_param('sssi', $title, $category, $content, $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Notice updated successfully.');
        } else {
            $stmt = $conn->prepare("INSERT INTO notices (title, category, content, posted_by) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $title, $category, $content, $posted_by);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Notice published to the Student Notice Board.');
        }

        header('Location: notices.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM notices WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Notice deleted.');
        }
        header('Location: notices.php');
        exit;
    }
}

// ---------------------------------------------------------
// 2. Load Notice for Editing (if ?edit=ID)
// ---------------------------------------------------------
$edit_notice = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM notices WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $edit_id);
    $stmt->execute();
    $edit_notice = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ---------------------------------------------------------
// 3. Fetch All Notices (Newest First)
// ---------------------------------------------------------
$notices_result = $conn->query("SELECT * FROM notices ORDER BY created_at DESC, id DESC");

$page_title  = 'Notice Board';
$active_page = 'notices';
require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Notice Board Management</h1>
    </div>
</div>

<div class="crud-grid">
    <!-- Left Column (35%): Post / Edit Notice Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><?php echo $edit_notice ? 'Edit Notice' : 'Post New Notice'; ?></h2>
            <?php if ($edit_notice): ?>
                <a href="notices.php" class="btn btn-secondary btn-xs">Cancel Edit</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="notices.php" data-validate="true" novalidate>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?php echo (int)($edit_notice['id'] ?? 0); ?>">

                <div class="form-group">
                    <label for="title">Notice Title</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        class="form-control"
                        placeholder="e.g. Hostel Gate Closing Timings"
                        value="<?php echo e($edit_notice['title'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" class="form-control" required>
                        <?php $cur_cat = $edit_notice['category'] ?? 'General'; ?>
                        <?php foreach ($allowed_categories as $cat): ?>
                            <option value="<?php echo e($cat); ?>" <?php echo $cur_cat === $cat ? 'selected' : ''; ?>>
                                <?php echo e($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="content">Announcement Details</label>
                    <textarea
                        id="content"
                        name="content"
                        class="form-control"
                        rows="5"
                        placeholder="Write the full announcement for hostel students..."
                        required
                    ><?php echo e($edit_notice['content'] ?? ''); ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_notice ? 'Update Notice' : 'Publish Notice'; ?>
                    </button>
                    <?php if ($edit_notice): ?>
                        <a href="notices.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column (65%): Published Notices Table -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Published Notices</h2>
        </div>

        <div class="filter-pills">
            <button type="button" class="filter-pill active" data-filter-target="#noticesTable" data-filter-value="all">All</button>
            <button type="button" class="filter-pill" data-filter-target="#noticesTable" data-filter-value="General">General</button>
            <button type="button" class="filter-pill" data-filter-target="#noticesTable" data-filter-value="Mess">Mess</button>
            <button type="button" class="filter-pill" data-filter-target="#noticesTable" data-filter-value="Hostel Rules">Hostel Rules</button>
            <button type="button" class="filter-pill" data-filter-target="#noticesTable" data-filter-value="Urgent">Urgent</button>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="noticesTable">
                <thead>
                    <tr>
                        <th>Announcement</th>
                        <th>Category</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($notices_result && $notices_result->num_rows > 0): ?>
                        <?php while ($n = $notices_result->fetch_assoc()): ?>
                            <?php
                                $badge_class = 'badge-info';
                                if ($n['category'] === 'Urgent') $badge_class = 'badge-danger';
                                elseif ($n['category'] === 'Mess') $badge_class = 'badge-success';
                                elseif ($n['category'] === 'Hostel Rules') $badge_class = 'badge-warning';
                            ?>
                            <tr data-status="<?php echo e($n['category']); ?>">
                                <td>
                                    <div class="fw-bold"><?php echo e($n['title']); ?></div>
                                    <div class="text-muted"><?php echo e($n['content']); ?></div>
                                </td>
                                <td><span class="badge <?php echo $badge_class; ?>"><?php echo e($n['category']); ?></span></td>
                                <td class="text-muted" style="white-space: nowrap;">
                                    <?php echo e(date('d M Y', strtotime($n['created_at']))); ?>
                                </td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="notices.php?edit=<?php echo (int)$n['id']; ?>" class="btn btn-secondary btn-xs">Edit</a>
                                        <form method="POST" action="notices.php" class="inline-form" data-confirm="Delete notice '<?php echo e($n['title']); ?>'?">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$n['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr class="server-empty-row">
                            <td colspan="4" class="empty-state">No notices published yet. Post one using the form on the left.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
