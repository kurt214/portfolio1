<?php
require_once '../../includes/config.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/notify.php';

_ensure_notif_tables($pdo);

// Mark a single notification read via GET (from bell dropdown link)
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $pdo->prepare("UPDATE admin_notifications SET is_read = 1 WHERE id = ?")
        ->execute([(int)$_GET['read']]);
    header('Location: notifications.php');
    exit;
}

// Mark all read
if (isset($_POST['mark_all'])) {
    $pdo->exec("UPDATE admin_notifications SET is_read = 1");
    header('Location: notifications.php');
    exit;
}

// Delete a notification
if (isset($_POST['delete_id']) && is_numeric($_POST['delete_id'])) {
    $pdo->prepare("DELETE FROM admin_notifications WHERE id = ?")
        ->execute([(int)$_POST['delete_id']]);
    header('Location: notifications.php');
    exit;
}

// Fetch all notifications newest first
$notifications = $pdo->query(
    "SELECT an.*, u.username AS source_username
     FROM admin_notifications an
     LEFT JOIN users u ON an.source_user_id = u.id
     ORDER BY an.is_read ASC, an.created_at DESC"
)->fetchAll();

$unread = array_sum(array_column($notifications, 'is_read') === array_fill(0, count($notifications), 0)
    ? [] : []) ?: count(array_filter($notifications, fn($n) => !$n['is_read']));

function time_ago(string $dt): string {
    $d = time() - strtotime($dt);
    if ($d < 60)    return 'just now';
    if ($d < 3600)  return floor($d/60)  . 'm ago';
    if ($d < 86400) return floor($d/3600) . 'h ago';
    if ($d < 604800) return floor($d/86400) . 'd ago';
    return date('M d, Y', strtotime($dt));
}

