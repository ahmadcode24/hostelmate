<?php
/**
 * HostelMate - Student Portal Page 3: Notice Board (Read-Only)
 *
 * Displays all hostel announcements posted by the Admin.
 * Strictly read-only (students cannot add, edit, or delete notices).
 */

require_once 'includes/student_auth.php';
require_once 'config/db.php';

$notices_result = $conn->query(
    "SELECT id, title, category, content, posted_by, created_at
     FROM notices
     ORDER BY created_at DESC, id DESC"
);

$page_title  = 'Notice Board';
$active_page = 'notices';
require_once 'includes/student_header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Hostel Notice Board</h1>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Announcements</h2>
    </div>

    <div class="filter-pills">
        <button type="button" class="filter-pill active" data-filter-target="#studentNoticesTable" data-filter-value="all">All</button>
        <button type="button" class="filter-pill" data-filter-target="#studentNoticesTable" data-filter-value="General">General</button>
        <button type="button" class="filter-pill" data-filter-target="#studentNoticesTable" data-filter-value="Mess">Mess</button>
        <button type="button" class="filter-pill" data-filter-target="#studentNoticesTable" data-filter-value="Hostel Rules">Hostel Rules</button>
        <button type="button" class="filter-pill" data-filter-target="#studentNoticesTable" data-filter-value="Urgent">Urgent</button>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="studentNoticesTable">
            <thead>
                <tr>
                    <th>Announcement</th>
                    <th>Category</th>
                    <th>Posted By</th>
                    <th>Date</th>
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
                                <div class="fw-bold" style="font-size: 14.5px; margin-bottom: 4px;"><?php echo e($n['title']); ?></div>
                                <div style="color: #334155;"><?php echo e($n['content']); ?></div>
                            </td>
                            <td><span class="badge <?php echo $badge_class; ?>"><?php echo e($n['category']); ?></span></td>
                            <td class="text-muted" style="white-space: nowrap;"><?php echo e($n['posted_by']); ?></td>
                            <td class="text-muted" style="white-space: nowrap;">
                                <?php echo e(date('d M Y', strtotime($n['created_at']))); ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr class="server-empty-row">
                        <td colspan="4" class="empty-state">No notices have been posted yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
