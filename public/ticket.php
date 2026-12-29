<?php
require_once '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get all commissions for this user with ticket numbers
$stmt = $pdo->prepare("SELECT * FROM commissions WHERE client_id = ? ORDER BY created_at ASC");
$stmt->execute([$user_id]);
$commissions = $stmt->fetchAll();

// Get the first ticket in queue (for display)
$stmt = $pdo->prepare("SELECT * FROM commissions WHERE status = 'pending' OR status = 'accepted' ORDER BY created_at ASC LIMIT 1");
$stmt->execute();
$first_in_queue = $stmt->fetch();

// Get total count in queue
$stmt = $pdo->query("SELECT COUNT(*) as total FROM commissions WHERE status = 'pending' OR status = 'accepted'");
$total_in_queue = $stmt->fetch()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>Commission Queue - JustYourMel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; }
        .ticket-card {
            background: #111111;
            border: 1px solid rgba(0, 212, 170, 0.1);
            border-radius: 16px;
            padding: 24px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .ticket-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #00d4aa, #006b5e);
        }
        .ticket-number {
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, #00d4aa, #006b5e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .status-badge {
            padding: 4px 16px;
            border-radius: 9999px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-pending { background: #fdcb6e20; color: #fdcb6e; }
        .status-accepted { background: #00d4aa20; color: #00d4aa; }
        .status-in_progress { background: #0984e320; color: #0984e3; }
        .status-completed { background: #00b89420; color: #00b894; }
        .status-cancelled { background: #ff767520; color: #ff7675; }
        .important-notice {
            background: linear-gradient(135deg, #ff475720, #ff6b6b10);
            border: 2px solid #ff4757;
            border-radius: 12px;
            padding: 16px 20px;
        }
        .pulse-border {
            animation: pulseBorder 2s ease-in-out infinite;
        }
        @keyframes pulseBorder {
            0%, 100% { border-color: #ff4757; }
            50% { border-color: #ff6b6b; box-shadow: 0 0 30px rgba(255, 71, 87, 0.2); }
        }
        .discord-banner {
            background: #5865F2;
            border-radius: 12px;
            padding: 12px 20px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .btn-home {
            transition: all 0.3s ease;
        }
        .btn-home:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 212, 170, 0.2);
        }
    </style>
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="pt-24 pb-12 px-4">
        <div class="max-w-4xl mx-auto">
            <!-- Header with Back Button -->
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-3xl sm:text-4xl font-bold text-white">Commission Queue</h1>
                    <p class="text-gray-400 mt-2">Track your position in the queue</p>
                </div>
                <a href="index.php" class="btn-home flex items-center gap-2 px-6 py-3 bg-[#00d4aa]/10 text-[#00d4aa] rounded-lg hover:bg-[#00d4aa]/20 transition border border-[#00d4aa]/20">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z"></path>
                    </svg>
                    Back to Home
                </a>
            </div>

            <!-- Important Notice -->
            <div class="important-notice pulse-border mb-8">
                <div class="flex items-start gap-4">
                    <div class="text-3xl">⚠️</div>
                    <div>
                        <h3 class="text-[#ff4757] font-bold text-lg">IMPORTANT NOTICE</h3>
                        <p class="text-gray-300 text-sm leading-relaxed">
                            PLEASE SCREENSHOT THIS PAGE AS PROOF OF YOUR QUEUE POSITION! 
                            This confirms who comes first in the commission queue.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Discord Contact -->
            <div class="bg-[#111111] rounded-2xl border border-[#5865F2]/20 p-6 mb-8">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-[#5865F2] flex items-center justify-center text-2xl">💬</div>
                        <div>
                            <p class="text-gray-400 text-sm">Reach me out on Discord</p>
                            <p class="text-white font-bold text-xl">justyourmel</p>
                        </div>
                    </div>
                    <button onclick="copyDiscord.call(this)" class="px-6 py-3 bg-[#5865F2] text-white rounded-lg font-semibold hover:bg-[#4752C4] transition flex items-center gap-2">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M20.317 4.369a19.791 19.791 0 00-4.885-1.515.074.074 0 00-.079.037c-.21.376-.444.864-.608 1.25a18.27 18.27 0 00-5.487 0 12.64 12.64 0 00-.617-1.25.077.077 0 00-.079-.037A19.736 19.736 0 003.678 4.37a.07.07 0 00-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 00.031.057 19.9 19.9 0 005.993 3.03.078.078 0 00.084-.028c.462-.63.874-1.295 1.226-1.994a.076.076 0 00-.041-.106 13.107 13.107 0 01-1.872-.892.077.077 0 01-.008-.128c.126-.094.251-.189.371-.285a.077.077 0 01.077-.01c3.93 1.793 8.18 1.793 12.062 0a.077.077 0 01.078.01c.12.096.245.19.371.285a.077.077 0 01-.006.128 13.308 13.308 0 01-1.873.892.077.077 0 00-.041.106c.352.699.764 1.364 1.226 1.994a.078.078 0 00.084.028 19.839 19.839 0 005.994-3.03.078.078 0 00.031-.057c.5-5.078-.838-9.574-3.549-13.66a.061.061 0 00-.031-.027zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.956 2.418-2.157 2.418zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.946 2.418-2.157 2.418z"/>
                        </svg>
                        Copy Discord
                    </button>
                </div>
            </div>

            <!-- Queue Status -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                <div class="ticket-card">
                    <p class="text-gray-400 text-sm">Total in Queue</p>
                    <p class="text-white text-3xl font-bold"><?php echo $total_in_queue; ?></p>
                </div>
                <div class="ticket-card">
                    <p class="text-gray-400 text-sm">Your Commissions</p>
                    <p class="text-white text-3xl font-bold"><?php echo count($commissions); ?></p>
                </div>
                <div class="ticket-card">
                    <p class="text-gray-400 text-sm">First in Queue</p>
                    <p class="text-white text-3xl font-bold">#<?php echo $first_in_queue ? str_pad($first_in_queue['id'], 4, '0', STR_PAD_LEFT) : '--'; ?></p>
                </div>
            </div>

            <!-- Commission List with Ticket Numbers -->
            <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 overflow-hidden">
                <div class="p-6 border-b border-[#00d4aa]/10">
                    <h2 class="text-white font-semibold text-lg">Your Commissions</h2>
                </div>
                
                <?php if(count($commissions) > 0): ?>
                    <div class="divide-y divide-[#00d4aa]/5">
                        <?php 
                        $position = 1;
                        foreach($commissions as $commission): 
                            $ticket_number = str_pad($commission['id'], 4, '0', STR_PAD_LEFT);
                        ?>
                            <div class="p-6 hover:bg-white/5 transition">
                                <div class="flex items-center justify-between flex-wrap gap-4">
                                    <div>
                                        <div class="flex items-center gap-3">
                                            <span class="ticket-number">#<?php echo $ticket_number; ?></span>
                                            <span class="status-badge status-<?php echo $commission['status']; ?>">
                                                <?php echo ucwords(str_replace('_', ' ', $commission['status'])); ?>
                                            </span>
                                        </div>
                                        <p class="text-gray-400 text-sm mt-1">
                                            <?php echo htmlspecialchars($commission['title'] ?? 'Commission Order'); ?>
                                        </p>
                                        <p class="text-gray-500 text-xs mt-1">
                                            Ordered: <?php echo date('F d, Y', strtotime($commission['created_at'])); ?>
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-gray-400 text-sm">Position in Queue</p>
                                        <p class="text-[#00d4aa] font-bold text-xl">#<?php echo $position; ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php 
                            $position++;
                        endforeach; 
                        ?>
                    </div>
                <?php else: ?>
                    <div class="p-12 text-center">
                        <svg class="w-16 h-16 mx-auto text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                        <p class="text-gray-400 mt-4">No commissions yet</p>
                        <a href="commission.php" class="inline-block mt-4 text-[#00d4aa] hover:text-white transition">Start your first commission →</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        function copyDiscord() {
            const discord = 'justyourmel';
            const copyBtn = this;
            navigator.clipboard.writeText(discord).then(() => {
                const originalText = copyBtn.innerHTML;
                copyBtn.innerHTML = '✅ Copied!';
                setTimeout(() => {
                    copyBtn.innerHTML = originalText;
                }, 2000);
            });
        }
    </script>
</body>
</html>