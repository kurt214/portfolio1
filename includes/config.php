<?php
// ============================================================
// PORTABLE BASE PATH DETECTION
// Works both on XAMPP (localhost/porfolio1/public/...) and on
// shared hosts like InfinityFree where the repo root IS the
// domain root. No absolute /porfolio1/ URLs anywhere else.
// ============================================================
$ROOT = dirname(__DIR__); // project root (folder containing includes/)
define('BASE_PATH', $ROOT);

// BASE_URL = URL path prefix for assets, e.g. "/porfolio1" on XAMPP, "" on InfinityFree
if (!defined('BASE_URL')) {
    $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $rootFs  = str_replace('\\', '/', $ROOT);
    $prefix  = ($docRoot && strpos($rootFs, $docRoot) === 0)
        ? substr($rootFs, strlen($docRoot))
        : '';
    define('BASE_URL', rtrim($prefix, '/')); // "" or "/porfolio1"
}

// Database Configuration — EDIT THESE TWO VALUES WHEN DEPLOYING TO INFINITYFREE
// InfinityFree gives you a host like sqlXXX.infinityfree.com plus a DB name
// prefixed with your epiz/XXXX username (e.g. if0_12345_portfolio1).
// Full schema is in:  database/portfolio1_full.sql  (import this into phpMyAdmin)
define('DB_HOST', 'localhost');
define('DB_NAME', 'portfolio1');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application Configuration
define('SITE_URL', (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' .
    ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . '/public/');
define('SITE_NAME', 'JustYourMel');

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting — log everything, show nothing (prevents white-screen
// notices/warnings breaking header() redirects and JSON endpoints).
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

// Database Connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    die('Service temporarily unavailable. Please try again shortly.');
}

// Helper Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

function sanitize($input) {
    if ($input === null) {
        return '';
    }
    return htmlspecialchars(strip_tags(trim($input)));
}

// ============================================================
// ENSURE REQUIRED TABLES EXIST
// Cheap idempotent guards so a missing SQL migration can never
// produce an uncaught PDOException / white screen.
// ============================================================
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS testimonials (
        id          INT PRIMARY KEY AUTO_INCREMENT,
        user_id     INT NOT NULL,
        rating      TINYINT NOT NULL DEFAULT 5,
        content     TEXT NOT NULL,
        is_approved TINYINT(1) DEFAULT 0,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_testi_user (user_id),
        INDEX idx_testi_approved (is_approved)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id         INT PRIMARY KEY AUTO_INCREMENT,
        user_id    INT NOT NULL,
        type       VARCHAR(50) NOT NULL,
        title      VARCHAR(200) NOT NULL,
        message    TEXT NOT NULL,
        is_read    TINYINT(1) DEFAULT 0,
        link       VARCHAR(500) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_notif_user (user_id),
        INDEX idx_notif_read (is_read)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS artwork_likes (
        id         INT PRIMARY KEY AUTO_INCREMENT,
        artwork_id INT NOT NULL,
        user_id    INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uk_like (artwork_id, user_id),
        INDEX idx_like_art (artwork_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // users.role must accept 'new_client' (register.php inserts it).
    $col = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
    if ($col && stripos($col['Type'], 'new_client') === false) {
        $pdo->exec("ALTER TABLE users
            MODIFY COLUMN role ENUM('new_client','client','artist','admin')
            NOT NULL DEFAULT 'new_client'");
    }
} catch (PDOException $e) {
    error_log('Table guard failed: ' . $e->getMessage());
}
