<?php
/**
 * Admin authentication guard.
 * Include this at the top of every admin page INSTEAD of the old
 * session_name('admin_session') / admin_logged_in check.
 *
 * Uses the unified client session started by config.php.
 * Requires the including file to have already called:
 *   require_once 'path/to/includes/config.php';
 */
if (!isset($pdo)) {
    // Fallback: resolve config from any include depth
    $cfg = dirname(__DIR__) . '/includes/config.php';
    if (file_exists($cfg)) require_once $cfg;
}

// Must be logged in AND have admin role
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    // Preserve the intended URL so we can redirect back after login (optional)
    $_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'] ?? '';
    header('Location: ' . BASE_URL . '/public/login.php');
    exit;
}

// Make admin username available to all admin pages
$admin_username = $_SESSION['username'] ?? 'Admin';
