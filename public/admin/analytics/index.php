<?php
require_once '../../../includes/config.php';
require_once '../../../includes/admin_auth.php';

// Get analytics data
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$total_users = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'client'");
$total_clients = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM referrals");
$total_referrals = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM portfolios WHERE published = 1");
$total_artworks = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM commissions");
$total_orders = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(DISTINCT client_id) as total FROM commissions");
$clients_who_ordered = $stmt->fetch()['total'] ?? 0;

// Total revenue — all non-cancelled commissions
$stmt = $pdo->query("SELECT COALESCE(SUM(price_estimate), 0) as total FROM commissions WHERE status NOT IN ('cancelled')");
$total_revenue = (float)$stmt->fetch()['total'];

// Revenue from completed/delivered only
$stmt = $pdo->query("SELECT COALESCE(SUM(price_estimate), 0) as total FROM commissions WHERE status IN ('completed', 'delivered')");
$total_confirmed = (float)$stmt->fetch()['total'];

// Revenue currently in progress (pending/accepted/in_progress/revision)
$stmt = $pdo->query("SELECT COALESCE(SUM(price_estimate), 0) as total FROM commissions WHERE status IN ('pending', 'accepted', 'in_progress', 'revision')");
$total_pending_revenue = (float)$stmt->fetch()['total'];

// Revenue by status for breakdown table
$stmt = $pdo->query("
    SELECT status, COUNT(*) as count, COALESCE(SUM(price_estimate), 0) as revenue
    FROM commissions 
    GROUP BY status
    ORDER BY FIELD(status,'pending','accepted','in_progress','revision','completed','delivered','cancelled')
");
$status_breakdown = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../../assets/images/Icon.png">
    <title>Analytics - Admin</title>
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
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #00d4aa, #006b5e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .stat-label {
            color: #9ca3af;
            font-size: 0.85rem;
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
            <a href="../referrals/index.php" class="sidebar-link">Referrals</a>
            <a href="../testimonials/index.php" class="sidebar-link">Testimonials</a>
            <a href="index.php" class="sidebar-link active">Analytics</a>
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
            <h1 class="text-3xl font-bold text-white">Analytics</h1>
            <p class="text-gray-400 mt-1">View site statistics and insights</p>
        </div>

        <!-- Revenue Hero Banner -->
        <div class="mb-6 p-6 rounded-2xl border" style="background: linear-gradient(135deg, rgba(0,212,170,0.08), rgba(0,107,94,0.05)); border-color: rgba(0,212,170,0.25);">
            <p class="text-gray-400 text-sm font-medium mb-1">💰 Total Commission Revenue</p>
            <p class="text-[#00d4aa] font-bold" style="font-size:3rem; line-height:1; letter-spacing:-1px;">
                $<?php echo number_format($total_revenue, 2); ?>
            </p>
            <p class="text-gray-500 text-sm mt-2">All active commissions · excluding cancelled</p>
            <div class="flex flex-wrap gap-6 mt-4 pt-4 border-t border-white/5">
                <div>
                    <p class="text-gray-500 text-xs">Confirmed (completed/delivered)</p>
                    <p class="text-[#00b894] font-bold text-xl">$<?php echo number_format($total_confirmed, 2); ?></p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs">In pipeline (pending → revision)</p>
                    <p class="text-[#fdcb6e] font-bold text-xl">$<?php echo number_format($total_pending_revenue, 2); ?></p>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
            <div class="admin-card">
                <p class="stat-label">Total Users</p>
                <p class="stat-number"><?php echo $total_users; ?></p>
                <p class="text-gray-500 text-xs mt-1"><?php echo $total_clients; ?> active clients</p>
            </div>
            <div class="admin-card">
                <p class="stat-label">Total Orders</p>
                <p class="stat-number"><?php echo $total_orders; ?></p>
                <p class="text-gray-500 text-xs mt-1"><?php echo $clients_who_ordered; ?> clients ordered</p>
            </div>
            <div class="admin-card">
                <p class="stat-label">Total Referrals</p>
                <p class="stat-number"><?php echo $total_referrals; ?></p>
                <p class="text-gray-500 text-xs mt-1">Registered via referral link</p>
            </div>
            <div class="admin-card">
                <p class="stat-label">Total Artworks</p>
                <p class="stat-number"><?php echo $total_artworks; ?></p>
                <p class="text-gray-500 text-xs mt-1">Published in gallery</p>
            </div>
            <div class="admin-card">
                <p class="stat-label">Conversion Rate</p>
                <p class="stat-number"><?php echo $total_users > 0 ? round($clients_who_ordered / $total_users * 100) : 0; ?>%</p>
                <p class="text-gray-500 text-xs mt-1">Users who ordered</p>
            </div>
            <div class="admin-card">
                <p class="stat-label">Avg. Order Value</p>
                <p class="stat-number">$<?php echo $total_orders > 0 ? number_format($total_revenue / $total_orders, 2) : '0.00'; ?></p>
                <p class="text-gray-500 text-xs mt-1">Per commission</p>
            </div>
        </div>

        <!-- Commission Status & Revenue Breakdown -->
        <div class="admin-card">
            <h2 class="text-white font-semibold text-lg mb-4">📋 Commission Breakdown</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-[#00d4aa]/10">
                            <th class="text-left py-3 text-gray-400 text-sm font-medium">Status</th>
                            <th class="text-center py-3 text-gray-400 text-sm font-medium">Count</th>
                            <th class="text-right py-3 text-gray-400 text-sm font-medium">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $status_colors = [
                            'pending'     => '#fdcb6e',
                            'accepted'    => '#00d4aa',
                            'in_progress' => '#0984e3',
                            'revision'    => '#fd79a8',
                            'completed'   => '#00b894',
                            'delivered'   => '#6c5ce7',
                            'cancelled'   => '#ff7675',
                        ];
                        $status_labels = [
                            'pending'     => 'Pending',
                            'accepted'    => 'Accepted',
                            'in_progress' => 'In Progress',
                            'revision'    => 'Revision',
                            'completed'   => 'Completed',
                            'delivered'   => 'Delivered',
                            'cancelled'   => 'Cancelled',
                        ];
                        foreach ($status_breakdown as $row):
                            $color = $status_colors[$row['status']] ?? '#9ca3af';
                            $label = $status_labels[$row['status']] ?? ucfirst($row['status']);
                        ?>
                        <tr class="border-b border-white/5 hover:bg-white/3 transition">
                            <td class="py-3">
                                <span class="inline-flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full" style="background:<?php echo $color; ?>;"></span>
                                    <span class="text-white text-sm"><?php echo $label; ?></span>
                                </span>
                            </td>
                            <td class="py-3 text-center text-white font-semibold"><?php echo $row['count']; ?></td>
                            <td class="py-3 text-right font-semibold" style="color:<?php echo $row['status'] === 'cancelled' ? '#6b7280' : $color; ?>">
                                <?php echo $row['status'] === 'cancelled' ? '—' : '$' . number_format($row['revenue'], 2); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($status_breakdown)): ?>
                        <tr><td colspan="3" class="py-6 text-center text-gray-500">No commissions yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>