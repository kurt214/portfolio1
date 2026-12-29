<?php
require_once '../includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get all commissions for this user
$stmt = $pdo->prepare("SELECT * FROM commissions WHERE client_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$commissions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>My Commissions - JustYourMel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; }
        .status-badge {
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pending    { background: #fdcb6e20; color: #fdcb6e; }
        .status-accepted   { background: #00d4aa20; color: #00d4aa; }
        .status-in_progress{ background: #0984e320; color: #0984e3; }
        .status-revision   { background: #fd79a820; color: #fd79a8; }
        .status-completed  { background: #00b89420; color: #00b894; }
        .status-delivered  { background: #6c5ce720; color: #6c5ce7; }
        .status-cancelled  { background: #ff767520; color: #ff7675; }
    </style>
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="pt-24 pb-12 px-4">
        <div class="max-w-5xl mx-auto">

            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-white">My Commissions</h1>
                    <p class="text-gray-400 mt-1">All your commission orders</p>
                </div>
                <div class="flex gap-3">
                    <a href="dashboard.php" class="px-4 py-2 bg-white/5 text-gray-300 rounded-lg hover:bg-white/10 transition text-sm">
                        ← Dashboard
                    </a>
                    <a href="commission.php" class="px-4 py-2 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg hover:shadow-lg transition text-sm font-semibold">
                        + New Commission
                    </a>
                </div>
            </div>

            <?php if (count($commissions) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($commissions as $c): ?>
                        <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6 hover:border-[#00d4aa]/20 transition">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 flex-wrap mb-2">
                                        <span class="text-[#00d4aa] font-mono font-bold text-sm"><?php echo htmlspecialchars($c['order_number']); ?></span>
                                        <span class="status-badge status-<?php echo $c['status']; ?>">
                                            <?php echo ucwords(str_replace('_', ' ', $c['status'])); ?>
                                        </span>
                                    </div>
                                    <p class="text-white font-semibold"><?php echo htmlspecialchars($c['title'] ?? 'Commission Order'); ?></p>
                                    <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-400">
                                        <span>Style: <span class="text-gray-300"><?php echo ucfirst(htmlspecialchars($c['service_type'] ?? 'N/A')); ?></span></span>
                                        <?php if (!empty($c['package'])): ?>
                                            <span>Type: <span class="text-gray-300"><?php echo ucfirst(htmlspecialchars($c['package'])); ?></span></span>
                                        <?php endif; ?>
                                        <span>Date: <span class="text-gray-300"><?php echo date('M d, Y', strtotime($c['created_at'])); ?></span></span>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="text-[#00d4aa] font-bold text-xl">
                                        $<?php echo number_format($c['price_estimate'] ?? 0, 2); ?>
                                    </p>
                                    <p class="text-gray-500 text-xs mt-1">estimated</p>
                                </div>
                            </div>

                            <?php if (!empty($c['notes'])): ?>
                                <div class="mt-4 pt-4 border-t border-[#00d4aa]/10">
                                    <p class="text-gray-500 text-xs font-medium mb-1">Notes</p>
                                    <p class="text-gray-400 text-sm whitespace-pre-line"><?php echo htmlspecialchars($c['notes']); ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($c['description'])): ?>
                                <div class="mt-3">
                                    <p class="text-gray-500 text-xs font-medium mb-1">Description</p>
                                    <p class="text-gray-400 text-sm line-clamp-3"><?php echo htmlspecialchars($c['description']); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-16 text-center">
                    <div class="text-5xl mb-4">🎨</div>
                    <p class="text-white font-semibold text-lg">No commissions yet</p>
                    <p class="text-gray-400 mt-2 mb-6">Start your first commission to get custom artwork!</p>
                    <a href="commission.php" class="inline-block px-8 py-3 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-xl font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition">
                        Place a Commission
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>
