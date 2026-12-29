<?php
require_once '../../../includes/config.php';
require_once '../../../includes/admin_auth.php';

// Load credentials store for password change
$creds = json_decode(@file_get_contents(BASE_PATH . '/includes/admin_credentials.json'), true)
    ?: ['email' => '', 'hash' => ''];

$message = '';
$error   = '';

// Handle profile update (admin email lives in the credentials file)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    if (!$email) {
        $error = 'Please enter a valid email address.';
    } elseif ($email !== $creds['email']) {
        $creds['email'] = $email;
        file_put_contents(__DIR__ . '/../../includes/admin_credentials.json', json_encode($creds));
        $message = 'Admin email updated.';
    } else {
        $message = 'Nothing to update.';
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$creds['hash'] || !password_verify($current, $creds['hash'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $creds['hash'] = password_hash($new, PASSWORD_DEFAULT);
        file_put_contents(__DIR__ . '/../../includes/admin_credentials.json', json_encode($creds));
        $message = 'Password changed successfully.';
    }
}

// Flash + redirect (Post/Redirect/Get) so refresh cannot re-apply actions
if (!empty($message) || !empty($error)) {
    if ($message) $_SESSION['flash_message'] = $message;
    if ($error)   $_SESSION['flash_error']   = $error;
    header('Location: index.php');
    exit;
}
$message = $_SESSION['flash_message'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_error']);
$admin_email = $creds['email'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../../assets/images/Icon.png">
    <title>Settings - Admin</title>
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
        .input-focus:focus {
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
            <a href="../users/index.php" class="sidebar-link">Users</a>
            <a href="../commissions/index.php" class="sidebar-link">Commissions</a>
            <a href="../gallery/index.php" class="sidebar-link">Gallery</a>
            <a href="../referrals/index.php" class="sidebar-link">Referrals</a>
            <a href="../testimonials/index.php" class="sidebar-link">Testimonials</a>
            <a href="../analytics/index.php" class="sidebar-link">Analytics</a>
            <a href="index.php" class="sidebar-link active">Settings</a>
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
            <h1 class="text-3xl font-bold text-white">Settings</h1>
            <p class="text-gray-400 mt-1">Manage your site settings</p>
        </div>

        <!-- Settings content -->
        <?php if ($message): ?>
            <div class="mb-4 px-4 py-3 bg-green-500/10 border border-green-500/20 text-green-400 rounded-lg text-sm"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mb-4 px-4 py-3 bg-red-500/10 border border-red-500/20 text-red-400 rounded-lg text-sm"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Admin Account -->
            <div class="admin-card">
                <h2 class="text-white font-semibold text-lg mb-4">Admin Account</h2>
                <form method="POST" class="space-y-3">
                    <input type="hidden" name="action" value="update_profile">
                    <div>
                        <label class="text-gray-400 text-sm block mb-1">Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($admin_username); ?>"
                               class="w-full px-4 py-2 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white focus:outline-none focus:border-[#00d4aa] transition input-focus">
                    </div>
                    <div>
                        <label class="text-gray-400 text-sm block mb-1">Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($admin_email); ?>" required
                               class="w-full px-4 py-2 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white focus:outline-none focus:border-[#00d4aa] transition input-focus">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-[#00d4aa]/10 text-[#00d4aa] rounded-lg hover:bg-[#00d4aa]/20 transition text-sm">
                        Update Profile
                    </button>
                </form>
            </div>

            <!-- Change Password -->
            <div class="admin-card">
                <h2 class="text-white font-semibold text-lg mb-4">Change Password</h2>
                <form method="POST" class="space-y-3">
                    <input type="hidden" name="action" value="change_password">
                    <div>
                        <label class="text-gray-400 text-sm block mb-1">Current Password</label>
                        <input type="password" name="current_password" required placeholder="Enter current password"
                               class="w-full px-4 py-2 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white focus:outline-none focus:border-[#00d4aa] transition input-focus">
                    </div>
                    <div>
                        <label class="text-gray-400 text-sm block mb-1">New Password</label>
                        <input type="password" name="new_password" required placeholder="Enter new password"
                               class="w-full px-4 py-2 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white focus:outline-none focus:border-[#00d4aa] transition input-focus">
                    </div>
                    <div>
                        <label class="text-gray-400 text-sm block mb-1">Confirm Password</label>
                        <input type="password" name="confirm_password" required placeholder="Confirm new password"
                               class="w-full px-4 py-2 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white focus:outline-none focus:border-[#00d4aa] transition input-focus">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-red-500/10 text-red-400 rounded-lg hover:bg-red-500/20 transition text-sm">
                        Change Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>