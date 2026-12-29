<?php
require_once '../includes/config.php';
require_once '../includes/notify.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get admin user as artist
$stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
$admin = $stmt->fetch();
if ($admin) {
    $artist_id = $admin['id'];
} else {
    $artist_id = 1;
}

// Check if user has a pending referral from registration
$referrer_id = null;
$referral_code = null;
if (isset($_SESSION['pending_referrer']) && isset($_SESSION['pending_referral_code'])) {
    $referrer_id = $_SESSION['pending_referrer'];
    $referral_code = $_SESSION['pending_referral_code'];
}

// Get user's referral discount balance
$stmt = $pdo->prepare("SELECT discount_balance FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$discount_balance = (float)($stmt->fetch()['discount_balance'] ?? 0);
// Each discount = $5, non-stackable per commission
$discount_available = ($discount_balance >= 5.00);
$discount_per_use = 5.00;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $client_name = isset($_POST['client_name']) ? sanitize($_POST['client_name']) : '';
    $commission_style = isset($_POST['commission_style']) ? sanitize($_POST['commission_style']) : '';
    $commission_type = isset($_POST['commission_type']) ? sanitize($_POST['commission_type']) : '';
    $characters = isset($_POST['characters']) ? (int)$_POST['characters'] : 1;
    $background = isset($_POST['background']) ? sanitize($_POST['background']) : 'no';
    $description = isset($_POST['description']) ? sanitize($_POST['description']) : '';
    $discord_username = isset($_POST['discord_username']) ? sanitize($_POST['discord_username']) : '';
    $reference_images = isset($_POST['reference_images']) ? json_decode($_POST['reference_images'], true) : [];
    $use_discount = (isset($_POST['use_discount']) && $_POST['use_discount'] === '1') ? true : false;
    
    // Calculate price
    $style_prices = ['sketch' => 10, 'flat' => 14, 'render' => 18, 'chibi' => 10];
    $type_prices = ['headshot' => 0, 'halfbody' => 3, 'fullbody' => 5];
    $char_add_prices = ['sketch' => 2, 'flat' => 4, 'render' => 6, 'chibi' => 4];
    $bg_price = ($background == 'yes') ? 5 : 0;
    
    $base_price = $style_prices[$commission_style] ?? 0;
    $type_price = ($commission_style != 'chibi') ? ($type_prices[$commission_type] ?? 0) : 0;
    $char_price = ($characters > 1) ? ($char_add_prices[$commission_style] ?? 0) * ($characters - 1) : 0;
    $total_price = $base_price + $type_price + $char_price + $bg_price;
    
    // Apply discount if available — exactly $5 per commission, non-stackable
    $discount_applied = 0;
    if ($use_discount && $discount_balance >= 5.00) {
        $discount_applied = min(5.00, $total_price);
        $total_price -= $discount_applied;
    }
    
    // Validation
    if (empty($client_name)) {
        $errors[] = "Client name is required";
    }
    if (empty($commission_style)) {
        $errors[] = "Commission style is required";
    }
    if ($commission_style != 'chibi' && empty($commission_type)) {
        $errors[] = "Commission type is required";
    }
    if ($characters < 1 || $characters > 5) {
        $errors[] = "Number of characters must be between 1 and 5";
    }
    if (empty($description)) {
        $errors[] = "Description is required";
    }
    if (strlen($description) < 50) {
        $errors[] = "Please provide a detailed description (at least 50 characters)";
    }
    if (empty($discord_username)) {
        $errors[] = "Discord username is required so I can reach you";
    }
    
    if (empty($errors)) {
        try {
            $order_number = 'ORD-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            $stmt = $pdo->prepare("INSERT INTO commissions 
                (client_id, artist_id, order_number, service_type, package, title, description, 
                 status, reference_images, notes, created_at, price_estimate) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)");
            
            $notes = "Client: $client_name\nType: $commission_type\nStyle: $commission_style\nCharacters: $characters\nBackground: $background\nDiscord: $discord_username";
            if ($referrer_id) {
                $notes .= "\nReferred by: " . $referral_code;
            }
            if ($discount_applied > 0) {
                $notes .= "\nDiscount applied: $$discount_applied";
            }
            
            $stmt->execute([
                $user_id, 
                $artist_id, 
                $order_number, 
                $commission_style, 
                $commission_type, 
                'Commission Order', 
                $description, 
                'pending', 
                json_encode($reference_images), 
                $notes,
                $total_price
            ]);
            
            $commission_id = $pdo->lastInsertId();
            
            // Auto-upgrade role
            if ($commission_id) {
                $stmt = $pdo->prepare("UPDATE users SET role = 'client' WHERE id = ? AND role = 'new_client'");
                $stmt->execute([$user_id]);
                
                // Update discount balance if used
                if ($discount_applied > 0) {
                    $stmt = $pdo->prepare("UPDATE users SET discount_balance = discount_balance - ? WHERE id = ?");
                    $stmt->execute([$discount_applied, $user_id]);
                }

                // ── Notify admin of new commission ───────────────────────────
                notify_admin(
                    $pdo,
                    'new_commission',
                    '🎨 New Commission Submitted',
                    'Client ' . htmlspecialchars($client_name) . ' submitted ' . $order_number .
                    ' (' . ucfirst($commission_style) . ' · $' . number_format($total_price, 2) . ')',
                    $user_id,
                    $commission_id,
                    'commission',
                    BASE_URL . '/public/admin/commissions/index.php'
                );
                
                // ============================================================
                // AUTO-COMPLETE REFERRAL: If this user was referred by someone
                // and this is their FIRST commission, mark the referral complete
                // and automatically credit $5 to the referrer.
                // ============================================================
                $stmt = $pdo->prepare("
                    SELECT id, referrer_id FROM referrals 
                    WHERE referred_id = ? AND status = 'pending'
                    LIMIT 1
                ");
                $stmt->execute([$user_id]);
                $pending_referral = $stmt->fetch();

                if ($pending_referral) {
                    // Mark referral completed
                    $stmt = $pdo->prepare("UPDATE referrals SET status = 'completed', used_at = NOW() WHERE id = ?");
                    $stmt->execute([$pending_referral['id']]);

                    // Credit $5 discount to the referrer
                    $stmt = $pdo->prepare("UPDATE users SET discount_balance = discount_balance + 5.00 WHERE id = ?");
                    $stmt->execute([$pending_referral['referrer_id']]);
                }

                // Clear session referral flags
                unset($_SESSION['pending_referrer']);
                unset($_SESSION['pending_referral_code']);
            }
            
            redirect('ticket.php');
            exit();
            
        } catch (PDOException $e) {
            $errors[] = "Order failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>Commission - JustYourMel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; }
        .input-focus:focus { border-color: #00d4aa !important; box-shadow: 0 0 0 3px rgba(0,212,170,0.1) !important; }
        
        .option-btn {
            padding: 12px 20px;
            border: 2px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            background: rgba(255,255,255,0.03);
            color: #6b7280;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            font-weight: 500;
            width: 100%;
        }
        .option-btn:hover {
            border-color: rgba(0,212,170,0.3);
            color: #fff;
            background: rgba(255,255,255,0.05);
        }
        .option-btn.active {
            border-color: #00d4aa;
            background: rgba(0,212,170,0.12);
            color: #00d4aa;
            box-shadow: 0 0 40px rgba(0,212,170,0.05);
        }
        .option-btn.inactive {
            opacity: 0.3;
            filter: grayscale(0.5);
        }
        .option-btn .price-tag {
            display: block;
            font-size: 0.75rem;
            color: #00d4aa;
            font-weight: 600;
            margin-top: 4px;
        }
        .option-btn.inactive .price-tag {
            color: #4a4a4a;
        }
        
        .receipt-item { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .receipt-total { font-size: 1.5rem; font-weight: 700; color: #00d4aa; }
        
        .discord-banner {
            background: linear-gradient(135deg, #5865F2, #4752C4);
            border-radius: 12px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
        }
        .discord-banner:hover { transform: scale(1.02); box-shadow: 0 8px 30px rgba(88,101,242,0.3); }
        .image-preview { position: relative; transition: all 0.3s ease; }
        .image-preview:hover { transform: scale(1.05); }
        .image-preview:hover .remove-btn { display: flex; }
        .remove-btn {
            display: none;
            position: absolute;
            top: -8px;
            right: -8px;
            width: 24px;
            height: 24px;
            background: #ff4757;
            color: white;
            border-radius: 50%;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            border: 2px solid #0a0a0a;
        }
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(10px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content { max-width: 500px; width: 90%; }
        .sticky-receipt { position: sticky; top: 80px; }
        .example-text { color: #6b6b6b; font-size: 0.8rem; margin-top: 4px; }
        .example-text span { color: #00d4aa; }
        .warning-box {
            background: rgba(255,71,87,0.08);
            border: 1px solid rgba(255,71,87,0.2);
            border-radius: 8px;
            padding: 12px 16px;
        }
        .type-disabled {
            opacity: 0.4;
            pointer-events: none;
        }
        @media (max-width: 768px) {
            .sticky-receipt { position: relative; top: 0; }
        }
    </style>
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="pt-24 pb-12 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Form Column -->
                <div class="lg:col-span-2">
                    <div class="mb-8">
                        <h1 class="text-3xl sm:text-4xl font-bold text-white">Commission Request</h1>
                        <p class="text-gray-400 mt-2">Fill out the form below to request a custom artwork</p>
                    </div>

                    <!-- Discord Banner -->
                    <div class="discord-banner mb-8">
                        <div class="text-3xl">💬</div>
                        <div>
                            <p class="text-white font-semibold">Reach me out on Discord</p>
                            <p class="text-white/80 text-sm">Add me: <span class="font-bold">justyourmel</span></p>
                        </div>
                        <button onclick="copyDiscord()" class="ml-auto px-4 py-2 bg-white/20 text-white rounded-lg hover:bg-white/30 transition text-sm font-semibold">
                            Copy Discord
                        </button>
                    </div>

                    <!-- Error Messages -->
                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-lg mb-6">
                            <?php foreach($errors as $error): ?>
                                <p class="text-sm">• <?php echo htmlspecialchars($error); ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form id="commissionForm" method="POST" action="" class="space-y-6">
                        <input type="hidden" name="place_order" value="1">
                        <input type="hidden" name="reference_images" id="referenceImagesInput" value="[]">
                        <input type="hidden" name="commission_style" id="commission_style" value="">
                        <input type="hidden" name="commission_type" id="commission_type" value="">
                        <input type="hidden" name="background" id="background" value="no">
                        <input type="hidden" name="characters" id="charactersInput" value="1">

                        <!-- Client Name -->
                        <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6">
                            <label class="text-gray-300 text-sm font-medium block mb-2">Client's Name *</label>
                            <input type="text" name="client_name" required 
                                   value="<?php echo htmlspecialchars($user['username']); ?>"
                                   class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus">
                            <p class="example-text">Example: <span>kurtcalvin</span></p>
                        </div>

                        <!-- Commission Style -->
                        <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6" id="styleSection">
                            <label class="text-gray-300 text-sm font-medium block mb-2">What kind of commission style? *</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-2">
                                <button type="button" class="option-btn" data-value="sketch" data-category="style">Sketch<span class="price-tag">$10</span></button>
                                <button type="button" class="option-btn" data-value="flat" data-category="style">Flat Color<span class="price-tag">$14</span></button>
                                <button type="button" class="option-btn" data-value="render" data-category="style">Rendered<span class="price-tag">$18</span></button>
                                <button type="button" class="option-btn" data-value="chibi" data-category="style">Chibi<span class="price-tag">$10</span></button>
                            </div>
                            <p class="text-gray-500 text-xs mt-2">Line art / no color = Sketch</p>
                        </div>

                        <!-- Commission Type -->
                        <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6" id="typeSection">
                            <label class="text-gray-300 text-sm font-medium block mb-2">What kind of commission is this? <span class="text-gray-500 text-xs">(Not available for Chibi)</span></label>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-2">
                                <button type="button" class="option-btn" data-value="headshot" data-category="type">Headshot<span class="price-tag">+$0</span></button>
                                <button type="button" class="option-btn" data-value="halfbody" data-category="type">Halfbody<span class="price-tag">+$3</span></button>
                                <button type="button" class="option-btn" data-value="fullbody" data-category="type">Fullbody<span class="price-tag">+$5</span></button>
                            </div>
                        </div>

                        <!-- Number of Characters -->
                        <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6">
                            <label class="text-gray-300 text-sm font-medium block mb-2">How many characters? (Maximum 5)</label>
                            <div class="flex items-center gap-4">
                                <button type="button" onclick="updateChar(-1)" class="w-12 h-12 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white text-2xl hover:bg-white/10 transition">−</button>
                                <span id="charDisplay" class="text-3xl font-bold text-[#00d4aa] w-16 text-center">1</span>
                                <button type="button" onclick="updateChar(1)" class="w-12 h-12 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white text-2xl hover:bg-white/10 transition">+</button>
                            </div>
                            <p class="text-gray-500 text-sm mt-2">Current: <span id="charText">1</span> character(s)</p>
                            <p class="text-gray-500 text-xs mt-1">Additional characters: +$2 (Sketch), +$4 (Flat/Chibi), +$6 (Render)</p>
                        </div>

                        <!-- Background -->
                        <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6">
                            <label class="text-gray-300 text-sm font-medium block mb-2">Do you want a background?</label>
                            <div class="grid grid-cols-2 gap-3 mt-2">
                                <button type="button" class="option-btn active" data-value="no" data-category="background">No Background<span class="price-tag">+$0</span></button>
                                <button type="button" class="option-btn" data-value="yes" data-category="background">Yes Background<span class="price-tag">+$5</span></button>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6">
                            <div class="warning-box mb-4">
                                <p class="text-[#ff4757] text-sm font-medium">⚠️ Important Warning:</p>
                                <p class="text-gray-300 text-sm mt-1">Please be clear and complete when giving your description. Include details like pose, expression, background, mood, colors, and any specific references. This helps me understand your vision accurately.</p>
                            </div>
                            <label class="text-gray-300 text-sm font-medium block mb-2">Full Description of the Commission *</label>
                            <textarea name="description" rows="8" required 
                                      placeholder="Describe your commission in detail. Include:&#10;- Character description (appearance, outfit, features)&#10;- Pose and expression&#10;- Background and environment&#10;- Mood and atmosphere&#10;- Color preferences&#10;- Any specific references or inspirations"
                                      class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus"></textarea>
                            <p class="text-gray-500 text-xs mt-2">Minimum 50 characters. Be as detailed as possible.</p>
                        </div>

                        <!-- Discord Contact -->
                        <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6">
                            <label class="text-gray-300 text-sm font-medium block mb-2">Discord Username (Required) *</label>
                            <input type="text" name="discord_username" required 
                                   placeholder="username#1234"
                                   class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus">
                            <p class="text-gray-500 text-sm mt-2">💬 Please enter your full Discord username with tag so I can reach you.</p>
                        </div>

                        <!-- Image Upload -->
                        <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6">
                            <label class="text-gray-300 text-sm font-medium block mb-2">Add Reference Images</label>
                            <p class="text-gray-500 text-sm mb-4">Upload up to 10 reference images (JPG, PNG, GIF)</p>
                            <div class="border-2 border-dashed border-[#00d4aa]/20 rounded-xl p-8 text-center hover:border-[#00d4aa]/40 transition">
                                <input type="file" id="imageUpload" accept="image/*" multiple class="hidden" onchange="handleImageUpload(event)">
                                <button type="button" onclick="document.getElementById('imageUpload').click()" class="px-6 py-3 bg-white/5 text-gray-300 rounded-lg hover:bg-white/10 transition">
                                    <svg class="w-6 h-6 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                    Choose Images
                                </button>
                                <p class="text-gray-500 text-xs mt-2">You can select multiple files at once</p>
                            </div>
                            <div id="imagePreviewContainer" class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-4"></div>
                            <p id="imageCount" class="text-gray-500 text-xs mt-2">0 / 10 images uploaded</p>
                        </div>

                        <!-- Discount Section - replaced by receipt button, hidden input stays -->
                        <input type="hidden" name="use_discount" id="use_discount" value="0">

                        <!-- Important Note -->
                        <div class="bg-[#111111] rounded-2xl border border-[#ff4757]/20 p-6">
                            <p class="text-[#ff4757] text-sm font-medium">📌 IMPORTANT NOTE:</p>
                            <p class="text-gray-300 text-sm mt-2">If you want a custom commission or a different type, please contact me on Discord to discuss it!</p>
                            <div class="mt-3 flex items-center gap-3">
                                <span class="text-[#5865F2] font-bold">Discord:</span>
                                <span class="text-white">justyourmel</span>
                                <button onclick="copyDiscord()" class="px-3 py-1 bg-[#5865F2] text-white rounded-lg text-xs hover:bg-[#4752C4] transition">Copy</button>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="w-full py-4 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-xl font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition transform hover:scale-[1.02] text-lg">
                            Place Order
                        </button>
                    </form>
                </div>

                <!-- Receipt Column -->
                <div class="lg:col-span-1">
                    <div class="sticky-receipt">
                        <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-6">
                            <h2 class="text-white font-bold text-lg mb-4">🧾 Receipt</h2>
                            <div id="receiptItems">
                                <div class="receipt-item"><span class="text-gray-400">Style</span><span class="text-gray-300" id="receiptStyle">Not selected</span></div>
                                <div class="receipt-item"><span class="text-gray-400">Type</span><span class="text-gray-300" id="receiptType">Not selected</span></div>
                                <div class="receipt-item"><span class="text-gray-400">Characters</span><span class="text-gray-300" id="receiptChars">1</span></div>
                                <div class="receipt-item"><span class="text-gray-400">Background</span><span class="text-gray-300" id="receiptBg">No</span></div>
                                <div class="receipt-item pb-2"><span class="text-gray-400">Discount</span><span class="text-[#00d4aa]" id="receiptDiscount">-$0.00</span></div>
                            </div>
                            <div class="mt-4 pt-4 border-t border-[#00d4aa]/20">
                                <div class="flex justify-between items-center mb-4">
                                    <span class="text-white font-semibold">Total</span>
                                    <span class="receipt-total" id="receiptTotal">$0.00</span>
                                </div>

                                <!-- Referral Discount Button -->
                                <?php
                                    $avail_count = floor($discount_balance / 5);
                                ?>
                                <?php if($avail_count > 0): ?>
                                    <button type="button" id="discountBtn" onclick="toggleDiscount()"
                                            class="w-full py-3 rounded-xl font-semibold text-sm transition-all duration-300 border-2 mb-3"
                                            style="border-color: #6c5ce7; background: rgba(108,92,231,0.1); color: #6c5ce7;">
                                        🎟 Use Referral Discount &nbsp;·&nbsp; <?php echo $avail_count; ?> available
                                    </button>
                                <?php else: ?>
                                    <button type="button" disabled
                                            class="w-full py-3 rounded-xl font-semibold text-sm mb-3 border-2 cursor-not-allowed"
                                            style="border-color: rgba(255,255,255,0.08); background: rgba(255,255,255,0.02); color: #4b5563;">
                                        🎟 No Referral Discounts
                                    </button>
                                <?php endif; ?>

                                <p class="text-gray-500 text-xs text-center">Prices are estimates and may vary based on complexity</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmModal" class="modal">
        <div class="modal-content bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-8">
            <div class="text-center">
                <div class="w-20 h-20 mx-auto bg-[#00d4aa]/10 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-10 h-10 text-[#00d4aa]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <h3 class="text-2xl font-bold text-white mb-2">Are you sure?</h3>
                <p class="text-gray-400 mb-6">Please review your commission details before submitting.</p>
                <div class="bg-[#1a1a1a] rounded-xl p-4 text-left space-y-2 text-sm text-gray-300 mb-6">
                    <p><span class="text-gray-500">Style:</span> <span id="confirmStyle" class="text-white"></span></p>
                    <p><span class="text-gray-500">Type:</span> <span id="confirmType" class="text-white"></span></p>
                    <p><span class="text-gray-500">Characters:</span> <span id="confirmChars" class="text-white"></span></p>
                    <p><span class="text-gray-500">Background:</span> <span id="confirmBg" class="text-white"></span></p>
                    <p><span class="text-gray-500">Total Price:</span> <span id="confirmTotal" class="text-[#00d4aa] font-bold"></span></p>
                </div>
                <div class="flex gap-3">
                    <button onclick="closeModal()" class="flex-1 px-6 py-3 bg-white/5 text-gray-300 rounded-lg hover:bg-white/10 transition">Cancel</button>
                    <button onclick="submitForm()" class="flex-1 px-6 py-3 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg font-semibold hover:shadow-lg transition">Confirm Order</button>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        // ============================================
        // PRICE CONFIGURATION
        // ============================================
        const priceConfig = {
            style: { sketch: 10, flat: 14, render: 18, chibi: 10 },
            type: { headshot: 0, halfbody: 3, fullbody: 5 },
            extraChar: { sketch: 2, flat: 4, render: 6, chibi: 4 },
            bg: { no: 0, yes: 5 }
        };

        // ============================================
        // SELECTED VALUES
        // ============================================
        let selected = {
            style: '',
            type: '',
            characters: 1,
            background: 'no'
        };
        
        // Flag to bypass the submit event listener when actually submitting
        let isSubmitting = false;

        // ============================================
        // SELECT OPTION - FIXED WITH DIRECT EVENT BINDING
        // ============================================
        function selectOption(category, value, button) {
            // Find all sibling option-btn buttons in the same grid container
            var grid = button.parentElement;
            var allButtons = grid.querySelectorAll('.option-btn');
            
            // Remove active/inactive from all
            allButtons.forEach(function(btn) {
                btn.classList.remove('active', 'inactive');
            });
            
            // Set clicked as active, dim others
            button.classList.add('active');
            allButtons.forEach(function(btn) {
                if (btn !== button) {
                    btn.classList.add('inactive');
                }
            });
            
            // Update selected value
            selected[category] = value;
            
            // Update hidden inputs
            if (category === 'style') {
                document.getElementById('commission_style').value = value;
                var typeSection = document.getElementById('typeSection');
                if (value === 'chibi') {
                    typeSection.classList.add('type-disabled');
                    document.getElementById('commission_type').value = '';
                    var typeBtns = typeSection.querySelectorAll('.option-btn');
                    typeBtns.forEach(function(btn) {
                        btn.classList.remove('active', 'inactive');
                    });
                    selected.type = '';
                } else {
                    typeSection.classList.remove('type-disabled');
                }
            } else if (category === 'type') {
                document.getElementById('commission_type').value = value;
            } else if (category === 'background') {
                document.getElementById('background').value = value;
            }
            
            updateReceipt();
        }

        // ============================================
        // CHARACTER COUNTER
        // ============================================
        function updateChar(change) {
            var current = parseInt(document.getElementById('charDisplay').textContent);
            current = Math.max(1, Math.min(5, current + change));
            document.getElementById('charDisplay').textContent = current;
            document.getElementById('charText').textContent = current;
            document.getElementById('charactersInput').value = current;
            selected.characters = current;
            updateReceipt();
        }

        // ============================================
        // COPY DISCORD
        // ============================================
        function copyDiscord() {
            var discord = 'justyourmel';
            navigator.clipboard.writeText(discord).then(function() {
                var btns = document.querySelectorAll('[onclick="copyDiscord()"]');
                btns.forEach(function(btn) {
                    var original = btn.textContent;
                    btn.textContent = '✅ Copied!';
                    setTimeout(function() { btn.textContent = original; }, 2000);
                });
            });
        }

        // ============================================
        // DISCOUNT STATE
        // ============================================
        var discountActive = false;
        var discountAvailCount = <?php echo $avail_count; ?>;

        function toggleDiscount() {
            if (discountAvailCount <= 0) return;
            discountActive = !discountActive;

            var btn = document.getElementById('discountBtn');
            if (discountActive) {
                btn.style.borderColor = '#00d4aa';
                btn.style.background  = 'rgba(0,212,170,0.15)';
                btn.style.color       = '#00d4aa';
                btn.textContent       = '✅ Discount Applied · -$5.00';
            } else {
                btn.style.borderColor = '#6c5ce7';
                btn.style.background  = 'rgba(108,92,231,0.1)';
                btn.style.color       = '#6c5ce7';
                btn.textContent       = '🎟 Use Referral Discount · ' + discountAvailCount + ' available';
            }

            // Update hidden input
            document.getElementById('use_discount').value = discountActive ? '1' : '0';
            updateReceipt();
        }

        // ============================================
        // UPDATE RECEIPT
        // ============================================
        function updateReceipt() {
            var style = selected.style || '';
            var type  = selected.type  || '';
            var chars = selected.characters || 1;
            var bg    = selected.background || 'no';

            var stylePrice    = priceConfig.style[style] || 0;
            var typePrice     = (style !== 'chibi') ? (priceConfig.type[type] || 0) : 0;
            var extraCharPrice = (chars > 1) ? (priceConfig.extraChar[style] || 0) * (chars - 1) : 0;
            var bgPrice       = priceConfig.bg[bg] || 0;
            var subtotal      = stylePrice + typePrice + extraCharPrice + bgPrice;

            var discount = 0;
            if (discountActive && subtotal >= 5) {
                discount = 5;
            }
            var total = subtotal - discount;

            document.getElementById('receiptStyle').textContent    = style ? style.charAt(0).toUpperCase() + style.slice(1) : 'Not selected';
            document.getElementById('receiptType').textContent     = style === 'chibi' ? 'N/A (Chibi)' : (type ? type.charAt(0).toUpperCase() + type.slice(1) : 'Not selected');
            document.getElementById('receiptChars').textContent    = chars;
            document.getElementById('receiptBg').textContent       = bg === 'yes' ? 'Yes (+$5)' : 'No';
            document.getElementById('receiptDiscount').textContent = discount > 0 ? '-$' + discount.toFixed(2) : '-$0.00';
            document.getElementById('receiptTotal').textContent    = '$' + total.toFixed(2);

            // Sync confirm modal
            document.getElementById('confirmStyle').textContent = style ? style.charAt(0).toUpperCase() + style.slice(1) : 'Not selected';
            document.getElementById('confirmType').textContent  = style === 'chibi' ? 'N/A (Chibi)' : (type ? type.charAt(0).toUpperCase() + type.slice(1) : 'Not selected');
            document.getElementById('confirmChars').textContent = chars;
            document.getElementById('confirmBg').textContent    = bg === 'yes' ? 'Yes (+$5)' : 'No';
            document.getElementById('confirmTotal').textContent = '$' + total.toFixed(2);
        }

        // ============================================
        // IMAGE UPLOAD
        // ============================================
        var uploadedImages = [];
        var maxImages = 10;

        function handleImageUpload(event) {
            var files = event.target.files;
            var remaining = maxImages - uploadedImages.length;
            if (files.length > remaining) {
                alert('You can only upload ' + remaining + ' more images. Maximum is 10.');
                return;
            }
            for (var i = 0; i < files.length; i++) {
                var file = files[i];
                if (file.size > 5 * 1024 * 1024) {
                    alert('Image "' + file.name + '" is too large. Maximum size is 5MB.');
                    continue;
                }
                var reader = new FileReader();
                reader.onload = function(e) {
                    uploadedImages.push({ name: file.name, data: e.target.result });
                    updateImagePreview();
                };
                reader.readAsDataURL(file);
            }
            event.target.value = '';
        }

        function removeImage(index) {
            uploadedImages.splice(index, 1);
            updateImagePreview();
        }

        function updateImagePreview() {
            var container = document.getElementById('imagePreviewContainer');
            var countDisplay = document.getElementById('imageCount');
            container.innerHTML = '';
            uploadedImages.forEach(function(image, index) {
                var div = document.createElement('div');
                div.className = 'image-preview relative';
                div.innerHTML = '<img src="' + image.data + '" alt="' + image.name + '" class="w-full aspect-square object-cover rounded-lg border border-[#00d4aa]/10"><div class="remove-btn" onclick="removeImage(' + index + ')">×</div>';
                container.appendChild(div);
            });
            countDisplay.textContent = uploadedImages.length + ' / 10 images uploaded';
            document.getElementById('referenceImagesInput').value = JSON.stringify(uploadedImages.map(function(img) { return img.data; }));
        }

        // ============================================
        // CONFIRM & SUBMIT
        // ============================================
        function confirmOrder() {
            var style = document.getElementById('commission_style').value;
            var type = document.getElementById('commission_type').value;
            var discord = document.querySelector('input[name="discord_username"]').value;
            
            if (!style || (!type && style !== 'chibi') || !discord) {
                alert('Please fill in all required fields.');
                return false;
            }
            
            document.getElementById('confirmStyle').textContent = style.charAt(0).toUpperCase() + style.slice(1);
            document.getElementById('confirmType').textContent = style === 'chibi' ? 'N/A (Chibi)' : type.charAt(0).toUpperCase() + type.slice(1);
            document.getElementById('confirmChars').textContent = document.getElementById('charDisplay').textContent;
            document.getElementById('confirmBg').textContent = document.getElementById('background').value === 'yes' ? 'Yes (+$5)' : 'No';
            document.getElementById('confirmTotal').textContent = document.getElementById('receiptTotal').textContent;
            
            document.getElementById('confirmModal').classList.add('active');
            return false;
        }

        function closeModal() {
            document.getElementById('confirmModal').classList.remove('active');
        }

        function submitForm() {
            closeModal();
            isSubmitting = true;
            document.getElementById('commissionForm').submit();
        }

        // ============================================
        // EVENT LISTENERS
        // ============================================
        document.addEventListener('DOMContentLoaded', function() {
            // Style buttons
            document.querySelectorAll('#styleSection .option-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    selectOption(this.dataset.category, this.dataset.value, this);
                });
            });
            
            // Type buttons
            document.querySelectorAll('#typeSection .option-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    selectOption(this.dataset.category, this.dataset.value, this);
                });
            });
            
            // Background buttons
            document.querySelectorAll('[data-category="background"]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    selectOption(this.dataset.category, this.dataset.value, this);
                });
            });
            
            // Initialize background: "No" is pre-selected, mark "Yes" as inactive
            var bgBtns = document.querySelectorAll('[data-category="background"]');
            bgBtns.forEach(function(btn) {
                if (btn.dataset.value !== 'no') {
                    btn.classList.add('inactive');
                }
            });
            selected.background = 'no';
            document.getElementById('background').value = 'no';
            
            // Update receipt on page load
            updateReceipt();
        });

        // Close modal with ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeModal();
        });

        // Close modal on click outside
        document.getElementById('confirmModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        // Form submit
        document.getElementById('commissionForm').addEventListener('submit', function(e) {
            if (isSubmitting) return; // allow real submit through
            e.preventDefault();
            confirmOrder();
        });
    </script>
</body>
</html>