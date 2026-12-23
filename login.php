<?php
/**
 * HostelMate - Dual-Role Login Page (Admin & Student)
 *
 * - Admin logs in with username & password -> redirects to dashboard.php
 * - Student logs in with roll number (e.g. numl-f24-12345) & password -> redirects to student_dashboard.php
 */

session_start();

// Redirect if already logged in
if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}
if (!empty($_SESSION['student_id'])) {
    header('Location: student_dashboard.php');
    exit;
}

require_once 'config/db.php';

$error_message = '';
$info_message  = isset($_GET['logged_out']) ? 'You have been logged out successfully.' : '';
$role          = ($_POST['role'] ?? $_GET['role'] ?? 'student') === 'admin' ? 'admin' : 'student';
$identifier    = '';

/**
 * Helper to verify password (supports bcrypt/Argon2 and upgrades portable SQL SHA-256 seed).
 */
function verify_and_upgrade_password(mysqli $conn, string $table, int $id, string $password, string $stored_hash): bool
{
    if (str_starts_with($stored_hash, '$2y$') || str_starts_with($stored_hash, '$2b$') || str_starts_with($stored_hash, '$argon2')) {
        return password_verify($password, $stored_hash);
    }
    if (hash_equals($stored_hash, hash('sha256', $password))) {
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE {$table} SET password_hash = ? WHERE id = ?");
        $upd->bind_param('si', $new_hash, $id);
        $upd->execute();
        $upd->close();
        return true;
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role       = ($_POST['role'] ?? 'student') === 'admin' ? 'admin' : 'student';
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error_message = 'Please enter both your login ID and password.';
    } elseif ($role === 'admin') {
        $stmt = $conn->prepare("SELECT id, username, password_hash, full_name FROM admins WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $identifier);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && verify_and_upgrade_password($conn, 'admins', (int)$admin['id'], $password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['role']           = 'admin';
            $_SESSION['admin_id']       = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_name']     = $admin['full_name'];

            set_flash('success', 'Welcome back, ' . $admin['full_name'] . '!');
            header('Location: dashboard.php');
            exit;
        } else {
            $error_message = 'Invalid admin username or password.';
        }
    } else {
        // Student Login using Roll Number (case-insensitive via strtolower)
        $roll_lower = strtolower($identifier);
        $stmt = $conn->prepare("SELECT id, roll_number, password_hash, full_name, status FROM students WHERE LOWER(roll_number) = ? LIMIT 1");
        $stmt->bind_param('s', $roll_lower);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($student && verify_and_upgrade_password($conn, 'students', (int)$student['id'], $password, $student['password_hash'])) {
            if ($student['status'] !== 'Active') {
                $error_message = 'Your hostel account is marked as Checked Out. Please contact the Hostel Warden.';
            } else {
                session_regenerate_id(true);
                $_SESSION['role']         = 'student';
                $_SESSION['student_id']   = (int)$student['id'];
                $_SESSION['student_roll'] = $student['roll_number'];
                $_SESSION['student_name'] = $student['full_name'];

                set_flash('success', 'Welcome, ' . $student['full_name'] . '!');
                header('Location: student_dashboard.php');
                exit;
            }
        } else {
            $error_message = 'Invalid student roll number or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — HostelMate</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="login-page">
        <div class="login-card">
            <div class="login-header">
                <div class="brand">
                    <span class="brand-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 10.5L12 3l9 7.5"></path>
                            <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"></path>
                            <path d="M9 21v-6h6v6"></path>
                        </svg>
                    </span>
                    <span>HostelMate</span>
                </div>
                <p>Hostel &amp; Mess Management System</p>
            </div>

            <!-- Role Switcher Tabs -->
            <div class="role-tabs" role="tablist">
                <a href="login.php?role=student" class="role-tab <?php echo $role === 'student' ? 'active' : ''; ?>">Student Login</a>
                <a href="login.php?role=admin" class="role-tab <?php echo $role === 'admin' ? 'active' : ''; ?>">Admin Login</a>
            </div>

            <?php if ($error_message !== ''): ?>
                <div class="alert alert-error" role="alert">
                    <span><?php echo e($error_message); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($info_message !== ''): ?>
                <div class="alert alert-success" role="alert">
                    <span><?php echo e($info_message); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php?role=<?php echo e($role); ?>" data-validate="true" novalidate>
                <input type="hidden" name="role" value="<?php echo e($role); ?>">

                <div class="form-group">
                    <label for="identifier">
                        <?php echo $role === 'admin' ? 'Admin Username' : 'Student Roll Number'; ?>
                    </label>
                    <input
                        type="text"
                        id="identifier"
                        name="identifier"
                        class="form-control"
                        value="<?php echo e($identifier); ?>"
                        placeholder="<?php echo $role === 'admin' ? 'Enter admin username' : 'e.g. numl-f24-12345'; ?>"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block">
                        <?php echo $role === 'admin' ? 'Sign In as Admin' : 'Sign In as Student'; ?>
                    </button>
                </div>
            </form>

            <div class="demo-box">
                <?php if ($role === 'admin'): ?>
                    <strong>Admin Demo Login:</strong><br>
                    Username: <code>admin</code> &nbsp;|&nbsp; Password: <code>admin123</code>
                <?php else: ?>
                    <strong>Student Demo Login:</strong><br>
                    Roll No: <code>numl-f24-12345</code> &nbsp;|&nbsp; Password: <code>student123</code>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>
