<?php
require_once '../../../includes/config.php';
require_once '../../../includes/admin_auth.php';

// Get search parameter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Grand total earned across all non-cancelled commissions
$stmt = $pdo->query("SELECT COALESCE(SUM(price_estimate), 0) as grand_total FROM commissions WHERE status NOT IN ('cancelled')");
$grand_total_earned = (float)$stmt->fetch()['grand_total'];

// Build query with search
if (!empty($search)) {
    $stmt = $pdo->prepare("
        SELECT u.*, 
               (SELECT COUNT(*) FROM referrals WHERE referrer_id = u.id) as referral_count,
               (SELECT COALESCE(SUM(price_estimate), 0) FROM commissions WHERE client_id = u.id AND status NOT IN ('cancelled')) as total_spent
        FROM users u 
        WHERE u.username LIKE ? OR u.referral_code LIKE ? OR u.email LIKE ?
        ORDER BY u.created_at DESC
    ");
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("
        SELECT u.*, 
               (SELECT COUNT(*) FROM referrals WHERE referrer_id = u.id) as referral_count,
               (SELECT COALESCE(SUM(price_estimate), 0) FROM commissions WHERE client_id = u.id AND status NOT IN ('cancelled')) as total_spent
        FROM users u 
        ORDER BY u.created_at DESC
    ");
}
$users = $stmt->fetchAll();
$total_users = count($users);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../../assets/images/Icon.png">
    <title>Users - Admin</title>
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
        .search-input:focus {
            border-color: #00d4aa !important;
            box-shadow: 0 0 0 3px rgba(0, 212, 170, 0.1) !important;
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
            <a href="index.php" class="sidebar-link active">Users</a>
            <a href="../commissions/index.php" class="sidebar-link">Commissions</a>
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
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-white">Users</h1>
                    <p class="text-gray-400 mt-1">Manage all registered users</p>
                </div>
                <span class="text-[#00d4aa] text-sm font-semibold">Total: <?php echo $total_users; ?> users</span>
            </div>
        </div>

        <!-- Grand Total Earnings Banner -->
        <div class="mb-6 p-5 rounded-2xl border" style="background: linear-gradient(135deg, rgba(0,212,170,0.08), rgba(0,107,94,0.05)); border-color: rgba(0,212,170,0.25);">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <p class="text-gray-400 text-sm font-medium">💰 Total Commission Revenue</p>
                    <p class="text-[#00d4aa] font-bold mt-1" style="font-size:2.2rem; line-height:1;">
                        $<?php echo number_format($grand_total_earned, 2); ?>
                    </p>
                    <p class="text-gray-500 text-xs mt-1">Sum of all active commissions (excluding cancelled)</p>
                </div>
                <div class="text-right">
                    <p class="text-gray-500 text-xs">Registered users</p>
                    <p class="text-white font-bold text-2xl"><?php echo $total_users; ?></p>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="mb-6">
            <form method="GET" action="" class="flex gap-3">
                <input type="text" name="search" placeholder="Search by name, email, or referral code..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       class="flex-1 px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition search-input">
                <button type="submit" class="px-6 py-3 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg font-semibold hover:shadow-lg transition">
                    Search
                </button>
                <?php if(!empty($search)): ?>
                    <a href="index.php" class="px-6 py-3 bg-white/5 text-gray-300 rounded-lg hover:bg-white/10 transition">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="admin-card overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-[#00d4aa]/10">
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">User</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Email</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Role</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Referral Code</th>
                        <th class="text-center py-3 text-gray-400 text-sm font-medium">Referrals</th>
                        <th class="text-center py-3 text-gray-400 text-sm font-medium">Discounts</th>
                        <th class="text-right py-3 text-gray-400 text-sm font-medium">Total Spent</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($total_users > 0): ?>
                        <?php foreach($users as $user): ?>
                            <tr class="border-b border-[#00d4aa]/5 hover:bg-white/5 transition">
                                <td class="py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center text-white font-bold text-xs">
                                            <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                                        </div>
                                        <span class="text-white"><?php echo htmlspecialchars($user['username']); ?></span>
                                    </div>
                                </td>
                                <td class="py-3 text-gray-400 text-sm"><?php echo htmlspecialchars($user['email']); ?></td>
                                <td class="py-3">
                                    <span class="px-2 py-1 rounded-full text-xs <?php 
                                        echo $user['role'] == 'admin' ? 'bg-[#00d4aa]/20 text-[#00d4aa]' : 
                                            ($user['role'] == 'artist' ? 'bg-[#0984e3]/20 text-[#0984e3]' : 'bg-gray-500/20 text-gray-400'); 
                                    ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <span class="text-[#00d4aa] font-mono text-sm bg-[#00d4aa]/10 px-2 py-1 rounded">
                                        <?php echo htmlspecialchars($user['referral_code'] ?? 'N/A'); ?>
                                    </span>
                                </td>
                                <td class="py-3 text-center">
                                    <div class="flex items-center justify-center gap-3">
                                        <span class="text-white font-bold text-lg <?php echo ($user['referral_count'] ?? 0) > 0 ? 'text-[#00d4aa]' : 'text-gray-500'; ?>">
                                            <?php echo $user['referral_count'] ?? 0; ?>
                                        </span>
                                        <span class="text-gray-500 text-sm">referred</span>
                                    </div>
                                </td>
                                <td class="py-3 text-center">
                                    <?php
                                        $disc = (float)($user['discount_balance'] ?? 0);
                                        $disc_avail = floor($disc / 5);
                                    ?>
                                    <?php if ($disc_avail > 0): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-[#6c5ce7]/10 text-[#6c5ce7] font-semibold text-xs">
                                            🎟 <?php echo $disc_avail; ?> × $5
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-600 text-xs">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-right">
                                    <span class="font-semibold <?php echo ($user['total_spent'] ?? 0) > 0 ? 'text-[#00d4aa]' : 'text-gray-500'; ?>">
                                        $<?php echo number_format($user['total_spent'] ?? 0, 2); ?>
                                    </span>
                                </td>
                                <td class="py-3 text-gray-400 text-sm"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="py-8 text-center text-gray-400">
                                <?php if(!empty($search)): ?>
                                    No users found matching "<strong><?php echo htmlspecialchars($search); ?></strong>"
                                <?php else: ?>
                                    No users registered yet
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>