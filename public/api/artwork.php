<?php
header('Content-Type: application/json');
require_once '../../includes/config.php';

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'No ID provided']);
    exit;
}

$id = (int)$_GET['id'];

try {
    $stmt = $pdo->prepare("SELECT id, title, description, category, tags, views, likes FROM portfolios WHERE id = ? AND published = 1");
    $stmt->execute([$id]);
    $artwork = $stmt->fetch();
    
    if ($artwork) {
        // Increment views
        $updateStmt = $pdo->prepare("UPDATE portfolios SET views = views + 1 WHERE id = ?");
        $updateStmt->execute([$id]);
        
        echo json_encode($artwork);
    } else {
        echo json_encode(['error' => 'Artwork not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error']);
}
?>