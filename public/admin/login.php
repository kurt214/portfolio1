<?php
/**
 * The admin login page has been merged into the unified login page.
 * This file simply redirects there to avoid broken bookmarks.
 */
require_once '../../includes/config.php';
header('Location: ' . BASE_URL . '/public/login.php');
exit;
