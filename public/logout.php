<?php
require_once '../includes/config.php';

// Determine where to send the user after logout
$role = $_SESSION['user_role'] ?? '';

// Wipe everything and destroy the session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
              $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

// Admin goes back to the unified login; clients go to the home page
header('Location: ' . BASE_URL . '/public/login.php');
exit;
