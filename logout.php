<?php
/**
 * HostelMate - Logout Handler
 *
 * Clears all session data, removes the session cookie, and redirects to login.php.
 */

session_start();

// Unset all session variables
$_SESSION = [];

// Delete the session cookie if cookies are used
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: login.php?logged_out=1');
exit;
