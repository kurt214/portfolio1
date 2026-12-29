<?php
header('Content-Type: application/json');
require_once '../../includes/config.php';

// Auto-create table if missing
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id         INT PRIMARY KEY AUTO_INCREMENT,
        user_id    INT NOT NULL,
        type       VARCHAR(50) NOT NULL,
        title      VARCHAR(200) NOT NULL,
        message    TEXT NOT NULL,
        is_read    TINYINT(1) DEFAULT 0,
        link       VARCHAR(500) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_notif_user (user_id),
        INDEX idx_notif_read (is_read)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (PDOException $e) {}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'count' => 0, 'notifications' => []]);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$action  = $_POST['action'] ?? $_GET['action'] ?? 'fetch';

// Mark single notification as read
if ($action === 'mark_read' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?")
        ->execute([$id, $user_id]);
    echo json_encode(['success' => true]);
    exit;
}

// Mark all as read
if ($action === 'mark_all_read') {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")
        ->execute([$user_id]);
    echo json_encode(['success' => true]);
    exit;
}

// Fetch latest 20 notifications
try {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
    $stmt->execute([$user_id]);
    $rows = $stmt->fetchAll();

    $unread = 0;
    foreach ($rows as &$r) {
        if (!$r['is_read']) $unread++;
        $r['time_ago'] = timeAgo($r['created_at']);
    }

    echo json_encode(['success' => true, 'count' => $unread, 'notifications' => $rows]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'count' => 0, 'notifications' => []]);
}

function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff/60) . 'm ago';
    if ($diff < 86400)  return floor($diff/3600) . 'h ago';
    return floor($diff/86400) . 'd ago';
}
