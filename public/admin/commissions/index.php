<?php
require_once '../../../includes/config.php';
require_once '../../../includes/admin_auth.php';
require_once '../../../includes/notify.php';

// Handle status update
if (isset($_POST['update_status']) && isset($_POST['commission_id']) && isset($_POST['status'])) {
    $commission_id = (int)$_POST['commission_id'];
    $status = sanitize($_POST['status']);
    
    $valid_statuses = ['pending', 'accepted', 'in_progress', 'revision', 'completed', 'delivered', 'cancelled'];
    if (in_array($status, $valid_statuses)) {
        $stmt = $pdo->prepare("UPDATE commissions SET status = ? WHERE id = ?");
        $stmt->execute([$status, $commission_id]);
        $message = "Commission status updated to " . ucwords(str_replace('_', ' ', $status));

        // ── Fire client notification + update admin notification ──────────────
        try {
            $cstmt = $pdo->prepare("SELECT client_id, order_number FROM commissions WHERE id = ?");
            $cstmt->execute([$commission_id]);
            $comm = $cstmt->fetch();

            if ($comm) {
                // Client-facing notifications
                $client_notif_map = [
                    'accepted'    => ['🎉 Commission Accepted!',   'Your commission ' . $comm['order_number'] . ' has been accepted. Check your Discord for next steps.'],
                    'in_progress' => ['🎨 Work Has Begun!',         'Your commission ' . $comm['order_number'] . ' is now in progress. Stay tuned!'],
                    'revision'    => ['✏️ Revision Requested',       'A revision has been noted for your commission ' . $comm['order_number'] . '.'],
                    'completed'   => ['✅ Commission Completed!',   'Your commission ' . $comm['order_number'] . ' is completed. Check Discord for delivery details.'],
                    'delivered'   => ['📦 Artwork Delivered!',       'Your commission ' . $comm['order_number'] . ' has been delivered. Thank you!'],
                    'cancelled'   => ['❌ Commission Cancelled',     'Your commission ' . $comm['order_number'] . ' has been cancelled. Contact us on Discord if you have questions.'],
                    'pending'     => ['⏳ Commission Pending',       'Your commission ' . $comm['order_number'] . ' has been reset to pending.'],
                ];
                if (isset($client_notif_map[$status])) {
                    [$ctitle, $cmsg] = $client_notif_map[$status];
                    notify_client($pdo, $comm['client_id'], 'commission_' . $status,
                                  $ctitle, $cmsg, 'commissions.php');
                }

                // Admin notification: mark the commission's admin alert as read
                // (admin acted on it, so clear the pending alert for this commission)
                try {
                    $pdo->prepare("UPDATE admin_notifications SET is_read = 1
                                   WHERE ref_type = 'commission' AND ref_id = ?")
                        ->execute([$commission_id]);
                } catch (PDOException $e) { /* non-fatal */ }
            }
        } catch (PDOException $e) { error_log('Commission notification failed: ' . $e->getMessage()); }
    }
}

// Get all commissions with client info and referral data
$stmt = $pdo->query("
    SELECT c.*, 
           u.username as client_name, 
           u.email as client_email,
           r.referral_code as used_referral_code,
           (SELECT COALESCE(SUM(c2.price_estimate), 0) FROM commissions c2 WHERE c2.client_id = c.client_id AND c2.status NOT IN ('cancelled')) as client_total_spent
    FROM commissions c 
    LEFT JOIN users u ON c.client_id = u.id 
    LEFT JOIN referrals r ON c.client_id = r.referred_id
    ORDER BY c.created_at DESC
");
$commissions = $stmt->fetchAll();

$total_commissions = count($commissions);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../../assets/images/Icon.png">
    <title>Commissions - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; }
        .admin-content { margin-left: 250px; padding: 20px; min-height: 100vh; }
        .admin-card { background: #111111; border: 1px solid rgba(0, 212, 170, 0.1); border-radius: 12px; padding: 20px; }
        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: #9ca3af;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            text-decoration: none;
        }
        .sidebar-link:hover { background: rgba(0, 212, 170, 0.05); color: #00d4aa; }
        .sidebar-link.active { background: rgba(0, 212, 170, 0.1); color: #00d4aa; border-left-color: #00d4aa; }
        .admin-sidebar {
            background: #111111;
            border-right: 1px solid rgba(0, 212, 170, 0.1);
            min-height: 100vh;
            width: 250px;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 100;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pending { background: #fdcb6e20; color: #fdcb6e; }
        .status-accepted { background: #00d4aa20; color: #00d4aa; }
        .status-in_progress { background: #0984e320; color: #0984e3; }
        .status-revision { background: #fd79a820; color: #fd79a8; }
        .status-completed { background: #00b89420; color: #00b894; }
        .status-delivered { background: #6c5ce720; color: #6c5ce7; }
        .status-cancelled { background: #ff767520; color: #ff7675; }
        .btn-status {
            padding: 2px 10px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-status:hover { transform: scale(1.05); }
        .btn-approve { background: #00d4aa20; color: #00d4aa; }
        .btn-approve:hover { background: #00d4aa40; }
        .btn-decline { background: #ff767520; color: #ff7675; }
        .btn-decline:hover { background: #ff767540; }
        .btn-complete { background: #00b89420; color: #00b894; }
        .btn-complete:hover { background: #00b89440; }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            max-width: 700px;
            width: 100%;
            max-height: 85vh;
            overflow-y: auto;
            background: #1a1a1a;
            border-radius: 16px;
            border: 1px solid rgba(0, 212, 170, 0.1);
        }
        .modal-content::-webkit-scrollbar {
            width: 6px;
        }
        .modal-content::-webkit-scrollbar-thumb {
            background: #00d4aa;
            border-radius: 3px;
        }
        .modal-content::-webkit-scrollbar-track {
            background: #0a0a0a;
        }
        .modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(0, 212, 170, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #111111;
            border-radius: 16px 16px 0 0;
        }
        .modal-body {
            padding: 24px;
        }
        .modal-close {
            background: none;
            border: none;
            color: #9ca3af;
            font-size: 24px;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        .modal-close:hover {
            color: #ffffff;
        }
        .detail-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .detail-label {
            color: #6b7280;
            width: 130px;
            flex-shrink: 0;
            font-size: 0.85rem;
        }
        .detail-value {
            color: #ffffff;
            font-size: 0.9rem;
            word-break: break-word;
        }
        .detail-value .referral-badge {
            background: rgba(0, 212, 170, 0.15);
            color: #00d4aa;
            padding: 2px 10px;
            border-radius: 9999px;
            font-size: 0.8rem;
        }
        .image-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        .image-thumb:hover {
            border-color: #00d4aa;
            transform: scale(1.05);
        }
        
        /* Image Enlarge Modal */
        .image-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.95);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .image-modal.active {
            display: flex;
        }
        .image-modal img {
            max-width: 90vw;
            max-height: 90vh;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 0 60px rgba(0, 212, 170, 0.15);
        }
        .image-modal-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: #ffffff;
            font-size: 40px;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        .image-modal-close:hover {
            color: #00d4aa;
        }
    </style>
</head>
<body>
    <!-- SIDEBAR - NO LOGO -->
    <div class="admin-sidebar">
        <div class="p-6 border-b border-[#00d4aa]/10">
            <div class="flex items-center gap-3">
                <span class="text-white font-bold text-lg">Admin Panel</span>
            </div>
        </div>
        <nav class="py-4">
            <a href="../index.php" class="sidebar-link">Dashboard</a>
            <a href="../users/index.php" class="sidebar-link">Users</a>
            <a href="index.php" class="sidebar-link active">Commissions</a>
            <a href="../gallery/index.php" class="sidebar-link">Gallery</a>
            <a href="../referrals/index.php" class="sidebar-link">Referrals</a>
            <a href="../testimonials/index.php" class="sidebar-link">Testimonials</a>
            <a href="../analytics/index.php" class="sidebar-link">Analytics</a>
            <a href="../settings/index.php" class="sidebar-link">Settings</a>
            <?php include '../../../includes/admin_notif_bell.php'; ?>
        </nav>
        <div class="absolute bottom-0 left-0 right-0 p-6 border-t border-[#00d4aa]/10">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center text-white font-bold text-sm">
                    <?php echo strtoupper(substr($admin_username, 0, 2)); ?>
                </div>
                <div>
                    <p class="text-white text-sm font-medium"><?php echo htmlspecialchars($admin_username); ?></p>
                    <p class="text-gray-500 text-xs">Administrator</p>
                </div>
            </div>
            <a href="../logout.php" class="flex items-center gap-2 text-red-400 hover:text-red-300 transition text-sm">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="admin-content">
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white">Commissions</h1>
                    <p class="text-gray-400 mt-1">Manage all commission orders</p>
                </div>
                <span class="text-[#00d4aa] text-sm font-semibold">Total: <?php echo $total_commissions; ?> orders</span>
            </div>
            <?php if(isset($message)): ?>
                <div class="bg-green-500/10 border border-green-500/20 text-green-400 px-4 py-3 rounded-lg mt-4">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="admin-card overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-[#00d4aa]/10">
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Ticket #</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Client</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Type</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Referral</th>
                        <th class="text-right py-3 text-gray-400 text-sm font-medium">Price</th>
                        <th class="text-right py-3 text-gray-400 text-sm font-medium">Client Total</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Status</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Date</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($total_commissions > 0): ?>
                        <?php foreach($commissions as $commission): ?>
                            <?php
                                // Row style based on status
                                if ($commission['status'] === 'pending') {
                                    $row_class = 'border-b border-[#00d4aa]/5 transition' .
                                                 ' bg-[#00d4aa]/[0.04] border-l-2 border-l-[#00d4aa]';
                                } elseif (in_array($commission['status'], ['completed', 'delivered', 'cancelled'])) {
                                    $row_class = 'border-b border-[#00d4aa]/5 hover:bg-white/5 transition opacity-50';
                                } else {
                                    $row_class = 'border-b border-[#00d4aa]/5 hover:bg-white/5 transition';
                                }
                            ?>
                            <tr class="<?php echo $row_class; ?>">
                                <td class="py-3">
                                    <span class="text-[#00d4aa] font-mono font-bold">#<?php echo str_pad($commission['id'], 4, '0', STR_PAD_LEFT); ?></span>
                                    <?php if ($commission['status'] === 'pending'): ?>
                                        <span class="ml-1 px-1.5 py-0.5 text-[9px] font-bold rounded bg-[#fdcb6e]/20 text-[#fdcb6e] uppercase tracking-wide">NEW</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <div>
                                        <p class="text-white text-sm"><?php echo htmlspecialchars($commission['client_name'] ?? 'Unknown'); ?></p>
                                        <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($commission['client_email'] ?? ''); ?></p>
                                    </div>
                                </td>
                                <td class="py-3 text-gray-400 text-sm"><?php echo ucwords(str_replace('_', ' ', $commission['service_type'] ?? 'N/A')); ?></td>
                                <td class="py-3">
                                    <?php if($commission['used_referral_code']): ?>
                                        <span class="text-[#00d4aa] font-mono text-sm bg-[#00d4aa]/10 px-2 py-1 rounded">
                                            <?php echo htmlspecialchars($commission['used_referral_code']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-500 text-sm">None</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-right">
                                    <span class="text-white font-semibold">
                                        $<?php echo number_format($commission['price_estimate'] ?? 0, 2); ?>
                                    </span>
                                </td>
                                <td class="py-3 text-right">
                                    <span class="font-semibold <?php echo ($commission['client_total_spent'] ?? 0) >= 40 ? 'text-[#00d4aa]' : 'text-[#fdcb6e]'; ?>">
                                        $<?php echo number_format($commission['client_total_spent'] ?? 0, 2); ?>
                                    </span>
                                    <?php if(($commission['client_total_spent'] ?? 0) >= 40): ?>
                                        <span class="text-[10px] text-[#00d4aa] block">referrals unlocked</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <span class="status-badge status-<?php echo $commission['status']; ?>">
                                        <?php echo ucwords(str_replace('_', ' ', $commission['status'])); ?>
                                    </span>
                                </td>
                                <td class="py-3 text-gray-400 text-sm"><?php echo date('M d, Y', strtotime($commission['created_at'])); ?></td>
                                <td class="py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <button onclick="viewCommission(<?php echo $commission['id']; ?>)" 
                                                class="text-[#00d4aa] hover:text-white transition text-sm px-2 py-1 bg-[#00d4aa]/10 rounded">
                                            View
                                        </button>
                                        <?php if($commission['status'] == 'pending'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="commission_id" value="<?php echo $commission['id']; ?>">
                                                <input type="hidden" name="status" value="accepted">
                                                <button type="submit" name="update_status" class="btn-status btn-approve">Approve</button>
                                            </form>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="commission_id" value="<?php echo $commission['id']; ?>">
                                                <input type="hidden" name="status" value="cancelled">
                                                <button type="submit" name="update_status" class="btn-status btn-decline">Decline</button>
                                            </form>
                                        <?php elseif($commission['status'] == 'accepted' || $commission['status'] == 'in_progress'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="commission_id" value="<?php echo $commission['id']; ?>">
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" name="update_status" class="btn-status btn-complete">Complete</button>
                                            </form>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="commission_id" value="<?php echo $commission['id']; ?>">
                                                <input type="hidden" name="status" value="cancelled">
                                                <button type="submit" name="update_status" class="btn-status btn-decline">Cancel</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-gray-500 text-xs">No actions</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="py-8 text-center text-gray-400">No commissions yet</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- View Commission Modal -->
    <div id="commissionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="text-[#00d4aa] font-mono font-bold text-xl" id="modalTicket">#0001</span>
                    <span class="text-white font-semibold text-xl ml-3" id="modalOrderNumber">ORD-2024-0001</span>
                </div>
                <button onclick="closeModal()" class="modal-close">✕</button>
            </div>
            <div class="modal-body">
                <!-- Status Badge -->
                <div class="mb-4">
                    <span id="modalStatusBadge" class="status-badge status-pending">Pending</span>
                    <span class="text-gray-500 text-sm ml-3" id="modalDate">Date: N/A</span>
                </div>
                
                <!-- Client Info -->
                <div class="detail-row">
                    <span class="detail-label">Client</span>
                    <span class="detail-value" id="modalClient">N/A</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Email</span>
                    <span class="detail-value" id="modalClientEmail">N/A</span>
                </div>
                
                <!-- Commission Details -->
                <div class="detail-row">
                    <span class="detail-label">Commission Type</span>
                    <span class="detail-value" id="modalType">N/A</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Style</span>
                    <span class="detail-value" id="modalStyle">N/A</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Characters</span>
                    <span class="detail-value" id="modalCharacters">N/A</span>
                </div>
                
                <!-- Referral -->
                <div class="detail-row">
                    <span class="detail-label">Referral Code</span>
                    <span class="detail-value" id="modalReferral">None</span>
                </div>
                
                <!-- Discord -->
                <div class="detail-row">
                    <span class="detail-label">Discord</span>
                    <span class="detail-value text-[#5865F2]" id="modalDiscord">N/A</span>
                </div>
                
                <!-- Description -->
                <div class="detail-row" style="flex-direction: column; align-items: flex-start; gap: 8px;">
                    <span class="detail-label" style="width: 100%;">Description / Notes</span>
                    <span class="detail-value text-gray-300 text-sm leading-relaxed" id="modalDescription">N/A</span>
                </div>
                
                <!-- Reference Images -->
                <div class="mt-4 pt-4 border-t border-[#00d4aa]/10">
                    <p class="text-gray-400 text-sm mb-3">Reference Images</p>
                    <div id="modalImages" class="flex flex-wrap gap-3">
                        <span class="text-gray-500 text-sm">No images attached</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Enlarge Modal -->
    <div id="imageModal" class="image-modal" onclick="closeImageModal()">
        <span class="image-modal-close" onclick="closeImageModal()">✕</span>
        <img id="enlargedImage" src="" alt="Enlarged Image">
    </div>

    <script>
        function viewCommission(id) {
            fetch(`get_commission.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showCommissionDetails(data.commission);
                    } else {
                        alert('Commission not found');
                    }
                })
                .catch(() => {
                    alert('Error loading commission details');
                });
        }

        function showCommissionDetails(data) {
            // Ticket and Order
            document.getElementById('modalTicket').textContent = '#' + String(data.id).padStart(4, '0');
            document.getElementById('modalOrderNumber').textContent = data.order_number || 'N/A';
            document.getElementById('modalDate').textContent = 'Date: ' + (data.created_at ? new Date(data.created_at).toLocaleDateString() : 'N/A');
            
            // Client
            document.getElementById('modalClient').textContent = data.client_name || 'N/A';
            document.getElementById('modalClientEmail').textContent = data.client_email || 'N/A';
            
            // Status Badge
            const statusEl = document.getElementById('modalStatusBadge');
            const statusMap = {
                'pending': 'Pending',
                'accepted': 'Accepted',
                'in_progress': 'In Progress',
                'revision': 'Revision',
                'completed': 'Completed',
                'delivered': 'Delivered',
                'cancelled': 'Cancelled'
            };
            const statusClassMap = {
                'pending': 'status-pending',
                'accepted': 'status-accepted',
                'in_progress': 'status-in_progress',
                'revision': 'status-revision',
                'completed': 'status-completed',
                'delivered': 'status-delivered',
                'cancelled': 'status-cancelled'
            };
            statusEl.textContent = statusMap[data.status] || data.status;
            statusEl.className = 'status-badge ' + (statusClassMap[data.status] || 'status-pending');
            
            // Commission Details
            document.getElementById('modalType').textContent = (data.service_type || 'N/A').replace('_', ' ');
            document.getElementById('modalStyle').textContent = data.package || 'N/A';
            document.getElementById('modalCharacters').textContent = data.characters || '1';
            
            // Referral
            const referralCode = data.referral_code || null;
            document.getElementById('modalReferral').innerHTML = referralCode 
                ? `<span class="referral-badge">${referralCode}</span>` 
                : 'None';
            
            // Discord - extract from notes
            let discord = 'N/A';
            if (data.notes) {
                const match = data.notes.match(/Discord: (.+)/);
                if (match) discord = match[1];
            }
            document.getElementById('modalDiscord').textContent = discord;
            
            // Description
            document.getElementById('modalDescription').textContent = data.description || 'No description provided';
            
            // Images
            const imagesContainer = document.getElementById('modalImages');
            imagesContainer.innerHTML = '';
            
            let images = [];
            if (data.reference_images) {
                try {
                    images = typeof data.reference_images === 'string' ? JSON.parse(data.reference_images) : data.reference_images;
                } catch(e) {
                    images = [];
                }
            }
            
            if (images.length > 0) {
                images.forEach(img => {
                    const imgEl = document.createElement('img');
                    imgEl.src = img;
                    imgEl.className = 'image-thumb';
                    imgEl.alt = 'Reference Image';
                    imgEl.onclick = function(e) {
                        e.stopPropagation();
                        openImageModal(img);
                    };
                    imagesContainer.appendChild(imgEl);
                });
            } else {
                imagesContainer.innerHTML = '<span class="text-gray-500 text-sm">No images attached</span>';
            }
            
            document.getElementById('commissionModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            document.getElementById('commissionModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Image Enlarge Functions
        function openImageModal(src) {
            document.getElementById('enlargedImage').src = src;
            document.getElementById('imageModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeImageModal() {
            document.getElementById('imageModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Close on ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                closeImageModal();
            }
        });

        // Close modals on click outside
        document.getElementById('commissionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>