$type_icons = [
    'new_commission' => '🎨',
    'new_user'       => '👤',
    'new_testimonial'=> '⭐',
    'new_referral'   => '🔗',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../assets/images/Icon.png">
    <title>Notifications — Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Inter',sans-serif; background:#0a0a0a; }
        .admin-content  { margin-left:250px; padding:24px; min-height:100vh; }
        .admin-sidebar  { background:#111111; border-right:1px solid rgba(0,212,170,.1); min-height:100vh; width:250px; position:fixed; left:0; top:0; bottom:0; overflow-y:auto; z-index:100; }
        .sidebar-link   { display:flex; align-items:center; gap:12px; padding:12px 20px; color:#9ca3af; transition:all .3s; border-left:3px solid transparent; text-decoration:none; }
        .sidebar-link:hover  { background:rgba(0,212,170,.05); color:#00d4aa; }
        .sidebar-link.active { background:rgba(0,212,170,.1);  color:#00d4aa; border-left-color:#00d4aa; }
        .notif-row { transition:background .2s; }
        .notif-row.unread { border-left:3px solid #00d4aa; background:rgba(0,212,170,.04); }
        .notif-row.read   { border-left:3px solid transparent; }
        .notif-row:hover  { background:rgba(255,255,255,.04); }
    </style>
</head>
<body>
<!-- Sidebar -->
<div class="admin-sidebar">
    <div class="p-6 border-b border-[#00d4aa]/10">
        <span class="text-white font-bold text-lg">Admin Panel</span>
    </div>
    <nav class="py-4">
        <a href="index.php"            class="sidebar-link">Dashboard</a>
        <a href="users/index.php"      class="sidebar-link">Users</a>
        <a href="commissions/index.php"class="sidebar-link">Commissions</a>
        <a href="gallery/index.php"    class="sidebar-link">Gallery</a>
        <a href="referrals/index.php"  class="sidebar-link">Referrals</a>
        <a href="testimonials/index.php"class="sidebar-link">Testimonials</a>
        <a href="analytics/index.php"  class="sidebar-link">Analytics</a>
        <a href="settings/index.php"   class="sidebar-link">Settings</a>
        <a href="notifications.php"    class="sidebar-link active">
            Notifications
            <?php if ($unread > 0): ?>
                <span style="background:#ff4757;color:#fff;font-size:10px;font-weight:700;
                             padding:1px 7px;border-radius:9999px;margin-left:auto;">
                    <?php echo $unread; ?>
                </span>
            <?php endif; ?>
        </a>
        <?php include '../../includes/admin_notif_bell.php'; ?>
    </nav>
    <div class="absolute bottom-0 left-0 right-0 p-6 border-t border-[#00d4aa]/10">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center text-white font-bold text-sm">
                <?php echo strtoupper(substr($admin_username,0,2)); ?>
            </div>
            <div>
                <p class="text-white text-sm font-medium"><?php echo htmlspecialchars($admin_username); ?></p>
                <p class="text-gray-500 text-xs">Administrator</p>
            </div>
        </div>
        <a href="logout.php" class="text-red-400 hover:text-red-300 transition text-sm">Logout</a>
    </div>
</div>

<!-- Main -->
<div class="admin-content">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-white">Notifications</h1>
            <p class="text-gray-400 mt-1">
                <?php echo count($notifications); ?> total ·
                <span class="text-[#00d4aa]"><?php echo $unread; ?> unread</span>
            </p>
        </div>
        <?php if ($unread > 0): ?>
        <form method="POST">
            <button name="mark_all" value="1"
                    class="px-4 py-2 bg-[#00d4aa]/10 text-[#00d4aa] rounded-lg hover:bg-[#00d4aa]/20 transition text-sm font-semibold">
                ✓ Mark all read
            </button>
        </form>
        <?php endif; ?>
    </div>

    <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 overflow-hidden">
        <?php if (empty($notifications)): ?>
            <div class="py-20 text-center">
                <p class="text-5xl mb-3">🔔</p>
                <p class="text-white font-semibold">No notifications yet</p>
                <p class="text-gray-500 text-sm mt-1">New commissions and registrations will appear here.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $n):
                $icon    = $type_icons[$n['type']] ?? '📌';
                $is_new  = !$n['is_read'];
                $row_cls = $is_new ? 'unread' : 'read';
                $dest    = $n['link'] ?: '#';
            ?>
            <div class="notif-row <?php echo $row_cls; ?> flex items-start gap-4 p-5
                        border-b border-[#00d4aa]/5 last:border-b-0">
                <!-- Icon -->
                <div class="w-10 h-10 rounded-full bg-[#1a1a1a] border border-[#00d4aa]/10
                            flex items-center justify-center text-xl flex-shrink-0">
                    <?php echo $icon; ?>
                </div>

                <!-- Body -->
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-<?php echo $is_new ? 'semibold text-white' : 'normal text-gray-300'; ?>">
                                <?php echo htmlspecialchars($n['title']); ?>
                                <?php if ($is_new): ?>
                                    <span class="ml-2 px-1.5 py-0.5 text-[10px] font-bold rounded
                                                 bg-[#00d4aa]/15 text-[#00d4aa]">NEW</span>
                                <?php endif; ?>
                            </p>
                            <p class="text-xs text-gray-500 mt-1 leading-relaxed">
                                <?php echo htmlspecialchars($n['message']); ?>
                            </p>
                            <?php if ($n['source_username']): ?>
                                <p class="text-xs text-gray-600 mt-1">
                                    by <span class="text-gray-500"><?php echo htmlspecialchars($n['source_username']); ?></span>
                                </p>
                            <?php endif; ?>
                        </div>
                        <span class="text-xs text-gray-600 whitespace-nowrap flex-shrink-0">
                            <?php echo time_ago($n['created_at']); ?>
                        </span>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center gap-3 mt-3">
                        <?php if ($dest !== '#'): ?>
                            <a href="<?php echo htmlspecialchars($dest); ?>"
                               onclick="markReadSilent(<?php echo (int)$n['id']; ?>)"
                               class="text-xs text-[#00d4aa] hover:text-white transition font-medium">
                                View →
                            </a>
                        <?php endif; ?>
                        <?php if ($is_new): ?>
                            <a href="notifications.php?read=<?php echo (int)$n['id']; ?>"
                               class="text-xs text-gray-500 hover:text-gray-300 transition">
                                Mark read
                            </a>
                        <?php endif; ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this notification?')">
                            <input type="hidden" name="delete_id" value="<?php echo (int)$n['id']; ?>">
                            <button type="submit"
                                    class="text-xs text-gray-600 hover:text-red-400 transition">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function markReadSilent(id) {
    fetch('<?php echo BASE_URL; ?>/public/api/admin_notifications.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'action=mark_read&id=' + id
    });
}
</script>
</body>
</html>
