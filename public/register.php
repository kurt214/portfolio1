<?php 
// Include configuration
require_once '../includes/config.php';
require_once '../includes/notify.php';

// Check if user is already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$success = false;
$referral_code_input = '';

// Check if referral code is passed via URL (from referral link)
if (isset($_GET['ref'])) {
    $referral_code_input = sanitize($_GET['ref']);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize inputs
    $username = sanitize($_POST['username'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $referral_code_input = isset($_POST['referral_code']) ? sanitize($_POST['referral_code']) : '';
    
    // Validation
    if (empty($username) || strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Check if user exists
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username]);
            
            if ($stmt->rowCount() > 0) {
                $errors[] = "Username or email already exists";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
    
    // ============================================================
    // REFERRAL RULE: Validate referral code if provided
    // ============================================================
    $referrer_id = null;
    if (!empty($referral_code_input)) {
        // Check if referral code exists and belongs to a different user
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE referral_code = ?");
        $stmt->execute([$referral_code_input]);
        $referrer = $stmt->fetch();
        
        if ($referrer) {
            $referrer_id = $referrer['id'];
        } else {
            $errors[] = "Invalid referral code. Please check and try again.";
        }
    }
    
    // If no errors, create user
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $referral_code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
            
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, referral_code, role, created_at) VALUES (?, ?, ?, ?, 'new_client', NOW())");
            $stmt->execute([$username, $email, $hashed_password, $referral_code]);
            
            $user_id = $pdo->lastInsertId();
            
            // ============================================================
            // REFERRAL: Insert referral record immediately on registration
            // ============================================================
            if (!empty($referrer_id) && $user_id) {
                // Only insert if this pair doesn't already exist
                $stmt = $pdo->prepare("SELECT id FROM referrals WHERE referrer_id = ? AND referred_id = ?");
                $stmt->execute([$referrer_id, $user_id]);
                if ($stmt->rowCount() == 0) {
                    $stmt = $pdo->prepare("INSERT INTO referrals (referrer_id, referred_id, referral_code, status, created_at) 
                                           VALUES (?, ?, ?, 'pending', NOW())");
                    $stmt->execute([$referrer_id, $user_id, $referral_code_input]);
                }
                // Also store in session so commission.php knows a referral was used (for notes)
                $_SESSION['pending_referrer'] = $referrer_id;
                $_SESSION['pending_referral_code'] = $referral_code_input;
            }
            
            // Log the user in
            $_SESSION['user_id']   = $user_id;
            $_SESSION['username']  = $username;
            $_SESSION['user_role'] = 'new_client';

            // ── Notify admin of new registration ─────────────────────────────
            notify_admin(
                $pdo,
                'new_user',
                '👤 New User Registered',
                $username . ' (' . $email . ') just created an account.',
                $user_id,
                $user_id,
                'user',
                BASE_URL . '/public/admin/users/index.php'
            );
            
            redirect('index.php');
            exit();
            
        } catch (PDOException $e) {
            $errors[] = "Registration failed: " . $e->getMessage();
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
    <title>Register - JustYourMel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #0a0a0a;
        }
        .input-focus:focus {
            border-color: #00d4aa !important;
            box-shadow: 0 0 0 3px rgba(0, 212, 170, 0.1) !important;
        }
        .referral-info {
            background: rgba(0, 212, 170, 0.05);
            border: 1px solid rgba(0, 212, 170, 0.15);
            border-radius: 8px;
            padding: 8px 12px;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
</head>
<body>
    <div class="min-h-screen flex items-center justify-center px-4 relative overflow-hidden">
        <!-- Background Effects -->
        <div class="absolute inset-0">
            <div class="absolute top-0 right-0 w-96 h-96 bg-[#00d4aa] rounded-full filter blur-3xl opacity-10"></div>
            <div class="absolute bottom-0 left-0 w-96 h-96 bg-[#006b5e] rounded-full filter blur-3xl opacity-10"></div>
        </div>
        
        <div class="relative max-w-md w-full bg-[#111111] rounded-2xl p-8 border border-[#00d4aa]/10">
            <div class="text-center mb-8">
                <div class="flex justify-center mb-4">
                    <div class="flex items-center gap-3">
                        <!-- Round logo matching header style -->
                        <div style="position:relative; width:56px; height:56px; flex-shrink:0;">
                            <div style="position:absolute; inset:-4px; border-radius:50%; border:2.5px solid rgba(255,255,255,0.8); box-shadow:0 0 20px rgba(0,212,170,0.2);"></div>
                            <div style="position:absolute; inset:-10px; border-radius:50%; background:rgba(0,212,170,0.08); filter:blur(5px);"></div>
                            <img src="../assets/images/logo.png" alt="JustYourMel"
                                 style="width:56px; height:56px; border-radius:50%; object-fit:cover; border:2.5px solid rgba(255,255,255,0.9); position:relative; z-index:2; box-shadow:0 4px 15px rgba(0,212,170,0.25);">
                        </div>
                        <!-- Logo text matching header style -->
                        <span style="font-family:'Inter',sans-serif; font-weight:700; font-size:1.4rem; letter-spacing:-0.5px;">
                            <span style="color:#ffffff;">Just</span><span style="background:linear-gradient(135deg,#00d4aa,#006b5e);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">Your</span><span style="color:#ffffff;">Mel</span>
                        </span>
                    </div>
                </div>
                <h2 class="text-3xl font-bold text-white">Create Account</h2>
                <p class="text-gray-400 mt-2">Start your artistic journey today</p>
                <?php if(!empty($referral_code_input)): ?>
                    <div class="referral-info mt-3">
                        <p class="text-[#00d4aa] text-sm">🎉 You were referred by someone!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Display Errors -->
            <?php if (!empty($errors)): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-lg mb-6">
                    <?php foreach($errors as $error): ?>
                        <p class="text-sm">• <?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Registration Form -->
            <form method="POST" action="" class="space-y-5">
                <div>
                    <label class="text-gray-300 text-sm font-medium block mb-2">Username</label>
                    <input type="text" name="username" required 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                           class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus"
                           placeholder="Choose a username">
                </div>
                
                <div>
                    <label class="text-gray-300 text-sm font-medium block mb-2">Email Address</label>
                    <input type="email" name="email" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                           class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus"
                           placeholder="your@email.com">
                </div>
                
                <div>
                    <label class="text-gray-300 text-sm font-medium block mb-2">Password</label>
                    <input type="password" name="password" required 
                           class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus"
                           placeholder="Min 6 characters">
                </div>
                
                <div>
                    <label class="text-gray-300 text-sm font-medium block mb-2">Confirm Password</label>
                    <input type="password" name="confirm_password" required 
                           class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus"
                           placeholder="Confirm your password">
                </div>

                <!-- ============================================================ -->
                <!-- REFERRAL CODE INPUT - Pre-filled if from referral link -->
                <!-- ============================================================ -->
                <div>
                    <label class="text-gray-300 text-sm font-medium block mb-2">Referral Code (Optional)</label>
                    <input type="text" name="referral_code" 
                           value="<?php echo htmlspecialchars($referral_code_input); ?>"
                           placeholder="Enter referral code if you have one"
                           class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus">
                    <p class="text-gray-500 text-sm mt-2">💡 If someone referred you, enter their referral code here.</p>
                </div>
                
                <div class="flex items-start">
                    <input type="checkbox" id="terms" required class="mt-1 w-4 h-4 bg-transparent border-[#00d4aa]/20 rounded text-[#00d4aa] focus:ring-[#00d4aa]">
                    <label for="terms" class="ml-2 text-sm text-gray-400">
                        I agree to the <a href="#" class="text-[#00d4aa] hover:text-white transition">Terms of Service</a> and <a href="#" class="text-[#00d4aa] hover:text-white transition">Privacy Policy</a>
                    </label>
                </div>
                
                <button type="submit" class="w-full py-3 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition transform hover:scale-[1.02]">
                    Create Account
                </button>
            </form>
            
            <p class="text-center text-gray-400 mt-6">
                Already have an account? 
                <a href="login.php" class="text-[#00d4aa] hover:text-white transition font-semibold">Sign In</a>
            </p>
            
            <!-- Referral Info -->
            <div class="mt-4 p-3 bg-[#1a1a1a] rounded-lg border border-[#00d4aa]/5">
                <p class="text-gray-500 text-xs text-center">📋 New users start as <span class="text-[#fdcb6e]">"New Client"</span>. 
                After your first commission, you'll become a <span class="text-[#00d4aa]">"Client"</span>!</p>
            </div>
        </div>
    </div>
</body>
</html>