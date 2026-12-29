<?php
header('Content-Type: application/json');
require_once '../../includes/config.php';

// Normalize stored image URLs for the current host layout so the
// homepage slideshow does not render broken images after a move.
function normalize_art_url($url) {
    if (!$url) return '';
    $url = str_replace('\\', '/', $url);
    if (strpos($url, BASE_URL . '/assets/') === 0) return $url;
    return preg_replace('#^(/porfolio1)?/?(assets/.*)$#', BASE_URL . '/$2', $url);
}

try {
    $stmt = $pdo->query("SELECT id, title, image_url, likes FROM portfolios WHERE published = 1 AND image_url != '' ORDER BY created_at DESC");
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['image_url'] = normalize_art_url($r['image_url']);
    }
    echo json_encode(['success' => true, 'artworks' => $rows]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'artworks' => []]);
}
