<?php
header('Content-Type: application/json');

require_once '../../../includes/config.php';
require_once '../../../includes/admin_auth.php';

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'No ID provided']);
    exit;
}

$id = (int)$_GET['id'];

try {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               u.username as client_name, 
               u.email as client_email,
               r.referral_code as referral_code
        FROM commissions c 
        LEFT JOIN users u ON c.client_id = u.id 
        LEFT JOIN referrals r ON c.client_id = r.referred_id
        WHERE c.id = ?
    ");
    $stmt->execute([$id]);
    $commission = $stmt->fetch();
    
    if ($commission) {
        if ($commission['reference_images']) {
            $commission['reference_images'] = json_decode($commission['reference_images'], true) ?: [];
        } else {
            $commission['reference_images'] = [];
        }
        
        echo json_encode(['success' => true, 'commission' => $commission]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Commission not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>