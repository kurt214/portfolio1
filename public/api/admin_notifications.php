<?php
header('Content-Type: application/json');
require_once '../../includes/config.php';
require_once '../../includes/notify.php';

// Only admins may call this endpoint
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'count' => 0, 'notifications' => []]);
    exit;
}

_ensure_notif_tables($pdo);

$action = $_POST['action'] ?? $_GET['action'] ?? 'fetch';

// Mark a single notification as read
if ($action === 'mark_read' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    try {
        $pdo->prepare("UPDATE admin_notifications SET is_read = 1 WHERE id = ?")
            ->execute([$id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false]);
    }
    exit;
}

// Mark all as read
if ($action === 'mark_all_read') {
    try {
        $pdo->exec("UPDATE admin_notifications SET is_read = 1");
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false]);
    }
    exit;
}

// Fetch latest 30 notifications
try {
    $rows = $pdo->query(
        "SELECT an.*, u.username as source_username
         FROM admin_notifications an
         LEFT JOIN users u ON an.source_user_id = u.id
         ORDER BY an.created_at DESC
         LIMIT 30"
    )->fetchAll();

    $unread = 0;
    foreach ($rows as &$r) {
        if (!$r['is_read']) $unread++;
        $r['time_ago'] = _time_ago($r['created_at']);
    }

    echo json_encode(['success' => true, 'count' => $unread, 'notifications' => $rows]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'count' => 0, 'notifications' => []]);
}

function _time_ago(string $dt): string {
    $diff = time() - strtotime($dt);
    if ($diff < 60)    return 'just now';
    if ($diff < 3600)  return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return floor($diff / 86400) . 'd ago';
}
