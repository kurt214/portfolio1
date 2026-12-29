<?php
require_once '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Check if user is 'new_client' or 'client'
$is_new_client = ($user['role'] == 'new_client');
$is_client = ($user['role'] == 'client' || $user['role'] == 'artist' || $user['role'] == 'admin');

// Get commission stats
$stmt = $pdo->prepare("SELECT COUNT(*) as total, 
                              SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                              SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                              SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                              SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered
                       FROM commissions WHERE client_id = ?");
$stmt->execute([$user_id]);
$commission_stats = $stmt->fetch();

// Calculate total amount spent (only completed/delivered commissions count)
$stmt = $pdo->prepare("SELECT COALESCE(SUM(price_estimate), 0) as total_spent FROM commissions WHERE client_id = ? AND status IN ('completed', 'delivered')");
$stmt->execute([$user_id]);
$total_spent_row = $stmt->fetch();
$total_spent = (float)$total_spent_row['total_spent'];

// Referral unlock threshold
$referral_unlock_threshold = 40.00;
$referrals_unlocked = ($total_spent >= $referral_unlock_threshold) || in_array($user['role'], ['admin', 'artist']);
$spent_toward_unlock = min($total_spent, $referral_unlock_threshold);
$unlock_progress_pct = min(100, round(($total_spent / $referral_unlock_threshold) * 100));

// Get recent commissions
$stmt = $pdo->prepare("SELECT * FROM commissions WHERE client_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent_commissions = $stmt->fetchAll();

// Get referral stats
$stmt = $pdo->prepare("SELECT COUNT(*) as total, 
                              SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                       FROM referrals WHERE referrer_id = ?");
$stmt->execute([$user_id]);
$referral_stats = $stmt->fetch();

// Get all people this user referred
$stmt = $pdo->prepare("SELECT r.*, u.username as referred_username, u.email as referred_email, u.created_at as joined_date
                       FROM referrals r 
                       JOIN users u ON r.referred_id = u.id 
                       WHERE r.referrer_id = ? 
                       ORDER BY r.created_at DESC");
$stmt->execute([$user_id]);
$referred_people = $stmt->fetchAll();
$total_referred = count($referred_people);
$completed_count = 0;
$pending_count = 0;
foreach($referred_people as $ref) {
    if ($ref['status'] == 'completed') $completed_count++;
    else $pending_count++;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = sanitize($_POST['username']);
    $full_name = sanitize($_POST['full_name']);
    $bio = sanitize($_POST['bio']);
    $discord_username = sanitize($_POST['discord_username']);
    
    if (empty($username)) {
        $error = "Username is required";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $user_id]);
        if ($stmt->rowCount() > 0) {
            $error = "Username already taken";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username = ?, full_name = ?, bio = ?, discord_username = ? WHERE id = ?");
            $stmt->execute([$username, $full_name, $bio, $discord_username, $user_id]);
            $_SESSION['username'] = $username;
            $message = "Profile updated successfully!";
            
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($current_password, $user['password_hash'])) {
        if (strlen($new_password) < 6) {
            $error = "New password must be at least 6 characters";
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            $message = "Password changed successfully!";
        }
    } else {
        $error = "Current password is incorrect";
    }
}

// Handle avatar update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_avatar'])) {
    if (!empty($_FILES['avatar']['name'])) {
        $file    = $_FILES['avatar'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];

        if (!in_array($ext, $allowed)) {
            $error = "Only JPG, PNG, GIF and WEBP files are allowed.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = "Image must be under 5 MB.";
        } else {
            $uploadDir = realpath(__DIR__ . '/../assets/images/avatars');
            if (!$uploadDir) {
                mkdir(__DIR__ . '/../assets/images/avatars', 0755, true);
                $uploadDir = realpath(__DIR__ . '/../assets/images/avatars');
            }
            $filename  = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
            $dest      = $uploadDir . DIRECTORY_SEPARATOR . $filename;

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $avatar_url = '/assets/images/avatars/' . $filename;
                $stmt = $pdo->prepare("UPDATE users SET avatar_url = ? WHERE id = ?");
                $stmt->execute([$avatar_url, $user_id]);
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                $message = "Profile picture updated!";
            } else {
                $error = "Upload failed — please try again.";
            }
        }
    } else {
        $error = "Please choose an image file.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>Dashboard - JustYourMel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .stat-card {
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-4px);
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
        .tab-btn.active {
            background: rgba(0, 212, 170, 0.1);
            color: #00d4aa;
            border-bottom: 2px solid #00d4aa;
        }
        .input-focus:focus {
            border-color: #00d4aa !important;
            box-shadow: 0 0 0 3px rgba(0, 212, 170, 0.1) !important;
        }
        .step-number {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(0, 212, 170, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #00d4aa;
            font-weight: 700;
            font-size: 14px;
            flex-shrink: 0;
        }
        .locked-badge {
            background: rgba(255, 71, 87, 0.1);
            color: #ff4757;
            padding: 2px 10px;
            border-radius: 9999px;
            font-size: 0.65rem;
            font-weight: 600;
        }
        .blur-text {
            filter: blur(4px);
            user-select: none;
        }
        .unlock-notice {
            background: linear-gradient(135deg, #fdcb6e20, #fdcb6e10);
            border: 1px solid #fdcb6e40;
            border-radius: 12px;
            padding: 16px 20px;
        }
    </style>
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-[#0a0a0a] font-['Inter']">
    <?php include '../includes/header.php'; ?>

    <div class="pt-20 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Messages -->
            <?php if ($message): ?>
                <div class="bg-green-500/10 border border-green-500/20 text-green-400 px-4 py-3 rounded-lg mb-6">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-lg mb-6">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Profile Header -->
            <div class="bg-gradient-to-r from-[#00d4aa]/10 to-[#006b5e]/10 rounded-2xl p-6 border border-[#00d4aa]/10 mb-8">
                <div class="flex flex-col md:flex-row items-start md:items-center gap-6">
                    <div class="relative">
                        <?php if (!empty($user['avatar_url'])):
                            // Normalize stored avatar URL for this host layout
                            $avatar_src = preg_replace('#^(/porfolio1)?/?(assets/.*)$#', BASE_URL . '/$2',
                                str_replace('\\','/',$user['avatar_url']));
                        ?>
                            <img src="<?php echo htmlspecialchars($avatar_src); ?>"
                                 alt="Avatar" id="avatarPreview"
                                 class="w-24 h-24 rounded-full object-cover border-2 border-[#00d4aa]/40 shadow-lg">
                        <?php else: ?>
                            <div id="avatarInitials"
                                 class="w-24 h-24 rounded-full bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center text-3xl text-white font-bold">
                                <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                            </div>
                            <img id="avatarPreview" src="" alt="Avatar"
                                 class="w-24 h-24 rounded-full object-cover border-2 border-[#00d4aa]/40 shadow-lg hidden">
                        <?php endif; ?>

                        <!-- Upload form — submits on confirm, shows preview first -->
                        <form method="POST" enctype="multipart/form-data" id="avatarForm">
                            <input type="hidden" name="update_avatar" value="1">
                            <input type="file" id="avatarInput" name="avatar" accept="image/*"
                                   class="hidden" onchange="previewAvatar(event)">
                        </form>

                        <!-- Pencil button triggers picker -->
                        <button type="button" onclick="document.getElementById('avatarInput').click()"
                                class="absolute bottom-0 right-0 bg-[#00d4aa] text-black rounded-full p-1.5 hover:bg-[#00e5b8] transition"
                                title="Change profile photo">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.464z"/>
                            </svg>
                        </button>
                    </div>
                    
                    <div class="flex-1">
                        <h1 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($user['username']); ?></h1>
                        <p class="text-gray-400"><?php echo htmlspecialchars($user['email']); ?></p>
                        <div class="flex flex-wrap gap-3 mt-2">
                            <span class="inline-block px-3 py-1 bg-[#00d4aa]/10 text-[#00d4aa] text-xs rounded-full">
                                <?php 
                                $role_label = ucfirst(str_replace('_', ' ', $user['role']));
                                echo $role_label;
                                ?>
                            </span>
                            <span class="inline-block px-3 py-1 bg-white/5 text-gray-400 text-xs rounded-full">
                                Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                            </span>
                            <?php if($user['discord_username']): ?>
                                <span class="inline-block px-3 py-1 bg-[#5865F2]/10 text-[#5865F2] text-xs rounded-full">
                                    🎮 <?php echo htmlspecialchars($user['discord_username']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <a href="logout.php" class="px-4 py-2 bg-red-500/10 text-red-400 hover:text-red-300 rounded-lg hover:bg-red-500/20 transition text-sm">
                        Logout
                    </a>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex flex-wrap gap-1 border-b border-[#00d4aa]/10 mb-8">
                <button onclick="switchTab('overview')" id="tab-overview" class="tab-btn active px-6 py-3 text-gray-400 hover:text-white transition font-medium">
                    Overview
                </button>
                <button onclick="switchTab('profile')" id="tab-profile" class="tab-btn px-6 py-3 text-gray-400 hover:text-white transition font-medium">
                    Profile Settings
                </button>
                <button onclick="switchTab('security')" id="tab-security" class="tab-btn px-6 py-3 text-gray-400 hover:text-white transition font-medium">
                    Security
                </button>
                <button onclick="switchTab('referrals')" id="tab-referrals" class="tab-btn px-6 py-3 text-gray-400 hover:text-white transition font-medium">
                    Referrals
                </button>
            </div>

            <!-- TAB 1: OVERVIEW -->
            <div id="content-overview" class="tab-content">
                <!-- Welcome Section -->
                <div class="bg-[#111111] rounded-2xl p-6 border border-[#00d4aa]/10 mb-8">
                    <h2 class="text-xl font-bold text-white">Welcome back, <?php echo htmlspecialchars($user['username']); ?>! 👋</h2>
                    <p class="text-gray-400 mt-1">Here's what's happening with your account today.</p>
                </div>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                    <div class="stat-card bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-400 text-sm">Total Commissions</p>
                                <p class="text-white text-2xl font-bold mt-1"><?php echo $commission_stats['total'] ?? 0; ?></p>
                            </div>
                            <div class="w-12 h-12 bg-[#00d4aa]/10 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-[#00d4aa]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-400 text-sm">In Progress</p>
                                <p class="text-white text-2xl font-bold mt-1"><?php echo $commission_stats['in_progress'] ?? 0; ?></p>
                            </div>
                            <div class="w-12 h-12 bg-[#0984e3]/10 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-[#0984e3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-400 text-sm">Completed</p>
                                <p class="text-white text-2xl font-bold mt-1"><?php echo $commission_stats['completed'] ?? 0; ?></p>
                            </div>
                            <div class="w-12 h-12 bg-[#00b894]/10 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-[#00b894]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-400 text-sm">Referrals</p>
                                <p class="text-white text-2xl font-bold mt-1"><?php echo $referral_stats['completed'] ?? 0; ?></p>
                            </div>
                            <div class="w-12 h-12 bg-[#fdcb6e]/10 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-[#fdcb6e]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Referral Unlock Progress (show if not yet unlocked) -->
                <?php if(!$referrals_unlocked): ?>
                <div class="bg-[#111111] rounded-2xl border border-[#fdcb6e]/20 p-5 mb-8">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-[#fdcb6e] font-semibold text-sm">🔒 Referral Program Unlock Progress</p>
                        <span class="text-white font-bold text-sm">$<?php echo number_format($total_spent, 2); ?> / $<?php echo number_format($referral_unlock_threshold, 2); ?></span>
                    </div>
                    <div class="w-full bg-white/10 rounded-full h-3 mb-2">
                        <div class="bg-gradient-to-r from-[#fdcb6e] to-[#f39c12] h-3 rounded-full transition-all" style="width: <?php echo $unlock_progress_pct; ?>%"></div>
                    </div>
                    <p class="text-gray-500 text-xs">Spend <strong class="text-white">$<?php echo number_format(max(0, $referral_unlock_threshold - $total_spent), 2); ?></strong> more on commissions to unlock referrals and start earning discounts.</p>
                </div>
                <?php endif; ?>

                <!-- Recent Commissions -->
                <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6 mb-8">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-white font-semibold text-lg">Recent Commissions</h2>
                        <a href="commissions.php" class="text-[#00d4aa] hover:text-white transition text-sm">View All →</a>
                    </div>
                    
                    <?php if(count($recent_commissions) > 0): ?>
                        <div class="space-y-3">
                            <?php foreach($recent_commissions as $commission): ?>
                                <div class="flex items-center justify-between p-4 bg-[#1a1a1a] rounded-xl hover:bg-[#222222] transition">
                                    <div>
                                        <p class="text-white font-medium"><?php echo htmlspecialchars($commission['title'] ?? 'Commission'); ?></p>
                                        <p class="text-gray-400 text-sm"><?php echo ucwords(str_replace('_', ' ', $commission['service_type'])); ?></p>
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <span class="status-badge status-<?php echo $commission['status']; ?>">
                                            <?php echo ucwords(str_replace('_', ' ', $commission['status'])); ?>
                                        </span>
                                        <span class="text-gray-400 text-xs"><?php echo date('M d', strtotime($commission['created_at'])); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <p class="text-gray-400">No commissions yet</p>
                            <a href="commission.php" class="inline-block mt-2 text-[#00d4aa] hover:text-white transition">Start your first commission →</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="commission.php" class="group bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition text-center">
                        <div class="w-12 h-12 mx-auto bg-[#00d4aa]/10 rounded-full flex items-center justify-center mb-3 group-hover:scale-110 transition">
                            <svg class="w-6 h-6 text-[#00d4aa]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                        </div>
                        <p class="text-white font-medium">New Commission</p>
                        <p class="text-gray-400 text-sm mt-1">Order a custom artwork</p>
                    </a>
                    
                    <a href="#referrals" onclick="switchTab('referrals')" class="group bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition text-center">
                        <div class="w-12 h-12 mx-auto bg-[#fdcb6e]/10 rounded-full flex items-center justify-center mb-3 group-hover:scale-110 transition">
                            <svg class="w-6 h-6 text-[#fdcb6e]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </div>
                        <p class="text-white font-medium">Referral Program</p>
                        <p class="text-gray-400 text-sm mt-1">Earn discounts by referring</p>
                    </a>
                    
                    <a href="#profile" onclick="switchTab('profile')" class="group bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition text-center">
                        <div class="w-12 h-12 mx-auto bg-[#6c5ce7]/10 rounded-full flex items-center justify-center mb-3 group-hover:scale-110 transition">
                            <svg class="w-6 h-6 text-[#6c5ce7]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </div>
                        <p class="text-white font-medium">Update Profile</p>
                        <p class="text-gray-400 text-sm mt-1">Manage your account details</p>
                    </a>
                </div>
            </div>

            <!-- TAB 2: PROFILE SETTINGS -->
            <div id="content-profile" class="tab-content hidden">
                <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-8">
                    <h2 class="text-xl font-bold text-white mb-6">Edit Profile</h2>
                    
                    <form method="POST" action="" class="space-y-6">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="text-gray-300 text-sm font-medium block mb-2">Username *</label>
                                <input type="text" name="username" required 
                                       value="<?php echo htmlspecialchars($user['username']); ?>"
                                       class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus">
                            </div>
                            
                            <div>
                                <label class="text-gray-300 text-sm font-medium block mb-2">Full Name</label>
                                <input type="text" name="full_name" 
                                       value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>"
                                       class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus">
                            </div>
                        </div>
                        
                        <div>
                            <label class="text-gray-300 text-sm font-medium block mb-2">Bio</label>
                            <textarea name="bio" rows="4" 
                                      class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        </div>
                        
                        <div>
                            <label class="text-gray-300 text-sm font-medium block mb-2">Discord Username</label>
                            <input type="text" name="discord_username" 
                                   value="<?php echo htmlspecialchars($user['discord_username'] ?? ''); ?>"
                                   placeholder="username#1234"
                                   class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus">
                        </div>
                        
                        <div>
                            <label class="text-gray-300 text-sm font-medium block mb-2">Referral Code</label>
                            <?php if(!$referrals_unlocked): ?>
                                <!-- LOCKED REFERRAL CODE - NEED $40 SPENT -->
                                <div class="unlock-notice mb-3">
                                    <div class="flex items-start gap-3">
                                        <span class="text-2xl">🔒</span>
                                        <div>
                                            <p class="text-[#fdcb6e] font-semibold text-sm">Referral Code Locked</p>
                                            <p class="text-gray-400 text-xs mt-1">
                                                Spend $<?php echo number_format($referral_unlock_threshold, 2); ?> on commissions to unlock your referral code.
                                                You've spent <strong class="text-white">$<?php echo number_format($total_spent, 2); ?></strong> so far.
                                            </p>
                                            <a href="commission.php" class="inline-block mt-2 text-[#00d4aa] text-xs hover:text-white transition">
                                                Place a commission →
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 opacity-50">
                                    <input type="text" readonly 
                                           value="🔒 LOCKED"
                                           class="flex-1 px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-gray-500 font-mono focus:outline-none cursor-not-allowed blur-text">
                                    <button type="button" disabled 
                                            class="px-4 py-3 bg-gray-500/20 text-gray-500 rounded-lg font-semibold cursor-not-allowed">
                                        Locked
                                    </button>
                                </div>
                            <?php else: ?>
                                <!-- UNLOCKED REFERRAL CODE -->
                                <div class="flex items-center gap-3">
                                    <input type="text" readonly 
                                           value="<?php echo htmlspecialchars($user['referral_code']); ?>"
                                           class="flex-1 px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-[#00d4aa] font-mono focus:outline-none">
                                    <button type="button" onclick="copyReferralCode()" 
                                            class="px-4 py-3 bg-[#00d4aa] text-black rounded-lg font-semibold hover:bg-[#00e5b8] transition">
                                        Copy
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <button type="submit" class="w-full py-3 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition transform hover:scale-[1.02]">
                            Save Profile
                        </button>
                    </form>
                </div>
            </div>

            <!-- TAB 3: SECURITY -->
            <div id="content-security" class="tab-content hidden">
                <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-8">
                    <h2 class="text-xl font-bold text-white mb-6">Change Password</h2>
                    
                    <form method="POST" action="" class="space-y-4">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div>
                            <label class="text-gray-300 text-sm font-medium block mb-2">Current Password</label>
                            <input type="password" name="current_password" required 
                                   class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus">
                        </div>
                        
                        <div>
                            <label class="text-gray-300 text-sm font-medium block mb-2">New Password</label>
                            <input type="password" name="new_password" required 
                                   class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus">
                        </div>
                        
                        <div>
                            <label class="text-gray-300 text-sm font-medium block mb-2">Confirm New Password</label>
                            <input type="password" name="confirm_password" required 
                                   class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus">
                        </div>
                        
                        <button type="submit" class="w-full py-3 bg-red-500/10 text-red-400 border border-red-500/20 rounded-lg font-semibold hover:bg-red-500/20 transition">
                            Change Password
                        </button>
                    </form>
                </div>
            </div>

            <!-- TAB 4: REFERRALS -->
            <div id="content-referrals" class="tab-content hidden">
                <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-8">
                    <h2 class="text-xl font-bold text-white mb-6">Referral Program</h2>
                    
                    <!-- Stats -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div class="bg-[#1a1a1a] rounded-xl p-4">
                            <p class="text-gray-400 text-sm">Total Referrals</p>
                            <p class="text-white text-2xl font-bold"><?php echo $referral_stats['total'] ?? 0; ?></p>
                        </div>
                        <div class="bg-[#1a1a1a] rounded-xl p-4">
                            <p class="text-gray-400 text-sm">Completed</p>
                            <p class="text-[#00d4aa] text-2xl font-bold"><?php echo $referral_stats['completed'] ?? 0; ?></p>
                        </div>
                    </div>
                    
                    <!-- Referral Link -->
                    <?php if(!$referrals_unlocked): ?>
                        <!-- ============================================================ -->
                        <!-- LOCKED REFERRAL LINK - NEED $40 SPENT -->
                        <!-- ============================================================ -->
                        <div class="unlock-notice mb-6">
                            <div class="flex items-start gap-3">
                                <span class="text-2xl">🔒</span>
                                <div class="flex-1">
                                    <p class="text-[#fdcb6e] font-semibold text-sm">Referral Program Locked</p>
                                    <p class="text-gray-400 text-xs mt-1">
                                        Spend <strong class="text-white">$<?php echo number_format($referral_unlock_threshold, 2); ?></strong> on commissions to unlock the referral program and start earning discount rewards!
                                    </p>
                                    <!-- Progress bar -->
                                    <div class="mt-3">
                                        <div class="flex justify-between text-xs mb-1">
                                            <span class="text-gray-400">Progress</span>
                                            <span class="text-[#fdcb6e] font-semibold">$<?php echo number_format($total_spent, 2); ?> / $<?php echo number_format($referral_unlock_threshold, 2); ?></span>
                                        </div>
                                        <div class="w-full bg-white/10 rounded-full h-2">
                                            <div class="bg-[#fdcb6e] h-2 rounded-full transition-all" style="width: <?php echo $unlock_progress_pct; ?>%"></div>
                                        </div>
                                        <p class="text-gray-500 text-xs mt-1">$<?php echo number_format(max(0, $referral_unlock_threshold - $total_spent), 2); ?> more needed to unlock</p>
                                    </div>
                                    <a href="commission.php" class="inline-block mt-2 text-[#00d4aa] text-xs hover:text-white transition">
                                        Place a commission →
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="bg-[#1a1a1a] rounded-xl p-4 mb-6 opacity-50">
                            <p class="text-gray-300 text-sm font-medium mb-2">Your Referral Link</p>
                            <div class="flex flex-col sm:flex-row gap-3">
                                <input type="text" readonly 
                                       value="🔒 Spend $<?php echo number_format($referral_unlock_threshold, 2); ?> to unlock"
                                       class="flex-1 px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-gray-500 focus:outline-none cursor-not-allowed blur-text">
                                <button disabled 
                                        class="px-6 py-3 bg-gray-500/20 text-gray-500 rounded-lg font-semibold cursor-not-allowed">
                                    Locked
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- UNLOCKED REFERRAL LINK -->
                        <div class="bg-[#1a1a1a] rounded-xl p-4 mb-6">
                            <p class="text-gray-300 text-sm font-medium mb-2">Your Referral Link</p>
                            <div class="flex flex-col sm:flex-row gap-3">
                                <input type="text" readonly
                                       value="<?php echo htmlspecialchars(SITE_URL . 'register.php?ref=' . $user['referral_code']); ?>"
                                       id="referralLink"
                                       class="flex-1 px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white/70 focus:outline-none">
                                <button onclick="copyReferralLink()" class="px-6 py-3 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg font-semibold hover:shadow-lg transition">
                                    Copy Link
                                </button>
                            </div>
                            <p class="text-gray-500 text-sm mt-2">💡 Share this link with friends to earn $5 discount on your next commission!</p>
                        </div>
                    <?php endif; ?>

                    <!-- ============================================================ -->
                    <!-- REFERRAL TUTORIAL -->
                    <!-- ============================================================ -->
                    <div class="bg-[#1a1a1a] rounded-xl p-6 mb-6 border border-[#00d4aa]/10">
                        <h3 class="text-white font-semibold text-lg mb-4">📖 How Referrals Work</h3>
                        <div class="space-y-4">
                            <!-- Step 1 -->
                            <div class="flex items-start gap-4">
                                <div class="step-number">1</div>
                                <div>
                                    <p class="text-white font-medium">Share Your Referral Link</p>
                                    <p class="text-gray-400 text-sm">Copy your referral link and send it to a friend via Discord, social media, or email.</p>
                                </div>
                            </div>
                            <!-- Step 2 -->
                            <div class="flex items-start gap-4">
                                <div class="step-number">2</div>
                                <div>
                                    <p class="text-white font-medium">Friend Creates an Account</p>
                                    <p class="text-gray-400 text-sm">Your friend clicks the link and goes to the registration page. Your referral code will be pre-filled in the form.</p>
                                </div>
                            </div>
                            <!-- Step 3 -->
                            <div class="flex items-start gap-4">
                                <div class="step-number">3</div>
                                <div>
                                    <p class="text-white font-medium">Friend Signs Up</p>
                                    <p class="text-gray-400 text-sm">Your friend completes the registration. You'll receive credit for the referral.</p>
                                </div>
                            </div>
                            <!-- Step 4 -->
                            <div class="flex items-start gap-4">
                                <div class="step-number">4</div>
                                <div>
                                    <p class="text-white font-medium">Earn Rewards</p>
                                    <p class="text-gray-400 text-sm">After your friend completes their first paid commission, you'll receive your referral reward!</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================================ -->
                    <!-- PEOPLE YOU REFERRED -->
                    <!-- ============================================================ -->
                    <h3 class="text-white font-semibold mb-4">👥 People You Referred</h3>

                    <?php if($total_referred > 0): ?>
                        <!-- Mini Stats -->
                        <div class="grid grid-cols-3 gap-3 mb-4">
                            <div class="bg-[#1a1a1a] rounded-lg p-3 text-center">
                                <p class="text-gray-400 text-xs">Total</p>
                                <p class="text-[#00d4aa] text-xl font-bold"><?php echo $total_referred; ?></p>
                            </div>
                            <div class="bg-[#1a1a1a] rounded-lg p-3 text-center">
                                <p class="text-gray-400 text-xs">Completed</p>
                                <p class="text-[#00b894] text-xl font-bold"><?php echo $completed_count; ?></p>
                            </div>
                            <div class="bg-[#1a1a1a] rounded-lg p-3 text-center">
                                <p class="text-gray-400 text-xs">Pending</p>
                                <p class="text-[#fdcb6e] text-xl font-bold"><?php echo $pending_count; ?></p>
                            </div>
                        </div>

                        <!-- List of referred people -->
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-[#00d4aa]/10">
                                        <th class="text-left py-3 text-gray-400 text-sm font-medium">User</th>
                                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Email</th>
                                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Joined</th>
                                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($referred_people as $ref): ?>
                                        <tr class="border-b border-[#00d4aa]/5 hover:bg-white/5 transition">
                                            <td class="py-3">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center text-white font-bold text-xs">
                                                        <?php echo strtoupper(substr($ref['referred_username'], 0, 2)); ?>
                                                    </div>
                                                    <span class="text-white font-medium"><?php echo htmlspecialchars($ref['referred_username']); ?></span>
                                                </div>
                                            </td>
                                            <td class="py-3 text-gray-400 text-sm"><?php echo htmlspecialchars($ref['referred_email']); ?></td>
                                            <td class="py-3 text-gray-400 text-sm"><?php echo date('M d, Y', strtotime($ref['joined_date'])); ?></td>
                                            <td class="py-3">
                                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $ref['status'] === 'completed' ? 'bg-[#00d4aa]/10 text-[#00d4aa]' : 'bg-[#fdcb6e]/10 text-[#fdcb6e]'; ?>">
                                                    <?php echo ucfirst($ref['status']); ?>
                                                    <?php if($ref['status'] == 'pending'): ?>
                                                        <span class="text-[10px] text-gray-500">(awaiting commission)</span>
                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Summary -->
                        <div class="mt-4 p-3 bg-[#1a1a1a] rounded-lg border border-[#00d4aa]/5">
                            <p class="text-gray-400 text-xs text-center">
                                📊 You've referred <span class="text-[#00d4aa] font-bold"><?php echo $total_referred; ?></span> people. 
                                <span class="text-[#00b894] font-bold"><?php echo $completed_count; ?></span> completed their commissions, 
                                <span class="text-[#fdcb6e] font-bold"><?php echo $pending_count; ?></span> still pending.
                            </p>
                        </div>

                    <?php else: ?>
                        <!-- No referrals yet -->
                        <div class="text-center py-8">
                            <div class="text-4xl mb-3">🤝</div>
                            <p class="text-gray-400">You haven't referred anyone yet</p>
                            <p class="text-gray-500 text-sm mt-1">
                                <?php if(!$referrals_unlocked): ?>
                                    Spend $<?php echo number_format($referral_unlock_threshold, 2); ?> on commissions to unlock referrals!
                                <?php else: ?>
                                    Share your referral link above to start earning discounts!
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Tab switching
        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(el => {
                el.classList.add('hidden');
            });
            document.querySelectorAll('.tab-btn').forEach(el => {
                el.classList.remove('active');
            });
            document.getElementById('content-' + tabName).classList.remove('hidden');
            document.getElementById('tab-' + tabName).classList.add('active');
            window.location.hash = tabName;
        }

        window.addEventListener('load', function() {
            const hash = window.location.hash.replace('#', '');
            if (hash && ['overview', 'profile', 'security', 'referrals'].includes(hash)) {
                switchTab(hash);
            }
        });

        function copyReferralCode() {
            const code = '<?php echo $user['referral_code']; ?>';
            navigator.clipboard.writeText(code).then(() => {
                alert('Referral code copied!');
            });
        }
        
        function copyReferralLink() {
            const link = document.getElementById('referralLink');
            if (link) {
                navigator.clipboard.writeText(link.value).then(() => {
                    alert('Referral link copied!');
                });
            }
        }

        // ── Avatar preview & upload ──────────────────────────────────────────
        function previewAvatar(event) {
            var file = event.target.files[0];
            if (!file) return;

            // Validate client-side
            var allowed = ['image/jpeg','image/jpg','image/png','image/gif','image/webp'];
            if (!allowed.includes(file.type)) {
                alert('Please choose a JPG, PNG, GIF or WEBP image.');
                event.target.value = '';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert('Image must be under 5 MB.');
                event.target.value = '';
                return;
            }

            // Show preview
            var reader = new FileReader();
            reader.onload = function(e) {
                var preview = document.getElementById('avatarPreview');
                var initials = document.getElementById('avatarInitials');

                preview.src = e.target.result;
                preview.classList.remove('hidden');
                if (initials) initials.classList.add('hidden');

                // Show confirm bar
                document.getElementById('avatarConfirmBar').classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        }

        function submitAvatarForm() {
            document.getElementById('avatarForm').submit();
        }

        function cancelAvatarChange() {
            // Revert preview
            var preview  = document.getElementById('avatarPreview');
            var initials = document.getElementById('avatarInitials');
            <?php if (!empty($user['avatar_url'])): ?>
                preview.src = '<?php echo htmlspecialchars($user['avatar_url']); ?>';
            <?php else: ?>
                preview.src = '';
                preview.classList.add('hidden');
                if (initials) initials.classList.remove('hidden');
            <?php endif; ?>

            document.getElementById('avatarInput').value = '';
            document.getElementById('avatarConfirmBar').classList.add('hidden');
        }
    </script>

    <!-- Avatar confirm bar (appears after picking a photo) -->
    <div id="avatarConfirmBar"
         class="hidden fixed bottom-0 left-0 right-0 z-50 bg-[#111111] border-t border-[#00d4aa]/20 px-4 py-3 flex items-center justify-between gap-4 shadow-2xl">
        <p class="text-white text-sm font-medium">New profile photo selected — save it?</p>
        <div class="flex gap-3">
            <button onclick="cancelAvatarChange()"
                    class="px-4 py-2 bg-white/5 text-gray-400 rounded-lg hover:bg-white/10 transition text-sm">
                Cancel
            </button>
            <button onclick="submitAvatarForm()"
                    class="px-5 py-2 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg font-semibold hover:shadow-lg transition text-sm">
                Save Photo
            </button>
        </div>
    </div>
</body>
</html>