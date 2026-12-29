<?php
require_once '../../includes/config.php';
require_once '../../includes/admin_auth.php';

// Get real statistics from database
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$total_users = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM commissions");
$total_commissions = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM portfolios WHERE published = 1");
$total_artworks = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM commissions WHERE status = 'pending'");
$pending_commissions = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM commissions WHERE status = 'in_progress'");
$in_progress = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM referrals WHERE status = 'pending'");
$pending_referrals = $stmt->fetch()['total'] ?? 0;

// Green dot counts — "new" = created in last 24 hours
$stmt = $pdo->query("SELECT COUNT(*) as c FROM users WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
$new_users = (int)$stmt->fetch()['c'];

$stmt = $pdo->query("SELECT COUNT(*) as c FROM commissions WHERE status='pending'");
$new_commissions = (int)$stmt->fetch()['c'];

$stmt = $pdo->query("SELECT COUNT(*) as c FROM referrals WHERE status='pending'");
$new_referrals = (int)$stmt->fetch()['c'];

try {
    $stmt = $pdo->query("SELECT COUNT(*) as c FROM testimonials WHERE is_approved = 0");
    $new_testimonials = (int)$stmt->fetch()['c'];
} catch (PDOException $e) { $new_testimonials = 0; }

// Get recent commissions
$stmt = $pdo->query("SELECT c.*, u.username as client_name 
                     FROM commissions c 
                     LEFT JOIN users u ON c.client_id = u.id 
                     ORDER BY c.created_at DESC LIMIT 5");
$recent_commissions = $stmt->fetchAll();

// Get recent users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
$recent_users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../assets/images/Icon.png">
    <title>Admin Dashboard - JustYourMel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #0a0a0a;
        }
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
        .admin-content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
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
        .sidebar-link:hover {
            background: rgba(0, 212, 170, 0.05);
            color: #00d4aa;
        }
        .sidebar-link.active {
            background: rgba(0, 212, 170, 0.1);
            color: #00d4aa;
            border-left-color: #00d4aa;
        }
        .sidebar-link .badge {
            background: #ff4757;
            color: white;
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 9999px;
            margin-left: auto;
        }
        /* Green new-data dot */
        .sidebar-link .green-dot {
            width: 8px; height: 8px;
            background: #00d4aa;
            border-radius: 50%;
            margin-left: auto;
            flex-shrink: 0;
            box-shadow: 0 0 6px rgba(0,212,170,0.8);
            animation: blink 2s ease-in-out infinite;
        }
        @keyframes blink {
            0%,100% { opacity:1; transform:scale(1); }
            50%      { opacity:.5; transform:scale(1.3); }
        }
        .admin-card {
            background: #111111;
            border: 1px solid rgba(0, 212, 170, 0.1);
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        .admin-card:hover {
            border-color: rgba(0, 212, 170, 0.3);
            transform: translateY(-2px);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #00d4aa, #006b5e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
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
        .status-completed { background: #00b89420; color: #00b894; }
        .status-cancelled { background: #ff767520; color: #ff7675; }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="admin-sidebar">
        <div class="p-6 border-b border-[#00d4aa]/10">
            <div class="flex items-center gap-3">
                <span class="text-white font-bold text-lg">Admin Panel</span>
            </div>
        </div>
        <nav class="py-4">
            <a href="index.php" class="sidebar-link active">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z"></path>
                </svg>
                Dashboard
            </a>
            <a href="users/index.php" class="sidebar-link">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                </svg>
                Users
                <?php if($new_users > 0): ?><span class="green-dot" title="<?php echo $new_users; ?> new user(s) today"></span><?php endif; ?>
            </a>
            <a href="commissions/index.php" class="sidebar-link">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
                Commissions
                <?php if($new_commissions > 0): ?>
                    <span class="badge"><?php echo $new_commissions; ?></span>
                <?php endif; ?>
            </a>
            <a href="gallery/index.php" class="sidebar-link">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                Gallery
            </a>
            <a href="referrals/index.php" class="sidebar-link">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                Referrals
                <?php if($new_referrals > 0): ?><span class="green-dot" title="<?php echo $new_referrals; ?> pending referral(s)"></span><?php endif; ?>
            </a>
            <a href="testimonials/index.php" class="sidebar-link">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                </svg>
                Testimonials
                <?php if($new_testimonials > 0): ?><span class="green-dot" title="<?php echo $new_testimonials; ?> pending approval"></span><?php endif; ?>
            </a>
            <a href="analytics/index.php" class="sidebar-link">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
                Analytics
            </a>
            <a href="settings/index.php" class="sidebar-link">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                Settings
            </a>
            <?php include '../../includes/admin_notif_bell.php'; ?>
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
            <a href="logout.php" class="flex items-center gap-2 text-red-400 hover:text-red-300 transition text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                </svg>
                Logout
            </a>
        </div>
    </div>

    <!-- Admin Content -->
    <div class="admin-content">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-white">Dashboard</h1>
            <p class="text-gray-400 mt-1">Welcome back, <?php echo htmlspecialchars($admin_username); ?>!</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="admin-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-sm">Total Users</p>
                        <p class="stat-number"><?php echo $total_users; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-[#00d4aa]/10 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-[#00d4aa]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <div class="admin-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-sm">Total Commissions</p>
                        <p class="stat-number"><?php echo $total_commissions; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-[#0984e3]/10 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-[#0984e3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <div class="admin-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-sm">Artworks</p>
                        <p class="stat-number"><?php echo $total_artworks; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-[#fdcb6e]/10 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-[#fdcb6e]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <div class="admin-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-sm">Pending</p>
                        <p class="stat-number"><?php echo $pending_commissions; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-[#ff4757]/10 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-[#ff4757]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Status -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
            <div class="admin-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-sm">In Progress</p>
                        <p class="text-white text-2xl font-bold"><?php echo $in_progress; ?></p>
                    </div>
                    <span class="bg-[#0984e3]/20 text-[#0984e3] px-3 py-1 rounded-full text-xs">Active</span>
                </div>
            </div>
            
            <div class="admin-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-sm">Pending Referrals</p>
                        <p class="text-white text-2xl font-bold"><?php echo $pending_referrals; ?></p>
                    </div>
                    <span class="bg-[#fdcb6e]/20 text-[#fdcb6e] px-3 py-1 rounded-full text-xs">Waiting</span>
                </div>
            </div>
            
            <div class="admin-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-400 text-sm">Completion Rate</p>
                        <p class="text-white text-2xl font-bold"><?php echo $total_commissions > 0 ? round(($total_commissions - $pending_commissions) / $total_commissions * 100) : 0; ?>%</p>
                    </div>
                    <span class="text-[#00d4aa] text-sm">Success</span>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Recent Commissions -->
            <div class="admin-card">
                <h2 class="text-white font-semibold text-lg mb-4">Recent Commissions</h2>
                <?php if(count($recent_commissions) > 0): ?>
                    <div class="space-y-3">
                        <?php foreach($recent_commissions as $commission): ?>
                            <div class="flex items-center justify-between p-3 bg-[#1a1a1a] rounded-lg">
                                <div>
                                    <p class="text-white text-sm font-medium"><?php echo htmlspecialchars($commission['title'] ?? 'Commission #' . $commission['id']); ?></p>
                                    <p class="text-gray-400 text-xs">by <?php echo htmlspecialchars($commission['client_name'] ?? 'Unknown'); ?></p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-gray-400 text-xs"><?php echo date('M d', strtotime($commission['created_at'])); ?></span>
                                    <span class="status-badge status-<?php echo $commission['status']; ?>">
                                        <?php echo ucwords(str_replace('_', ' ', $commission['status'])); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-400 text-sm">No commissions yet</p>
                <?php endif; ?>
                <a href="commissions/index.php" class="inline-block mt-4 text-[#00d4aa] hover:text-white transition text-sm">View all →</a>
            </div>
            
            <!-- Recent Users -->
            <div class="admin-card">
                <h2 class="text-white font-semibold text-lg mb-4">Recent Users</h2>
                <?php if(count($recent_users) > 0): ?>
                    <div class="space-y-3">
                        <?php foreach($recent_users as $u): ?>
                            <div class="flex items-center justify-between p-3 bg-[#1a1a1a] rounded-lg">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center text-white font-bold text-xs">
                                        <?php echo strtoupper(substr($u['username'], 0, 2)); ?>
                                    </div>
                                    <div>
                                        <p class="text-white text-sm font-medium"><?php echo htmlspecialchars($u['username']); ?></p>
                                        <p class="text-gray-400 text-xs"><?php echo htmlspecialchars($u['email']); ?></p>
                                    </div>
                                </div>
                                <span class="px-2 py-1 rounded-full text-xs <?php echo $u['role'] == 'admin' ? 'bg-[#00d4aa]/20 text-[#00d4aa]' : 'bg-gray-500/20 text-gray-400'; ?>">
                                    <?php echo ucfirst($u['role']); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-400 text-sm">No users yet</p>
                <?php endif; ?>
                <a href="users/index.php" class="inline-block mt-4 text-[#00d4aa] hover:text-white transition text-sm">View all →</a>
            </div>
        </div>
    </div>
</body>
</html>