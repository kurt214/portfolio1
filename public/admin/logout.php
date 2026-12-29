<?php
/**
 * Admin logout — now delegates to the unified logout page.
 */
require_once '../../includes/config.php';
header('Location: ' . BASE_URL . '/public/logout.php');
exit;
