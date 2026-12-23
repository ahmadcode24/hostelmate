<?php
/**
 * HostelMate - Database Configuration & Common Helpers
 *
 * Uses procedural MySQLi to connect to the local XAMPP MySQL/MariaDB server.
 * Also provides small helper functions for safe output escaping, flash alerts,
 * room floor formatting, and automatic room occupancy syncing.
 */

// ---------------------------------------------------------
// 1. Database Connection Settings (Default XAMPP values)
// ---------------------------------------------------------
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';           // Default XAMPP MySQL password is empty
$db_name = 'hostelmate'; // Must match the database name in database.sql

mysqli_report(MYSQLI_REPORT_OFF);

$conn = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    http_response_code(500);
    die(
        '<div style="font-family: sans-serif; max-width: 600px; margin: 60px auto; padding: 24px; border: 1px solid #fecaca; background: #fef2f2; color: #991b1b; border-radius: 8px;">'
        . '<h2 style="margin-top: 0;">Database Connection Failed</h2>'
        . '<p>Could not connect to the <strong>hostelmate</strong> MySQL database.</p>'
        . '<p><strong>Error:</strong> ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8') . '</p>'
        . '<ol>'
        . '<li>Open XAMPP Control Panel and make sure <strong>MySQL</strong> is started.</li>'
        . '<li>Open <a href="http://localhost/phpmyadmin" target="_blank">phpMyAdmin</a> and import <code>database.sql</code>.</li>'
        . '<li>Check the credentials inside <code>config/db.php</code>.</li>'
        . '</ol>'
        . '</div>'
    );
}

mysqli_set_charset($conn, 'utf8mb4');

// ---------------------------------------------------------
// 2. Common Helper Functions
// ---------------------------------------------------------

/**
 * Safely escape any text before outputting into HTML (prevents XSS).
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Store a one-time flash message in the session (used with Post-Redirect-Get).
 */
function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message, if any.
 */
function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Return a readable floor label from a room number (G = Ground, F = First, S = Second).
 */
function get_floor_label(?string $room_number): string
{
    if (empty($room_number)) {
        return 'Unassigned';
    }
    $prefix = strtoupper(substr(trim($room_number), 0, 1));
    if ($prefix === 'G') return 'Ground Floor';
    if ($prefix === 'F') return 'First Floor';
    if ($prefix === 'S') return 'Second Floor';
    return 'Hostel Block';
}

/**
 * Automatically keep a room's status ('Available' vs 'Full') in sync
 * with the number of Active students assigned to it.
 * Rooms marked 'Maintenance' are left untouched.
 */
function sync_room_status(mysqli $conn, ?int $room_id): void
{
    if (empty($room_id)) {
        return;
    }

    $stmt = $conn->prepare("SELECT capacity, status FROM rooms WHERE id = ?");
    $stmt->bind_param('i', $room_id);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$room || $room['status'] === 'Maintenance') {
        return;
    }

    $count_stmt = $conn->prepare("SELECT COUNT(*) AS occupied FROM students WHERE room_id = ? AND status = 'Active'");
    $count_stmt->bind_param('i', $room_id);
    $count_stmt->execute();
    $occupied = (int)$count_stmt->get_result()->fetch_assoc()['occupied'];
    $count_stmt->close();

    $new_status = ($occupied >= (int)$room['capacity']) ? 'Full' : 'Available';

    if ($new_status !== $room['status']) {
        $upd = $conn->prepare("UPDATE rooms SET status = ? WHERE id = ?");
        $upd->bind_param('si', $new_status, $room_id);
        $upd->execute();
        $upd->close();
    }
}
