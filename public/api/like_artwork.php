<?php
header('Content-Type: application/json');
require_once '../../includes/config.php';

// Auto-create artwork_likes table if it doesn't exist yet
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS artwork_likes (
        id INT PRIMARY KEY AUTO_INCREMENT,
        artwork_id INT NOT NULL,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uk_like (artwork_id, user_id),
        FOREIGN KEY (artwork_id) REFERENCES portfolios(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id)   REFERENCES users(id)      ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (PDOException $e) { /* ignore */ }

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Login required']);
    exit;
}

$artwork_id = (int)($_POST['artwork_id'] ?? 0);
$user_id    = (int)$_SESSION['user_id'];

if (!$artwork_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid artwork']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id FROM artwork_likes WHERE artwork_id = ? AND user_id = ?");
    $stmt->execute([$artwork_id, $user_id]);

    if ($stmt->fetch()) {
        // Unlike
        $pdo->prepare("DELETE FROM artwork_likes WHERE artwork_id = ? AND user_id = ?")->execute([$artwork_id, $user_id]);
        $pdo->prepare("UPDATE portfolios SET likes = GREATEST(0, likes - 1) WHERE id = ?")->execute([$artwork_id]);
        $liked = false;
    } else {
        // Like
        $pdo->prepare("INSERT INTO artwork_likes (artwork_id, user_id) VALUES (?, ?)")->execute([$artwork_id, $user_id]);
        $pdo->prepare("UPDATE portfolios SET likes = likes + 1 WHERE id = ?")->execute([$artwork_id]);
        $liked = true;
    }

    $stmt = $pdo->prepare("SELECT likes FROM portfolios WHERE id = ?");
    $stmt->execute([$artwork_id]);
    $row = $stmt->fetch();
    $likes = $row ? (int)$row['likes'] : 0;

    echo json_encode(['success' => true, 'liked' => $liked, 'likes' => $likes]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
