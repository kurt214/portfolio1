<?php
require_once '../../../includes/config.php';
require_once '../../../includes/admin_auth.php';

$message = '';
$error   = '';

// Handle approve (POST) with redirect-after-action so refresh cannot reapply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        try {
            $pdo->prepare("UPDATE testimonials SET is_approved = 1 WHERE id = ?")->execute([$id]);
            $message = 'Testimonial approved!';
        } catch (PDOException $e) { $error = 'Could not approve testimonial.'; }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        try {
            $pdo->prepare("DELETE FROM testimonials WHERE id = ?")->execute([$id]);
            $message = 'Testimonial deleted!';
        } catch (PDOException $e) { $error = 'Could not delete testimonial.'; }
    }
}

// Flash + redirect after mutation (Post/Redirect/Get)
if (!empty($message) || !empty($error)) {
    if ($message) $_SESSION['flash_message'] = $message;
    if ($error)   $_SESSION['flash_error']   = $error;
    header('Location: index.php');
    exit;
}

// Flash pickup
$message = $_SESSION['flash_message'] ?? ''; $error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_error']);

// Get all testimonials with user info — guarded
try {
    $stmt = $pdo->query("
        SELECT t.*, u.username 
        FROM testimonials t
        LEFT JOIN users u ON t.user_id = u.id
        ORDER BY t.created_at DESC
    ");
    $testimonials = $stmt->fetchAll();
} catch (PDOException $e) { $testimonials = []; }

// Get statistics — guarded
$total = $approved = $pending = 0;
try {
    $total    = (int)$pdo->query("SELECT COUNT(*) FROM testimonials")->fetchColumn();
    $approved = (int)$pdo->query("SELECT COUNT(*) FROM testimonials WHERE is_approved = 1")->fetchColumn();
    $pending  = (int)$pdo->query("SELECT COUNT(*) FROM testimonials WHERE is_approved = 0")->fetchColumn();
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../../assets/images/Icon.png">
    <title>Testimonials - Admin</title>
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
        .btn-action {
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-action:hover { transform: scale(1.05); }
        .btn-approve { background: #00d4aa20; color: #00d4aa; }
        .btn-approve:hover { background: #00d4aa40; }
        .btn-delete { background: #ff767520; color: #ff7675; }
        .btn-delete:hover { background: #ff767540; }
        .status-badge {
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .status-approved { background: #00d4aa20; color: #00d4aa; }
        .status-pending { background: #fdcb6e20; color: #fdcb6e; }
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
            <a href="index.php" class="sidebar-link active">Testimonials</a>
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
            <h1 class="text-3xl font-bold text-white">Testimonials</h1>
            <p class="text-gray-400 mt-1">Manage client reviews and testimonials</p>
            <?php if(isset($message)): ?>
                <div class="bg-green-500/10 border border-green-500/20 text-green-400 px-4 py-3 rounded-lg mt-4">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            <?php if(isset($error) && $error): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-lg mt-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
            <div class="admin-card">
                <p class="text-gray-400 text-sm">Total</p>
                <p class="stat-number"><?php echo $total; ?></p>
            </div>
            <div class="admin-card">
                <p class="text-gray-400 text-sm">Approved</p>
                <p class="stat-number" style="color: #00d4aa;"><?php echo $approved; ?></p>
            </div>
            <div class="admin-card">
                <p class="text-gray-400 text-sm">Pending</p>
                <p class="stat-number" style="color: #fdcb6e;"><?php echo $pending; ?></p>
            </div>
        </div>

        <!-- Testimonial List -->
        <div class="admin-card overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-[#00d4aa]/10">
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">User</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Rating</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Review</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Status</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Date</th>
                        <th class="text-left py-3 text-gray-400 text-sm font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($testimonials) > 0): ?>
                        <?php foreach($testimonials as $t): ?>
                            <tr class="border-b border-[#00d4aa]/5 hover:bg-white/5 transition">
                                <td class="py-3 text-white"><?php echo htmlspecialchars($t['username'] ?? 'Unknown'); ?></td>
                                <td class="py-3">
                                    <span class="text-[#00d4aa]"><?php echo str_repeat('★', $t['rating']); ?></span>
                                </td>
                                <td class="py-3 text-gray-400 text-sm max-w-xs truncate"><?php echo htmlspecialchars(substr($t['content'], 0, 60)) . (strlen($t['content']) > 60 ? '...' : ''); ?></td>
                                <td class="py-3">
                                    <span class="status-badge <?php echo $t['is_approved'] ? 'status-approved' : 'status-pending'; ?>">
                                        <?php echo $t['is_approved'] ? 'Approved' : 'Pending'; ?>
                                    </span>
                                </td>
                                <td class="py-3 text-gray-400 text-sm"><?php echo date('M d, Y', strtotime($t['created_at'])); ?></td>
                                <td class="py-3">
                                    <div class="flex gap-1">
                                        <?php if(!$t['is_approved']): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
                                                <button type="submit" class="btn-action btn-approve">Approve</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" style="display:inline;"
                                              onsubmit="return confirm('Are you sure?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
                                            <button type="submit" class="btn-action btn-delete">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="py-8 text-center text-gray-400">No testimonials yet</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>