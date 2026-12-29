<?php
require_once '../includes/config.php';

// ── Already logged in? ───────────────────────────────────────────────────────
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? 'client';
    header('Location: ' . ($role === 'admin' ? BASE_URL . '/public/admin/index.php'
                                              : 'dashboard.php'));
    exit;
}

$error   = '';
$success = '';

// ── POST — authenticate ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim(sanitize($_POST['identifier'] ?? ''));
    $password   = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $error = 'Please enter your username/email and password.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT id, username, email, password_hash, role, is_active
                 FROM users
                 WHERE (email = ? OR username = ?)
                 LIMIT 1"
            );
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();

            if (!$user) {
                // Generic message — don't reveal whether account exists
                $error = 'Invalid credentials. Please try again.';
            } elseif (!$user['is_active']) {
                $error = 'Your account has been deactivated. Contact support.';
            } elseif (!password_verify($password, $user['password_hash'])) {
                $error = 'Invalid credentials. Please try again.';
            } else {
                // ── Successful login ──────────────────────────────────────────
                session_regenerate_id(true); // prevent session fixation

                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['user_role'] = $user['role'];

                // Update last_login timestamp
                $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
                    ->execute([$user['id']]);

                // ── Redirect by role ──────────────────────────────────────────
                $redirect = BASE_URL . '/public/';
                if ($user['role'] === 'admin') {
                    // Also set the legacy admin session flag so existing admin
                    // pages that check $_SESSION['admin_logged_in'] still work
                    // during the transition period.
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_username']  = $user['username'];
                    $redirect .= 'admin/index.php';
                } else {
                    // If a post-login redirect was stored, honour it
                    $redirect = $_SESSION['login_redirect'] ?? $redirect . 'dashboard.php';
                    unset($_SESSION['login_redirect']);
                }

                header('Location: ' . $redirect);
                exit;
            }
        } catch (PDOException $e) {
            error_log('Login error: ' . $e->getMessage());
            $error = 'A server error occurred. Please try again shortly.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — JustYourMel</title>
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>/assets/images/Icon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #0a0a0a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow: hidden;
            position: relative;
        }

        /* Background ambient glows */
        .glow {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
        }
        .glow-1 { width:500px; height:500px; top:-150px; right:-150px;
                  background:rgba(0,212,170,0.10); }
        .glow-2 { width:500px; height:500px; bottom:-150px; left:-150px;
                  background:rgba(0,107,94,0.12); }
        .glow-3 { width:700px; height:700px; top:50%; left:50%;
                  transform:translate(-50%,-50%);
                  background:rgba(0,212,170,0.04); }

        /* Card */
        .card {
            position: relative;
            width: 100%;
            max-width: 440px;
            background: #111111;
            border: 1px solid rgba(0,212,170,0.12);
            border-radius: 24px;
            padding: 44px 40px;
            box-shadow: 0 32px 80px rgba(0,0,0,0.6),
                        0 0 0 1px rgba(255,255,255,0.03);
        }
        @media (max-width: 480px) { .card { padding: 32px 24px; } }

        /* Logo area */
        .logo-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 28px;
        }
        .logo-ring-wrap {
            position: relative;
            width: 56px;
            height: 56px;
            flex-shrink: 0;
        }
        .logo-ring-wrap::before {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            border: 2.5px solid rgba(255,255,255,0.8);
            box-shadow: 0 0 20px rgba(0,212,170,0.2);
        }
        .logo-ring-wrap::after {
            content: '';
            position: absolute;
            inset: -10px;
            border-radius: 50%;
            background: rgba(0,212,170,0.07);
            filter: blur(5px);
        }
        .logo-ring-wrap img {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
            border: 2.5px solid rgba(255,255,255,0.9);
            position: relative;
            z-index: 2;
            box-shadow: 0 4px 15px rgba(0,212,170,0.25);
        }
        .logo-name {
            font-weight: 800;
            font-size: 1.5rem;
            letter-spacing: -0.5px;
        }
        .logo-name .w { color: #fff; }
        .logo-name .g {
            background: linear-gradient(135deg, #00d4aa, #006b5e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Headings */
        .heading  { color:#fff; font-size:1.6rem; font-weight:700; text-align:center; margin:0 0 6px; }
        .subhead  { color:#6b7280; font-size:0.88rem; text-align:center; margin-bottom:30px; }

        /* Alert boxes */
        .alert {
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .alert-error   { background:rgba(255,71,87,0.08);  border:1px solid rgba(255,71,87,0.25);  color:#ff4757; }
        .alert-success { background:rgba(0,212,170,0.08);  border:1px solid rgba(0,212,170,0.25);  color:#00d4aa; }
        .alert svg { flex-shrink:0; margin-top:1px; }

        /* Fields */
        .field { margin-bottom: 18px; }
        .field label {
            display: block;
            color: #d1d5db;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 7px;
            letter-spacing: 0.03em;
        }
        .field-wrap { position: relative; }
        .field-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #4b5563;
            pointer-events: none;
        }
        .field input {
            width: 100%;
            padding: 12px 14px 12px 42px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 10px;
            color: #fff;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .field input:focus {
            border-color: #00d4aa;
            box-shadow: 0 0 0 3px rgba(0,212,170,0.12);
        }
        .field input::placeholder { color: #4b5563; }

        /* Show/hide password toggle */
        .pw-toggle {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #4b5563;
            cursor: pointer;
            padding: 2px;
            transition: color .2s;
        }
        .pw-toggle:hover { color: #00d4aa; }

        /* Submit button */
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #00d4aa, #006b5e);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            letter-spacing: 0.02em;
            transition: opacity .2s, transform .15s, box-shadow .2s;
            margin-top: 4px;
        }
        .btn-submit:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            box-shadow: 0 10px 30px rgba(0,212,170,0.3);
        }
        .btn-submit:active { transform: translateY(0); opacity: 1; }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 22px 0;
            color: #374151;
            font-size: 0.75rem;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(255,255,255,0.06);
        }

        /* Footer links */
        .foot-link  { color:#6b7280; font-size:0.84rem; text-align:center; margin-top:4px; }
        .foot-link a { color:#00d4aa; text-decoration:none; font-weight:600; transition:color .2s; }
        .foot-link a:hover { color:#fff; }

        /* Back to site */
        .back { display:block; text-align:center; color:#4b5563; font-size:0.78rem;
                text-decoration:none; margin-top:16px; transition:color .2s; }
        .back:hover { color:#00d4aa; }
    </style>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
</head>
<body>
    <div class="glow glow-1"></div>
    <div class="glow glow-2"></div>
    <div class="glow glow-3"></div>

    <div class="card">

        <!-- Logo -->
        <div class="logo-row">
            <div class="logo-ring-wrap">
                <img src="<?php echo BASE_URL; ?>/assets/images/logo.png" alt="JustYourMel">
            </div>
            <span class="logo-name">
                <span class="w">Just</span><span class="g">Your</span><span class="w">Mel</span>
            </span>
        </div>

        <h1 class="heading">Welcome Back</h1>
        <p class="subhead">Sign in to your account to continue</p>

        <!-- Error -->
        <?php if ($error): ?>
        <div class="alert alert-error" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" action="" novalidate>
            <!-- Username / Email -->
            <div class="field">
                <label for="identifier">Username or Email</label>
                <div class="field-wrap">
                    <span class="field-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </span>
                    <input type="text" id="identifier" name="identifier" required
                           autocomplete="username"
                           placeholder="Enter your username or email"
                           value="<?php echo isset($_POST['identifier']) ? htmlspecialchars($_POST['identifier']) : ''; ?>">
                </div>
            </div>

            <!-- Password -->
            <div class="field">
                <label for="password">Password</label>
                <div class="field-wrap">
                    <span class="field-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0110 0v4"/>
                        </svg>
                    </span>
                    <input type="password" id="password" name="password" required
                           autocomplete="current-password"
                           placeholder="••••••••••">
                    <button type="button" class="pw-toggle" onclick="togglePw()" aria-label="Show/hide password">
                        <svg id="eye-icon" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-submit">Sign In</button>
        </form>

        <div class="divider">or</div>

        <p class="foot-link">
            Don't have an account? <a href="register.php">Create One</a>
        </p>

        <a href="<?php echo BASE_URL; ?>/public/index.php" class="back">← Back to JustYourMel</a>
    </div>

    <script>
    function togglePw() {
        var inp = document.getElementById('password');
        var ico = document.getElementById('eye-icon');
        if (inp.type === 'password') {
            inp.type = 'text';
            ico.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>';
        } else {
            inp.type = 'password';
            ico.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
        }
    }
    </script>
</body>
</html>
