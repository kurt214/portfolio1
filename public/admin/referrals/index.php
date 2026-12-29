<?php
require_once '../../../includes/config.php';
require_once '../../../includes/admin_auth.php';

// Get filter for latest/oldest
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'latest';

if ($sort == 'oldest') {
    $order = 'ASC';
} else {
    $order = 'DESC';
}

// Get all referrals with user info
$stmt = $pdo->query("
    SELECT r.*, 
           u1.username as referrer_name,
           u1.discount_balance as referrer_discount_balance,
           u2.username as referred_name,
           u2.email as referred_email
    FROM referrals r
    LEFT JOIN users u1 ON r.referrer_id = u1.id
    LEFT JOIN users u2 ON r.referred_id = u2.id
    ORDER BY r.created_at $order
");
$referrals = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM referrals");
$total_referrals = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM referrals WHERE status = 'completed'");
$completed_referrals = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM referrals WHERE status = 'pending'");
$pending_referrals = $stmt->fetch()['total'] ?? 0;

// Get referral leaders (who referred the most)
$stmt = $pdo->query("
    SELECT u.username, COUNT(r.id) as referral_count 
    FROM users u
    LEFT JOIN referrals r ON u.id = r.referrer_id
    GROUP BY u.id
    ORDER BY referral_count DESC
    LIMIT 5
");
$top_referrers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../../assets/images/Icon.png">
    <title>Referrals - Admin</title>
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
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #00d4aa, #006b5e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .filter-btn {
            padding: 6px 16px;
            border-radius: 9999px;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .filter-btn.active {
            background: #00d4aa;
            color: #0a0a0a;
        }
        .filter-btn.inactive {
            background: rgba(255,255,255,0.05);
            color: #9ca3af;
        }
        .filter-btn.inactive:hover {
            background: rgba(255,255,255,0.1);
        }
        .btn-status {
            padding: 2px 10px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 600;
            border: none;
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
            <a href="../commissions/index.php" class="sidebar-link">Commissions</a>
            <a href="../gallery/index.php" class="sidebar-link">Gallery</a>
            <a href="index.php" class="sidebar-link active">Referrals</a>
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
            <h1 class="text-3xl font-bold text-white">Referrals</h1>
            <p class="text-gray-400 mt-1">Track all referral activity</p>
            <?php if(isset($message)): ?>
                <div class="bg-green-500/10 border border-green-500/20 text-green-400 px-4 py-3 rounded-lg mt-4">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-8">
            <div class="admin-card">
                <p class="text-gray-400 text-sm">Total Referrals</p>
                <p class="stat-number"><?php echo $total_referrals; ?></p>
            </div>
            <div class="admin-card">
                <p class="text-gray-400 text-sm">Completed</p>
                <p class="stat-number" style="color: #00d4aa;"><?php echo $completed_referrals; ?></p>
            </div>
            <div class="admin-card">
                <p class="text-gray-400 text-sm">Pending</p>
                <p class="stat-number" style="color: #fdcb6e;"><?php echo $pending_referrals; ?></p>
            </div>
            <div class="admin-card">
                <p class="text-gray-400 text-sm">Discounts Issued</p>
                <p class="stat-number" style="color: #6c5ce7;">$<?php echo number_format($completed_referrals * 5, 2); ?></p>
                <p class="text-gray-500 text-xs mt-1"><?php echo $completed_referrals; ?> × $5.00</p>
            </div>
        </div>

        <!-- Top Referrers -->
        <?php if(count($top_referrers) > 0): ?>
        <div class="admin-card mb-8">
            <h2 class="text-white font-semibold text-lg mb-4">🏆 Top Referrers</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
                <?php foreach($top_referrers as $referrer): ?>
                    <?php if($referrer['referral_count'] > 0): ?>
                        <div class="bg-[#1a1a1a] rounded-lg p-3 text-center">
                            <p class="text-white font-medium text-sm"><?php echo htmlspecialchars($referrer['username']); ?></p>
                            <p class="text-[#00d4aa] font-bold text-xl"><?php echo $referrer['referral_count']; ?></p>
                            <p class="text-gray-500 text-xs">referrals</p>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filter -->
        <div class="flex items-center gap-3 mb-6">
            <span class="text-gray-400 text-sm">Sort by:</span>
            <a href="?sort=latest" class="filter-btn <?php echo $sort == 'latest' ? 'active' : 'inactive'; ?>">Latest</a>
            <a href="?sort=oldest" class="filter-btn <?php echo $sort == 'oldest' ? 'active' : 'inactive'; ?>">Oldest</a>
        </div>

        <!-- Referral List -->
        <div class="admin-card overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-[#00d4aa]/10">
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">#</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Referrer</th>
                        <th class="text-right py-3 text-gray-400 text-sm font-medium">Discounts Available</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Referred User</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Code Used</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Status</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Date</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($referrals) > 0): ?>
                        <?php $count = 1; foreach($referrals as $ref): ?>
                            <tr class="border-b border-[#00d4aa]/5 hover:bg-white/5 transition">
                                <td class="py-3 text-gray-400 text-sm"><?php echo $count; ?></td>
                                <td class="py-3 text-white"><?php echo htmlspecialchars($ref['referrer_name'] ?? 'Unknown'); ?></td>
                                <td class="py-3 text-right">
                                    <?php 
                                        $bal = (float)($ref['referrer_discount_balance'] ?? 0);
                                        $avail = floor($bal / 5);
                                    ?>
                                    <?php if ($avail > 0): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-[#00d4aa]/10 text-[#00d4aa] font-semibold text-xs">
                                            🎟 <?php echo $avail; ?> × $5.00
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-500 text-xs">None</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <div>
                                        <p class="text-white text-sm"><?php echo htmlspecialchars($ref['referred_name'] ?? 'Unknown'); ?></p>
                                        <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($ref['referred_email'] ?? ''); ?></p>
                                    </div>
                                </td>
                                <td class="py-3">
                                    <span class="text-[#00d4aa] font-mono text-sm bg-[#00d4aa]/10 px-2 py-1 rounded">
                                        <?php echo htmlspecialchars($ref['referral_code']); ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <span class="px-2 py-1 rounded-full text-xs <?php echo $ref['status'] == 'completed' ? 'bg-[#00d4aa]/20 text-[#00d4aa]' : 'bg-[#fdcb6e]/20 text-[#fdcb6e]'; ?>">
                                        <?php echo ucfirst($ref['status']); ?>
                                    </span>
                                </td>
                                <td class="py-3 text-gray-400 text-sm"><?php echo date('M d, Y', strtotime($ref['created_at'])); ?></td>
                                <td class="py-3">
                                    <div class="flex gap-1">
                                        <?php if($ref['status'] == 'pending'): ?>
                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold"
                                                  style="background: rgba(253,203,110,0.1); color: #fdcb6e; border: 1px solid rgba(253,203,110,0.3);">
                                                ⏳ Awaiting Commission
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold"
                                                  style="background: rgba(0,212,170,0.1); color: #00d4aa; border: 1px solid rgba(0,212,170,0.3);">
                                                ✅ Done
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php $count++; endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="py-8 text-center text-gray-400">No referrals yet</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>