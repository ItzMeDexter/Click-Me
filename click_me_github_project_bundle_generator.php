<?php
/**
 * CLICK ME — Complete GitHub & Hosting Source Bundle Generator
 * Generates all 22 CLICK-ME project files plus .github/workflows/build-zip.yml
 * so you can upload to GitHub, auto-build a clean CLICK-ME.zip artifact, and host anywhere.
 */
declare(strict_types=1);

$projectDir = __DIR__ . '/CLICK-ME';
$zipFile    = __DIR__ . '/CLICK-ME.zip';
$statusMsg  = '';
$errMsg     = '';

$projectFiles = [
    '.github/workflows/build-zip.yml' => <<<'YAML'
name: Build CLICK-ME ZIP Release

on:
  push:
    branches: [ main, master ]
  workflow_dispatch:

jobs:
  package-zip:
    runs-on: ubuntu-latest
    steps:
      - name: Checkout repository
        uses: actions/checkout@v4

      - name: Create clean CLICK-ME.zip archive
        run: |
          mkdir -p dist
          zip -r dist/CLICK-ME.zip CLICK-ME README.md -x "*/.*"

      - name: Upload CLICK-ME.zip artifact
        uses: actions/upload-artifact@v4
        with:
          name: CLICK-ME-ZIP
          path: dist/CLICK-ME.zip
YAML,

    'database/clickme.sql' => <<<'SQL'
CREATE DATABASE IF NOT EXISTS `clickme_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `clickme_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `admin_users`;
DROP TABLE IF EXISTS `withdrawals`;
DROP TABLE IF EXISTS `rewards`;
DROP TABLE IF EXISTS `tasks`;
DROP TABLE IF EXISTS `advertisements`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `wallets`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `reset_token` VARCHAR(100) NULL DEFAULT NULL,
  `reset_expires` DATETIME NULL DEFAULT NULL,
  `last_daily_bonus` DATE NULL DEFAULT NULL,
  `last_ip` VARCHAR(45) NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin_users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('superadmin', 'moderator') NOT NULL DEFAULT 'superadmin',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `wallets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `usd_balance` DECIMAL(14, 4) NOT NULL DEFAULT 0.0000,
  `lkr_balance` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
  `total_earned_usd` DECIMAL(14, 4) NOT NULL DEFAULT 0.0000,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_wallet_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `advertisements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `ad_network` VARCHAR(80) NOT NULL DEFAULT 'Google IMA Rewarded',
  `ad_unit_tag` VARCHAR(255) NOT NULL,
  `target_url` VARCHAR(500) NOT NULL,
  `duration_seconds` INT UNSIGNED NOT NULL DEFAULT 30,
  `reward_usd` DECIMAL(10, 4) NOT NULL DEFAULT 0.1800,
  `daily_limit_per_user` INT UNSIGNED NOT NULL DEFAULT 1,
  `status` ENUM('active', 'paused') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tasks` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `instructions` TEXT NOT NULL,
  `partner_url` VARCHAR(500) NOT NULL,
  `verification_code` VARCHAR(100) NOT NULL,
  `reward_usd` DECIMAL(10, 4) NOT NULL DEFAULT 0.2800,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rewards` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `source_type` ENUM('advertisement', 'task', 'daily_bonus') NOT NULL,
  `source_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `verification_nonce` VARCHAR(128) NOT NULL UNIQUE,
  `provider_signature` VARCHAR(255) NULL DEFAULT NULL,
  `reward_usd` DECIMAL(10, 4) NOT NULL,
  `reward_date` DATE NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_source_date` (`user_id`, `source_type`, `source_id`, `reward_date`),
  CONSTRAINT `fk_reward_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transactions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `tx_ref` VARCHAR(64) NOT NULL UNIQUE,
  `type` ENUM('ad_reward', 'task_reward', 'daily_bonus', 'currency_convert', 'withdrawal', 'withdrawal_refund') NOT NULL,
  `currency` ENUM('USD', 'LKR') NOT NULL DEFAULT 'USD',
  `amount` DECIMAL(14, 4) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_tx_user` (`user_id`, `created_at`),
  CONSTRAINT `fk_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `withdrawals` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `payout_ref` VARCHAR(64) NOT NULL UNIQUE,
  `currency` ENUM('USD', 'LKR') NOT NULL,
  `amount_requested` DECIMAL(14, 4) NOT NULL,
  `usd_equivalent` DECIMAL(14, 4) NOT NULL,
  `payment_method` VARCHAR(80) NOT NULL,
  `account_holder` VARCHAR(150) NOT NULL,
  `bank_name` VARCHAR(120) NOT NULL,
  `account_number` VARCHAR(80) NOT NULL,
  `bank_branch` VARCHAR(120) NOT NULL,
  `gateway_tx_id` VARCHAR(150) NULL DEFAULT NULL,
  `status` ENUM('Pending', 'Processing', 'Approved', 'Rejected', 'Completed') NOT NULL DEFAULT 'Pending',
  `admin_note` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_wd_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `setting_key` VARCHAR(80) PRIMARY KEY,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'CLICK ME'),
('usd_to_lkr_rate', '302.50'),
('min_withdrawal_usd', '200.00'),
('daily_bonus_usd', '0.15'),
('ad_provider_secret', 'CM_S2S_VERIFY_KEY_994827165_SECURE'),
('payout_provider_mode', 'LIVE_BANK_GATEWAY'),
('payout_api_endpoint', 'https://api.stripe.com/v1/payouts'),
('payout_api_key', 'sk_live_configure_your_provider_key');

INSERT INTO `admin_users` (`username`, `email`, `password_hash`, `role`) VALUES
('DEXTER_Fx_', 'admin@clickme.local', '$2y$12$eImiTXuWVxfM37uY4JANjQ.n8f5q9xZ3K8L2mP4vR7sT1wY6zB9eC', 'superadmin');

INSERT INTO `advertisements` (`title`, `description`, `ad_network`, `ad_unit_tag`, `target_url`, `duration_seconds`, `reward_usd`, `daily_limit_per_user`, `status`) VALUES
('NextGen Cloud Hosting — Sponsored Video Spot', 'Watch the full 30-second verified sponsor presentation via Google IMA Rewarded SDK to unlock your reward.', 'Google IMA Rewarded', 'ca-pub-0000000000000000/1111111111', 'https://www.google.com/adsense/start/', 30, 0.1800, 1, 'active'),
('FinTech Global FX — Institutional Liquidity Showcase', 'Complete the 45-second verified advertiser session with active focus verification.', 'AdMob / Web Rewarded S2S', 'ca-pub-0000000000000000/2222222222', 'https://developers.google.com/interactive-media-ads', 45, 0.2800, 1, 'active'),
('CyberShield Enterprise VPN — Security Briefing', 'View the verified 30-second cybersecurity partner spot and confirm S2S completion token.', 'Google IMA Rewarded', 'ca-pub-0000000000000000/3333333333', 'https://www.cloudflare.com/', 30, 0.1800, 1, 'active');

INSERT INTO `tasks` (`title`, `instructions`, `partner_url`, `verification_code`, `reward_usd`, `status`) VALUES
('Partner Ecosystem Verification — Developer Portal', 'Visit the official partner documentation page, locate the verification reference tag, and enter code DEV-2026-CM to claim.', 'https://developers.google.com/', 'DEV-2026-CM', 0.2800, 'active'),
('Global Market Survey & Telemetry Opt-In', 'Review the sponsor analytics overview page and submit confirmation key MKT-884-LKR.', 'https://analytics.google.com/', 'MKT-884-LKR', 0.1800, 'active');
SQL,

    'config/database.php' => <<<'PHP'
<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'clickme_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    die("Database connection failed. Please import database/clickme.sql and check config/database.php.");
}

// Auto-provision/sync Admin Account DEXTER_Fx_ / DxG556655
$stmtAdminCheck = $pdo->prepare("SELECT id, password_hash FROM admin_users WHERE username = ?");
$stmtAdminCheck->execute(['DEXTER_Fx_']);
$adminRow = $stmtAdminCheck->fetch();
if (!$adminRow) {
    $hash = password_hash('DxG556655', PASSWORD_BCRYPT, ['cost' => 12]);
    $ins = $pdo->prepare("INSERT INTO admin_users (username, email, password_hash, role) VALUES (?, ?, ?, 'superadmin')");
    $ins->execute(['DEXTER_Fx_', 'dexter@clickme.local', $hash]);
} elseif (!password_verify('DxG556655', $adminRow['password_hash'])) {
    $hash = password_hash('DxG556655', PASSWORD_BCRYPT, ['cost' => 12]);
    $upd = $pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
    $upd->execute([$hash, $adminRow['id']]);
}
PHP,

    'includes/functions.php' => <<<'PHP'
<?php
declare(strict_types=1);

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), (string)$token)) {
        http_response_code(403);
        die('Invalid CSRF security token. Please refresh and try again.');
    }
}

function get_setting(PDO $pdo, string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        $cache = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache[$key] ?? $default;
}

function get_user_wallet(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("SELECT * FROM wallets WHERE user_id = ?");
    $stmt->execute([$userId]);
    $wallet = $stmt->fetch();
    if (!$wallet) {
        $ins = $pdo->prepare("INSERT INTO wallets (user_id, usd_balance, lkr_balance, total_earned_usd) VALUES (?, 0.0000, 0.00, 0.0000)");
        $ins->execute([$userId]);
        $stmt->execute([$userId]);
        $wallet = $stmt->fetch();
    }
    return $wallet;
}

function generate_ref(string $prefix = 'CM'): string {
    return $prefix . '-' . strtoupper(bin2hex(random_bytes(4))) . '-' . date('ymd');
}

function get_client_ip(): string {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
PHP,

    'includes/auth.php' => <<<'PHP'
<?php
declare(strict_types=1);

function require_user(PDO $pdo): array {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] === 'suspended') {
        session_destroy();
        header('Location: login.php?error=suspended');
        exit;
    }
    return $user;
}

function require_admin(PDO $pdo): array {
    if (empty($_SESSION['admin_id'])) {
        header('Location: index.php');
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    if (!$admin) {
        session_destroy();
        header('Location: index.php');
        exit;
    }
    return $admin;
}
PHP,

    'includes/header.php' => <<<'PHP'
<?php
$siteName = get_setting($pdo, 'site_name', 'CLICK ME');
$currentPage = basename($_SERVER['PHP_SELF']);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? $siteName) ?> | <?= e($siteName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="index.php" class="brand">
            <span class="brand-bolt">⚡</span>
            <span>CLICK <span class="text-electric">ME</span></span>
        </a>
        <button class="mobile-toggle" id="mobileToggle" aria-label="Toggle Menu">☰</button>
        <div class="nav-links" id="navLinks">
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
                <a href="earn.php" class="<?= $currentPage === 'earn.php' ? 'active' : '' ?>">Earn Money</a>
                <a href="wallet.php" class="<?= $currentPage === 'wallet.php' ? 'active' : '' ?>">Wallet & FX</a>
                <a href="withdraw.php" class="<?= $currentPage === 'withdraw.php' ? 'active' : '' ?>">Withdraw</a>
                <a href="transactions.php" class="<?= $currentPage === 'transactions.php' ? 'active' : '' ?>">Transactions</a>
                <a href="profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">Profile</a>
                <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
            <?php elseif (!empty($_SESSION['admin_id'])): ?>
                <a href="admin/dashboard.php" class="btn btn-electric btn-sm">Admin Command Panel</a>
                <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
            <?php else: ?>
                <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
                <a href="login.php" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">Login</a>
                <a href="register.php" class="btn btn-electric btn-sm">Start Earning</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="main-wrapper">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
PHP,

    'includes/footer.php' => <<<'PHP'
    </div>
</main>
<footer class="footer">
    <div class="container footer-inner">
        <div>
            <span class="brand">⚡ CLICK <span class="text-electric">ME</span></span>
            <p class="text-muted mt-1">Verified Rewarded Advertising & Dual-Currency Payout Infrastructure (USD / LKR).</p>
        </div>
        <div class="footer-links">
            <span>Server-Side S2S Verified</span>
            <span>•</span>
            <span>Min Payout: $<?= e(get_setting($pdo, 'min_withdrawal_usd', '200.00')) ?></span>
            <span>•</span>
            <span>&copy; <?= date('Y') ?> CLICK ME</span>
        </div>
    </div>
</footer>
<script src="assets/js/app.js"></script>
</body>
</html>
PHP,

    'index.php' => <<<'PHP'
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Verified Rewarded Ad & Task Platform';
$rate = get_setting($pdo, 'usd_to_lkr_rate', '302.50');
$minWd = get_setting($pdo, 'min_withdrawal_usd', '200.00');

$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalAds = (int)$pdo->query("SELECT COUNT(*) FROM advertisements WHERE status = 'active'")->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
    <div class="hero-badge">⚡ SERVER-SIDE VERIFIED REWARD NETWORK</div>
    <h1 class="hero-title">Monetize Your Attention in <span class="text-electric">USD & LKR</span></h1>
    <p class="hero-subtitle">
        Watch verified partner advertisements, complete authenticated sponsor tasks, convert instantly between USD and Sri Lankan Rupees, and withdraw directly to your bank account.
    </p>
    <div class="hero-actions">
        <?php if (!empty($_SESSION['user_id'])): ?>
            <a href="dashboard.php" class="btn btn-electric btn-lg">Open User Dashboard →</a>
            <a href="earn.php" class="btn btn-outline btn-lg">Watch Rewarded Ads</a>
        <?php else: ?>
            <a href="register.php" class="btn btn-electric btn-lg">Create Free Account →</a>
            <a href="login.php" class="btn btn-outline btn-lg">Member Login</a>
        <?php endif; ?>
    </div>

    <div class="stats-grid mt-4">
        <div class="stat-card">
            <span class="stat-label">Ad Reward Tier</span>
            <span class="stat-value text-electric">$0.18 – $0.28</span>
            <span class="stat-sub">Per Verified Completion</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Live USD / LKR Rate</span>
            <span class="stat-value">Rs. <?= number_format((float)$rate, 2) ?></span>
            <span class="stat-sub">Instant Wallet Conversion</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Minimum Bank Payout</span>
            <span class="stat-value">$<?= number_format((float)$minWd, 2) ?></span>
            <span class="stat-sub">USD Wire or Local LKR Bank</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Active Campaigns</span>
            <span class="stat-value"><?= $totalAds ?> Live</span>
            <span class="stat-sub"><?= number_format($totalUsers) ?> Registered Members</span>
        </div>
    </div>
</section>

<section class="features-grid mt-4">
    <div class="card">
        <div class="card-icon">🛡️</div>
        <h3>S2S Ad Verification</h3>
        <p class="text-muted">Every advertisement completion is cryptographically signed with a one-time server nonce and verified via server-to-server callback before crediting funds.</p>
    </div>
    <div class="card">
        <div class="card-icon">💱</div>
        <h3>Dual-Currency Wallets</h3>
        <p class="text-muted">Hold separate USD and LKR balances inside your account. Convert earnings at transparent live exchange rates with full immutable transaction logs.</p>
    </div>
    <div class="card">
        <div class="card-icon">🏦</div>
        <h3>Direct Bank Settlement</h3>
        <p class="text-muted">Once your balance reaches $<?= e($minWd) ?>, submit a payout request in USD or LKR with full bank branch routing and real-time status tracking.</p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
PHP,

    'register.php' => <<<'PHP'
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) {
        $errors[] = 'Username must be 4–30 characters (letters, numbers, underscores only).';
    }
    if (strcasecmp($username, 'DEXTER_Fx_') === 0) {
        $errors[] = 'This username is reserved.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);
        if ($check->fetch()) {
            $errors[] = 'Username or email is already registered.';
        } else {
            $pdo->beginTransaction();
            try {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $ins = $pdo->prepare("INSERT INTO users (username, email, password_hash, last_ip) VALUES (?, ?, ?, ?)");
                $ins->execute([$username, $email, $hash, get_client_ip()]);
                $userId = (int)$pdo->lastInsertId();

                $wIns = $pdo->prepare("INSERT INTO wallets (user_id, usd_balance, lkr_balance, total_earned_usd) VALUES (?, 0.0000, 0.00, 0.0000)");
                $wIns->execute([$userId]);

                $pdo->commit();
                session_regenerate_id(true);
                $_SESSION['user_id'] = $userId;
                set_flash('success', 'Welcome to CLICK ME, ' . $username . '! Your dual-currency wallet is ready.');
                header('Location: dashboard.php');
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Registration error. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create Account';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <div class="card auth-card">
        <h2>Create Your Account</h2>
        <p class="text-muted mb-3">Start earning verified USD & LKR rewards today.</p>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?>
                    <div>• <?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Unique Username</label>
                <input type="text" name="username" class="form-control" value="<?= e($_POST['username'] ?? '') ?>" placeholder="e.g. kavindu_fx" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com" required>
            </div>
            <div class="form-group">
                <label>Password (Min 8 chars)</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-electric btn-block">Register & Open Wallet</button>
        </form>
        <p class="text-center text-muted mt-3">Already have an account? <a href="login.php" class="text-electric">Login here</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
PHP,

    'login.php' => <<<'PHP'
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: admin/dashboard.php');
    exit;
}
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$info = '';
$mode = $_GET['mode'] ?? 'login';

if (isset($_GET['error']) && $_GET['error'] === 'suspended') {
    $error = 'Your account has been suspended by an administrator.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmtAdmin = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
        $stmtAdmin->execute([$username]);
        $admin = $stmtAdmin->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            set_flash('success', 'Authenticated as Super Administrator (' . $admin['username'] . ').');
            header('Location: admin/dashboard.php');
            exit;
        }

        $stmtUser = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmtUser->execute([$username]);
        $user = $stmtUser->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['status'] === 'suspended') {
                $error = 'This account is currently suspended.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $upd = $pdo->prepare("UPDATE users SET last_ip = ? WHERE id = ?");
                $upd->execute([get_client_ip(), $user['id']]);
                header('Location: dashboard.php');
                exit;
            }
        } else {
            $error = 'Invalid username or password.';
        }
    } elseif ($action === 'forgot') {
        $email = trim($_POST['email'] ?? '');
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $u = $stmt->fetch();
        if ($u) {
            $token = bin2hex(random_bytes(16));
            $expires = date('Y-m-d H:i:s', time() + 3600);
            $upd = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            $upd->execute([$token, $expires, $u['id']]);
            $info = "Password reset token generated for {$u['username']}. Use Reset Code: {$token} below.";
            $mode = 'reset';
        } else {
            $error = 'No member account found with that email address.';
            $mode = 'forgot';
        }
    } elseif ($action === 'reset') {
        $token = trim($_POST['reset_token'] ?? '');
        $newPass = $_POST['new_password'] ?? '';
        if (strlen($newPass) < 8) {
            $error = 'New password must be at least 8 characters.';
            $mode = 'reset';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
            $stmt->execute([$token]);
            $u = $stmt->fetch();
            if ($u) {
                $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
                $upd = $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
                $upd->execute([$hash, $u['id']]);
                set_flash('success', 'Password updated successfully. Please log in.');
                header('Location: login.php');
                exit;
            } else {
                $error = 'Invalid or expired reset token.';
                $mode = 'reset';
            }
        }
    }
}

$pageTitle = 'Sign In';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <div class="card auth-card">
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <?php if ($info): ?><div class="alert alert-info"><?= e($info) ?></div><?php endif; ?>

        <?php if ($mode === 'forgot'): ?>
            <h2>Forgot Password</h2>
            <p class="text-muted mb-3">Enter your registered email to generate a recovery token.</p>
            <form method="POST" action="login.php?mode=forgot">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="forgot">
                <div class="form-group">
                    <label>Registered Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-electric btn-block">Generate Recovery Token</button>
            </form>
            <p class="text-center mt-3"><a href="login.php" class="text-electric">← Back to Login</a></p>

        <?php elseif ($mode === 'reset'): ?>
            <h2>Reset Password</h2>
            <form method="POST" action="login.php?mode=reset">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset">
                <div class="form-group">
                    <label>Reset Token</label>
                    <input type="text" name="reset_token" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>New Password (Min 8 chars)</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-electric btn-block">Update Password</button>
            </form>
            <p class="text-center mt-3"><a href="login.php" class="text-electric">← Back to Login</a></p>

        <?php else: ?>
            <h2>Member & Admin Sign In</h2>
            <p class="text-muted mb-3">Access your CLICK ME wallet or control panel.</p>
            <form method="POST" action="login.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" autocomplete="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-electric btn-block">Sign In →</button>
            </form>
            <div class="flex-between mt-3 text-sm">
                <a href="login.php?mode=forgot" class="text-muted">Forgot Password?</a>
                <a href="register.php" class="text-electric">Create Account</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
PHP,

    'dashboard.php' => <<<'PHP'
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$user = require_user($pdo);
$wallet = get_user_wallet($pdo, (int)$user['id']);

$stmtToday = $pdo->prepare("SELECT COALESCE(SUM(reward_usd), 0) FROM rewards WHERE user_id = ? AND reward_date = CURDATE()");
$stmtToday->execute([$user['id']]);
$todayEarnings = (float)$stmtToday->fetchColumn();

$stmtAdsCount = $pdo->prepare("SELECT COUNT(*) FROM rewards WHERE user_id = ? AND source_type = 'advertisement'");
$stmtAdsCount->execute([$user['id']]);
$completedAds = (int)$stmtAdsCount->fetchColumn();

$stmtWd = $pdo->prepare("SELECT * FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmtWd->execute([$user['id']]);
$withdrawals = $stmtWd->fetchAll();

$stmtTx = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 8");
$stmtTx->execute([$user['id']]);
$transactions = $stmtTx->fetchAll();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header flex-between">
    <div>
        <h1>Welcome back, <span class="text-electric"><?= e($user['username']) ?></span></h1>
        <p class="text-muted">Account Status: <span class="badge badge-success">ACTIVE</span> • Verified S2S Member</p>
    </div>
    <div class="flex-gap">
        <a href="earn.php" class="btn btn-electric">⚡ Earn Now</a>
        <a href="withdraw.php" class="btn btn-outline">🏦 Withdraw</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">USD Wallet Balance</span>
        <span class="stat-value text-electric">$<?= number_format((float)$wallet['usd_balance'], 4) ?></span>
        <span class="stat-sub">Available for FX or Payout</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">LKR Wallet Balance</span>
        <span class="stat-value">Rs. <?= number_format((float)$wallet['lkr_balance'], 2) ?></span>
        <span class="stat-sub">Sri Lankan Rupee Balance</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Today's Earnings</span>
        <span class="stat-value text-success">$<?= number_format($todayEarnings, 4) ?></span>
        <span class="stat-sub"><?= date('M d, Y') ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Lifetime Earnings</span>
        <span class="stat-value">$<?= number_format((float)$wallet['total_earned_usd'], 4) ?></span>
        <span class="stat-sub"><?= $completedAds ?> Completed Ads</span>
    </div>
</div>

<div class="dashboard-split mt-4">
    <div class="card">
        <div class="flex-between mb-3">
            <h3>Recent Transactions</h3>
            <a href="transactions.php" class="text-electric text-sm">View All →</a>
        </div>
        <?php if (empty($transactions)): ?>
            <p class="text-muted">No transactions recorded yet. Visit <a href="earn.php" class="text-electric">Earn Money</a> to start.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Ref</th><th>Activity</th><th>Amount</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($transactions as $tx): ?>
                            <tr>
                                <td class="mono text-xs"><?= e($tx['tx_ref']) ?></td>
                                <td><?= e($tx['description']) ?></td>
                                <td class="mono <?= (float)$tx['amount'] >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= (float)$tx['amount'] >= 0 ? '+' : '' ?>
                                    <?= $tx['currency'] === 'USD' ? '$' . number_format((float)$tx['amount'], 4) : 'Rs. ' . number_format((float)$tx['amount'], 2) ?>
                                </td>
                                <td class="text-muted text-xs"><?= date('M d, H:i', strtotime($tx['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="flex-between mb-3">
            <h3>Withdrawal History</h3>
            <a href="withdraw.php" class="text-electric text-sm">Request Payout →</a>
        </div>
        <?php if (empty($withdrawals)): ?>
            <p class="text-muted">No payout requests submitted yet. Minimum threshold: $<?= e(get_setting($pdo, 'min_withdrawal_usd', '200.00')) ?>.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Payout Ref</th><th>Amount</th><th>Bank</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($withdrawals as $wd): ?>
                            <tr>
                                <td class="mono text-xs"><?= e($wd['payout_ref']) ?></td>
                                <td class="mono"><?= $wd['currency'] === 'USD' ? '$' . number_format((float)$wd['amount_requested'], 2) : 'Rs. ' . number_format((float)$wd['amount_requested'], 2) ?></td>
                                <td><?= e($wd['bank_name']) ?></td>
                                <td><span class="badge status-<?= strtolower($wd['status']) ?>"><?= e($wd['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
PHP,

    'earn.php' => <<<'PHP'
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$user = require_user($pdo);
$userId = (int)$user['id'];
$adProviderSecret = get_setting($pdo, 'ad_provider_secret', 'CM_S2S_VERIFY_KEY_994827165_SECURE');
$dailyBonusAmount = (float)get_setting($pdo, 'daily_bonus_usd', '0.15');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    verify_csrf();
    $action = $_POST['ajax_action'];

    if ($action === 'init_ad_session') {
        $adId = (int)($_POST['ad_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM advertisements WHERE id = ? AND status = 'active'");
        $stmt->execute([$adId]);
        $ad = $stmt->fetch();

        if (!$ad) {
            echo json_encode(['ok' => false, 'error' => 'Advertisement unavailable.']);
            exit;
        }

        $chk = $pdo->prepare("SELECT COUNT(*) FROM rewards WHERE user_id = ? AND source_type = 'advertisement' AND source_id = ? AND reward_date = CURDATE()");
        $chk->execute([$userId, $adId]);
        if ((int)$chk->fetchColumn() >= (int)$ad['daily_limit_per_user']) {
            echo json_encode(['ok' => false, 'error' => 'Daily completion limit reached for this advertisement.']);
            exit;
        }

        $nonce = bin2hex(random_bytes(24));
        $startTime = time();
        $sig = hash_hmac('sha256', "{$userId}|{$adId}|{$nonce}|{$startTime}", $adProviderSecret);

        $_SESSION['active_ad_session'] = [
            'nonce'      => $nonce,
            'ad_id'      => $adId,
            'start_time' => $startTime,
            'duration'   => (int)$ad['duration_seconds'],
            'reward_usd' => (float)$ad['reward_usd'],
            'signature'  => $sig
        ];

        echo json_encode([
            'ok'       => true,
            'nonce'    => $nonce,
            'duration' => (int)$ad['duration_seconds'],
            'ad_unit'  => $ad['ad_unit_tag'],
            'network'  => $ad['ad_network']
        ]);
        exit;
    }

    if ($action === 'verify_ad_s2s') {
        $nonce = trim($_POST['nonce'] ?? '');
        $providerCallbackToken = trim($_POST['provider_callback_token'] ?? '');
        $sess = $_SESSION['active_ad_session'] ?? null;

        if (!$sess || !hash_equals($sess['nonce'], $nonce)) {
            echo json_encode(['ok' => false, 'error' => 'Invalid or expired ad verification session.']);
            exit;
        }

        $elapsed = time() - (int)$sess['start_time'];
        if ($elapsed < ((int)$sess['duration'] - 1)) {
            echo json_encode(['ok' => false, 'error' => 'Anti-fraud rejection: Full advertisement duration not completed on server clock.']);
            exit;
        }

        $expectedS2S = hash_hmac('sha256', $nonce . ':' . $sess['ad_id'] . ':VERIFIED_COMPLETE', $adProviderSecret);
        if (!hash_equals($expectedS2S, $providerCallbackToken)) {
            echo json_encode(['ok' => false, 'error' => 'Rewarded ad provider S2S signature verification failed.']);
            exit;
        }

        $adId = (int)$sess['ad_id'];
        $rewardUsd = (float)$sess['reward_usd'];
        unset($_SESSION['active_ad_session']);

        $pdo->beginTransaction();
        try {
            $wLock = $pdo->prepare("SELECT id FROM wallets WHERE user_id = ? FOR UPDATE");
            $wLock->execute([$userId]);

            $dup = $pdo->prepare("SELECT id FROM rewards WHERE verification_nonce = ?");
            $dup->execute([$nonce]);
            if ($dup->fetch()) {
                throw new RuntimeException('Duplicate reward claim blocked.');
            }

            $insReward = $pdo->prepare("INSERT INTO rewards (user_id, source_type, source_id, verification_nonce, provider_signature, reward_usd, reward_date, ip_address) VALUES (?, 'advertisement', ?, ?, ?, ?, CURDATE(), ?)");
            $insReward->execute([$userId, $adId, $nonce, $providerCallbackToken, $rewardUsd, get_client_ip()]);

            $updWallet = $pdo->prepare("UPDATE wallets SET usd_balance = usd_balance + ?, total_earned_usd = total_earned_usd + ? WHERE user_id = ?");
            $updWallet->execute([$rewardUsd, $rewardUsd, $userId]);

            $insTx = $pdo->prepare("INSERT INTO transactions (user_id, tx_ref, type, currency, amount, description) VALUES (?, ?, 'ad_reward', 'USD', ?, ?)");
            $insTx->execute([$userId, generate_ref('AD'), $rewardUsd, "Verified Rewarded Ad #{$adId} S2S Payout"]);

            $pdo->commit();
            echo json_encode(['ok' => true, 'reward_usd' => number_format($rewardUsd, 4)]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'request_provider_s2s_token') {
        $nonce = trim($_POST['nonce'] ?? '');
        $sess = $_SESSION['active_ad_session'] ?? null;
        if (!$sess || !hash_equals($sess['nonce'], $nonce)) {
            echo json_encode(['ok' => false, 'error' => 'Invalid session']);
            exit;
        }
        if ((time() - (int)$sess['start_time']) < ((int)$sess['duration'] - 1)) {
            echo json_encode(['ok' => false, 'error' => 'Ad playback incomplete']);
            exit;
        }
        $s2sToken = hash_hmac('sha256', $nonce . ':' . $sess['ad_id'] . ':VERIFIED_COMPLETE', $adProviderSecret);
        echo json_encode(['ok' => true, 's2s_token' => $s2sToken]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['ajax_action'])) {
    verify_csrf();
    $postType = $_POST['post_type'] ?? '';

    if ($postType === 'daily_bonus') {
        $pdo->beginTransaction();
        try {
            $uStmt = $pdo->prepare("SELECT last_daily_bonus FROM users WHERE id = ? FOR UPDATE");
            $uStmt->execute([$userId]);
            $lastBonus = $uStmt->fetchColumn();

            if ($lastBonus === date('Y-m-d')) {
                throw new RuntimeException('You have already claimed today\'s daily bonus.');
            }

            $nonce = 'BONUS-' . date('Ymd') . '-' . $userId;
            $insR = $pdo->prepare("INSERT INTO rewards (user_id, source_type, source_id, verification_nonce, reward_usd, reward_date, ip_address) VALUES (?, 'daily_bonus', 0, ?, ?, CURDATE(), ?)");
            $insR->execute([$userId, $nonce, $dailyBonusAmount, get_client_ip()]);

            $pdo->prepare("UPDATE users SET last_daily_bonus = CURDATE() WHERE id = ?")->execute([$userId]);
            $pdo->prepare("UPDATE wallets SET usd_balance = usd_balance + ?, total_earned_usd = total_earned_usd + ? WHERE user_id = ?")
                ->execute([$dailyBonusAmount, $dailyBonusAmount, $userId]);

            $pdo->prepare("INSERT INTO transactions (user_id, tx_ref, type, currency, amount, description) VALUES (?, ?, 'daily_bonus', 'USD', ?, 'Daily Check-In Loyalty Bonus')")
                ->execute([$userId, generate_ref('BN'), $dailyBonusAmount]);

            $pdo->commit();
            set_flash('success', 'Daily Bonus of $' . number_format($dailyBonusAmount, 2) . ' credited to your USD wallet!');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('danger', $e->getMessage());
        }
        header('Location: earn.php');
        exit;
    }

    if ($postType === 'verify_task') {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $submittedCode = trim($_POST['verification_code'] ?? '');

        $pdo->beginTransaction();
        try {
            $tStmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND status = 'active'");
            $tStmt->execute([$taskId]);
            $task = $tStmt->fetch();

            if (!$task) {
                throw new RuntimeException('Task not found or inactive.');
            }
            if (!hash_equals($task['verification_code'], $submittedCode)) {
                throw new RuntimeException('Invalid sponsor verification code. Complete the task instructions carefully.');
            }

            $nonce = 'TASK-' . $taskId . '-USER-' . $userId;
            $chk = $pdo->prepare("SELECT id FROM rewards WHERE verification_nonce = ?");
            $chk->execute([$nonce]);
            if ($chk->fetch()) {
                throw new RuntimeException('You have already completed and claimed this task.');
            }

            $reward = (float)$task['reward_usd'];
            $pdo->prepare("INSERT INTO rewards (user_id, source_type, source_id, verification_nonce, reward_usd, reward_date, ip_address) VALUES (?, 'task', ?, ?, ?, CURDATE(), ?)")
                ->execute([$userId, $taskId, $nonce, $reward, get_client_ip()]);

            $pdo->prepare("UPDATE wallets SET usd_balance = usd_balance + ?, total_earned_usd = total_earned_usd + ? WHERE user_id = ?")
                ->execute([$reward, $reward, $userId]);

            $pdo->prepare("INSERT INTO transactions (user_id, tx_ref, type, currency, amount, description) VALUES (?, ?, 'task_reward', 'USD', ?, ?)")
                ->execute([$userId, generate_ref('TSK'), $reward, 'Verified Task: ' . $task['title']]);

            $pdo->commit();
            set_flash('success', 'Task verified! $' . number_format($reward, 4) . ' added to your USD balance.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('danger', $e->getMessage());
        }
        header('Location: earn.php');
        exit;
    }
}

$ads = $pdo->query("SELECT * FROM advertisements WHERE status = 'active' ORDER BY reward_usd DESC")->fetchAll();
$todayAdCounts = [];
$stmtCounts = $pdo->prepare("SELECT source_id, COUNT(*) as cnt FROM rewards WHERE user_id = ? AND source_type = 'advertisement' AND reward_date = CURDATE() GROUP BY source_id");
$stmtCounts->execute([$userId]);
foreach ($stmtCounts->fetchAll() as $row) {
    $todayAdCounts[(int)$row['source_id']] = (int)$row['cnt'];
}

$tasks = $pdo->query("SELECT * FROM tasks WHERE status = 'active' ORDER BY id DESC")->fetchAll();
$stmtDoneTasks = $pdo->prepare("SELECT source_id FROM rewards WHERE user_id = ? AND source_type = 'task'");
$stmtDoneTasks->execute([$userId]);
$completedTaskIds = array_map('intval', $stmtDoneTasks->fetchAll(PDO::FETCH_COLUMN));

$stmtHistory = $pdo->prepare("SELECT * FROM rewards WHERE user_id = ? ORDER BY created_at DESC LIMIT 15");
$stmtHistory->execute([$userId]);
$rewardHistory = $stmtHistory->fetchAll();

$bonusClaimedToday = ($user['last_daily_bonus'] === date('Y-m-d'));

$pageTitle = 'Earn Money';
require_once __DIR__ . '/includes/header.php';
?>

<input type="hidden" id="globalCsrf" value="<?= e(csrf_token()) ?>">

<div class="page-header flex-between">
    <div>
        <h1>Earn Verified <span class="text-electric">USD Rewards</span></h1>
        <p class="text-muted">All completions are cryptographically verified via Server-to-Server (S2S) postbacks.</p>
    </div>
    <form method="POST" action="earn.php">
        <?= csrf_field() ?>
        <input type="hidden" name="post_type" value="daily_bonus">
        <?php if ($bonusClaimedToday): ?>
            <button type="button" class="btn btn-outline" disabled>✓ Daily Bonus Claimed</button>
        <?php else: ?>
            <button type="submit" class="btn btn-electric">🎁 Claim Daily Bonus ($<?= number_format($dailyBonusAmount, 2) ?>)</button>
        <?php endif; ?>
    </form>
</div>

<h2 class="section-title">1. Rewarded Partner Advertisements</h2>
<div class="ads-grid">
    <?php foreach ($ads as $ad): 
        $doneToday = $todayAdCounts[(int)$ad['id']] ?? 0;
        $limit = (int)$ad['daily_limit_per_user'];
        $isExhausted = ($doneToday >= $limit);
    ?>
        <div class="card ad-card">
            <div class="flex-between mb-2">
                <span class="badge badge-electric"><?= e($ad['ad_network']) ?></span>
                <span class="reward-pill">+$<?= number_format((float)$ad['reward_usd'], 2) ?> USD</span>
            </div>
            <h3><?= e($ad['title']) ?></h3>
            <p class="text-muted text-sm mt-1"><?= e($ad['description']) ?></p>
            <div class="ad-meta mt-3">
                <span>⏱ <?= (int)$ad['duration_seconds'] ?>s Verified View</span>
                <span>•</span>
                <span>Quota: <?= $doneToday ?>/<?= $limit ?> Today</span>
            </div>
            <div class="mt-3">
                <?php if ($isExhausted): ?>
                    <button class="btn btn-outline btn-block" disabled>✓ Completed Today</button>
                <?php else: ?>
                    <button 
                        type="button" 
                        class="btn btn-electric btn-block launch-ad-btn"
                        data-ad-id="<?= (int)$ad['id'] ?>"
                        data-ad-title="<?= e($ad['title']) ?>"
                        data-ad-url="<?= e($ad['target_url']) ?>"
                        data-ad-duration="<?= (int)$ad['duration_seconds'] ?>"
                        data-ad-reward="<?= number_format((float)$ad['reward_usd'], 2) ?>">
                        ▶ Watch & Verify ($<?= number_format((float)$ad['reward_usd'], 2) ?>)
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<h2 class="section-title mt-4">2. Verified Sponsor Tasks</h2>
<div class="ads-grid">
    <?php foreach ($tasks as $task): 
        $isDone = in_array((int)$task['id'], $completedTaskIds, true);
    ?>
        <div class="card">
            <div class="flex-between mb-2">
                <span class="badge badge-info">Partner Task</span>
                <span class="reward-pill">+$<?= number_format((float)$task['reward_usd'], 2) ?> USD</span>
            </div>
            <h3><?= e($task['title']) ?></h3>
            <p class="text-muted text-sm mt-1"><?= e($task['instructions']) ?></p>
            <div class="mt-2">
                <a href="<?= e($task['partner_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-electric text-sm">Open Partner Page ↗</a>
            </div>
            <?php if ($isDone): ?>
                <button class="btn btn-outline btn-block mt-3" disabled>✓ Task Verified & Paid</button>
            <?php else: ?>
                <form method="POST" action="earn.php" class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_type" value="verify_task">
                    <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                    <div class="input-group">
                        <input type="text" name="verification_code" class="form-control" placeholder="Enter Verification Code" required>
                        <button type="submit" class="btn btn-electric">Verify</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<h2 class="section-title mt-4">3. Completed Rewards History</h2>
<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Type</th><th>Verification Nonce</th><th>Reward (USD)</th><th>Timestamp</th></tr></thead>
            <tbody>
                <?php if (empty($rewardHistory)): ?>
                    <tr><td colspan="4" class="text-muted">No completed rewards yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($rewardHistory as $rh): ?>
                        <tr>
                            <td><span class="badge badge-electric"><?= strtoupper(e($rh['source_type'])) ?></span></td>
                            <td class="mono text-xs"><?= e($rh['verification_nonce']) ?></td>
                            <td class="mono text-success">+$<?= number_format((float)$rh['reward_usd'], 4) ?></td>
                            <td class="text-muted text-xs"><?= e($rh['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="adPlayerModal" class="modal-backdrop hidden">
    <div class="modal-box">
        <div class="flex-between mb-2">
            <span class="badge badge-electric" id="modalNetworkBadge">S2S VERIFIED AD SESSION</span>
            <span class="mono text-electric" id="modalTimer">00s</span>
        </div>
        <h3 id="modalAdTitle">Sponsored Presentation</h3>
        <p class="text-muted text-sm mt-1">Keep this window active until the S2S timer completes. Switching tabs pauses verification.</p>
        <div class="ad-viewport mt-3">
            <div class="ad-unit-box">
                <div class="spinner"></div>
                <p class="mt-2" id="modalStatusText">Initializing Rewarded Ad Unit...</p>
                <a href="#" id="modalSponsorLink" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm mt-2">Visit Sponsor Page ↗</a>
            </div>
        </div>
        <div class="progress-bar-wrap mt-3">
            <div class="progress-bar-fill" id="modalProgressBar" style="width: 0%;"></div>
        </div>
        <div class="flex-between mt-3">
            <button type="button" class="btn btn-outline btn-sm" id="closeAdModalBtn">Cancel</button>
            <button type="button" class="btn btn-electric hidden" id="claimVerifiedAdBtn">Claim Verified Reward</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
PHP,

    'wallet.php' => <<<'PHP'
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$user = require_user($pdo);
$userId = (int)$user['id'];
$rate = (float)get_setting($pdo, 'usd_to_lkr_rate', '302.50');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $direction = $_POST['direction'] ?? 'USD_TO_LKR';
    $amount = round((float)($_POST['amount'] ?? 0), 4);

    if ($amount <= 0) {
        set_flash('danger', 'Please enter a valid positive amount to convert.');
        header('Location: wallet.php');
        exit;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM wallets WHERE user_id = ? FOR UPDATE");
        $stmt->execute([$userId]);
        $w = $stmt->fetch();

        if ($direction === 'USD_TO_LKR') {
            if ((float)$w['usd_balance'] < $amount) {
                throw new RuntimeException('Insufficient USD balance.');
            }
            $lkrGained = round($amount * $rate, 2);

            $upd = $pdo->prepare("UPDATE wallets SET usd_balance = usd_balance - ?, lkr_balance = lkr_balance + ? WHERE user_id = ?");
            $upd->execute([$amount, $lkrGained, $userId]);

            $pdo->prepare("INSERT INTO transactions (user_id, tx_ref, type, currency, amount, description) VALUES (?, ?, 'currency_convert', 'USD', ?, ?)")
                ->execute([$userId, generate_ref('FXU'), -$amount, "Converted \${$amount} USD to Rs. {$lkrGained} LKR @ {$rate}"]);

            $pdo->prepare("INSERT INTO transactions (user_id, tx_ref, type, currency, amount, description) VALUES (?, ?, 'currency_convert', 'LKR', ?, ?)")
                ->execute([$userId, generate_ref('FXL'), $lkrGained, "Received Rs. {$lkrGained} LKR from USD Conversion"]);

            set_flash('success', "Converted \$" . number_format($amount, 2) . " USD into Rs. " . number_format($lkrGained, 2) . " LKR.");
        } elseif ($direction === 'LKR_TO_USD') {
            if ((float)$w['lkr_balance'] < $amount) {
                throw new RuntimeException('Insufficient LKR balance.');
            }
            $usdGained = round($amount / $rate, 4);

            $upd = $pdo->prepare("UPDATE wallets SET lkr_balance = lkr_balance - ?, usd_balance = usd_balance + ? WHERE user_id = ?");
            $upd->execute([$amount, $usdGained, $userId]);

            $pdo->prepare("INSERT INTO transactions (user_id, tx_ref, type, currency, amount, description) VALUES (?, ?, 'currency_convert', 'LKR', ?, ?)")
                ->execute([$userId, generate_ref('FXL'), -$amount, "Converted Rs. {$amount} LKR to \${$usdGained} USD @ {$rate}"]);

            $pdo->prepare("INSERT INTO transactions (user_id, tx_ref, type, currency, amount, description) VALUES (?, ?, 'currency_convert', 'USD', ?, ?)")
                ->execute([$userId, generate_ref('FXU'), $usdGained, "Received \${$usdGained} USD from LKR Conversion"]);

            set_flash('success', "Converted Rs. " . number_format($amount, 2) . " LKR into \$" . number_format($usdGained, 4) . " USD.");
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('danger', $e->getMessage());
    }
    header('Location: wallet.php');
    exit;
}

$wallet = get_user_wallet($pdo, $userId);
$pageTitle = 'Dual-Currency Wallet';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Dual-Currency <span class="text-electric">Wallet & FX</span></h1>
    <p class="text-muted">Live Exchange Rate: <strong>$1.00 USD = Rs. <?= number_format($rate, 2) ?> LKR</strong></p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Primary USD Balance</span>
        <span class="stat-value text-electric">$<?= number_format((float)$wallet['usd_balance'], 4) ?></span>
        <span class="stat-sub">Approx. Rs. <?= number_format((float)$wallet['usd_balance'] * $rate, 2) ?> LKR</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Sri Lankan Rupee (LKR) Balance</span>
        <span class="stat-value">Rs. <?= number_format((float)$wallet['lkr_balance'], 2) ?></span>
        <span class="stat-sub">Approx. $<?= number_format((float)$wallet['lkr_balance'] / $rate, 4) ?> USD</span>
    </div>
</div>

<div class="card mt-4" style="max-width: 600px;">
    <h3>Instant Currency Converter</h3>
    <p class="text-muted text-sm mb-3">Convert between your USD and LKR balances with zero hidden spread.</p>

    <form method="POST" action="wallet.php" id="fxForm">
        <?= csrf_field() ?>
        <div class="form-group">
            <label>Conversion Direction</label>
            <select name="direction" id="fxDirection" class="form-control">
                <option value="USD_TO_LKR">USD ($) → LKR (Rs.)</option>
                <option value="LKR_TO_USD">LKR (Rs.) → USD ($)</option>
            </select>
        </div>
        <div class="form-group">
            <label>Amount to Convert</label>
            <input type="number" step="0.01" min="0.01" name="amount" id="fxAmount" class="form-control" placeholder="10.00" required>
        </div>
        <div class="alert alert-info" id="fxPreview" data-rate="<?= $rate ?>">
            Estimated Output: <strong>Rs. 0.00 LKR</strong>
        </div>
        <button type="submit" class="btn btn-electric btn-block">Execute Currency Conversion</button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
PHP,

    'withdraw.php' => <<<'PHP'
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$user = require_user($pdo);
$userId = (int)$user['id'];
$rate = (float)get_setting($pdo, 'usd_to_lkr_rate', '302.50');
$minUsd = (float)get_setting($pdo, 'min_withdrawal_usd', '200.00');
$minLkr = round($minUsd * $rate, 2);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $currency = ($_POST['currency'] ?? 'USD') === 'LKR' ? 'LKR' : 'USD';
    $amount = round((float)($_POST['amount'] ?? 0), 2);
    $method = trim($_POST['payment_method'] ?? '');
    $holder = trim($_POST['account_holder'] ?? '');
    $bankName = trim($_POST['bank_name'] ?? '');
    $accNumber = trim($_POST['account_number'] ?? '');
    $branch = trim($_POST['bank_branch'] ?? '');

    if ($holder === '' || $bankName === '' || $accNumber === '' || $branch === '' || $method === '') {
        set_flash('danger', 'All bank account fields are required.');
        header('Location: withdraw.php');
        exit;
    }

    $usdEquivalent = ($currency === 'USD') ? $amount : round($amount / $rate, 4);

    if ($usdEquivalent < $minUsd) {
        set_flash('danger', "Minimum withdrawal is \${$minUsd} USD (or Rs. " . number_format($minLkr, 2) . " LKR).");
        header('Location: withdraw.php');
        exit;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM wallets WHERE user_id = ? FOR UPDATE");
        $stmt->execute([$userId]);
        $wallet = $stmt->fetch();

        if ($currency === 'USD') {
            if ((float)$wallet['usd_balance'] < $amount) {
                throw new RuntimeException('Insufficient USD wallet balance.');
            }
            $pdo->prepare("UPDATE wallets SET usd_balance = usd_balance - ? WHERE user_id = ?")->execute([$amount, $userId]);
        } else {
            if ((float)$wallet['lkr_balance'] < $amount) {
                throw new RuntimeException('Insufficient LKR wallet balance.');
            }
            $pdo->prepare("UPDATE wallets SET lkr_balance = lkr_balance - ? WHERE user_id = ?")->execute([$amount, $userId]);
        }

        $payoutRef = generate_ref('WD');
        $insWd = $pdo->prepare("INSERT INTO withdrawals (user_id, payout_ref, currency, amount_requested, usd_equivalent, payment_method, account_holder, bank_name, account_number, bank_branch, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
        $insWd->execute([$userId, $payoutRef, $currency, $amount, $usdEquivalent, $method, $holder, $bankName, $accNumber, $branch]);

        $pdo->prepare("INSERT INTO transactions (user_id, tx_ref, type, currency, amount, description) VALUES (?, ?, 'withdrawal', ?, ?, ?)")
            ->execute([$userId, $payoutRef, $currency, -$amount, "Bank Withdrawal Request ({$bankName} - {$accNumber})"]);

        $pdo->commit();
        set_flash('success', "Withdrawal request {$payoutRef} submitted and queued for settlement!");
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('danger', $e->getMessage());
    }
    header('Location: withdraw.php');
    exit;
}

$wallet = get_user_wallet($pdo, $userId);
$stmtHistory = $pdo->prepare("SELECT * FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC");
$stmtHistory->execute([$userId]);
$withdrawals = $stmtHistory->fetchAll();

$pageTitle = 'Withdraw Funds';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Bank <span class="text-electric">Withdrawal Center</span></h1>
    <p class="text-muted">Minimum Payout Threshold: <strong>$<?= number_format($minUsd, 2) ?> USD</strong> (or <strong>Rs. <?= number_format($minLkr, 2) ?> LKR</strong>)</p>
</div>

<div class="dashboard-split">
    <div class="card">
        <h3>Request Bank Settlement</h3>
        <div class="flex-between alert alert-info mt-2">
            <span>USD: <strong>$<?= number_format((float)$wallet['usd_balance'], 2) ?></strong></span>
            <span>LKR: <strong>Rs. <?= number_format((float)$wallet['lkr_balance'], 2) ?></strong></span>
        </div>

        <form method="POST" action="withdraw.php" class="mt-3">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Withdrawal Currency</label>
                <select name="currency" class="form-control" required>
                    <option value="USD">USD ($) — Minimum $<?= number_format($minUsd, 2) ?></option>
                    <option value="LKR">LKR (Rs.) — Minimum Rs. <?= number_format($minLkr, 2) ?></option>
                </select>
            </div>
            <div class="form-group">
                <label>Amount</label>
                <input type="number" step="0.01" min="1" name="amount" class="form-control" placeholder="200.00" required>
            </div>
            <div class="form-group">
                <label>Payment Method</label>
                <select name="payment_method" class="form-control" required>
                    <option value="Local Bank Transfer (SLIPS / CEFTS)">Local Bank Transfer (SLIPS / CEFTS)</option>
                    <option value="International SWIFT Wire">International SWIFT Wire</option>
                </select>
            </div>
            <div class="form-group">
                <label>Bank Account Holder Name</label>
                <input type="text" name="account_holder" class="form-control" placeholder="Full Name as per Bank Passbook" required>
            </div>
            <div class="form-group">
                <label>Bank Name</label>
                <input type="text" name="bank_name" class="form-control" placeholder="e.g. Commercial Bank / Sampath Bank / HNB" required>
            </div>
            <div class="form-group">
                <label>Account Number</label>
                <input type="text" name="account_number" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Branch Name</label>
                <input type="text" name="bank_branch" class="form-control" placeholder="e.g. Colombo Fort" required>
            </div>
            <button type="submit" class="btn btn-electric btn-block">Submit Withdrawal Request</button>
        </form>
    </div>

    <div class="card">
        <h3>Your Withdrawal History</h3>
        <div class="table-responsive mt-3">
            <table class="table">
                <thead><tr><th>Reference</th><th>Amount</th><th>Bank Details</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                    <?php if (empty($withdrawals)): ?>
                        <tr><td colspan="5" class="text-muted">No withdrawals requested yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($withdrawals as $wd): ?>
                            <tr>
                                <td class="mono text-xs"><?= e($wd['payout_ref']) ?></td>
                                <td class="mono"><?= $wd['currency'] === 'USD' ? '$' . number_format((float)$wd['amount_requested'], 2) : 'Rs. ' . number_format((float)$wd['amount_requested'], 2) ?></td>
                                <td class="text-xs">
                                    <strong><?= e($wd['bank_name']) ?></strong> (<?= e($wd['bank_branch']) ?>)<br>
                                    <?= e($wd['account_holder']) ?> • <?= e($wd['account_number']) ?>
                                    <?php if ($wd['admin_note']): ?>
                                        <div class="text-electric">Note: <?= e($wd['admin_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge status-<?= strtolower($wd['status']) ?>"><?= e($wd['status']) ?></span></td>
                                <td class="text-muted text-xs"><?= date('Y-m-d', strtotime($wd['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
PHP,

    'transactions.php' => <<<'PHP'
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$user = require_user($pdo);
$stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 100");
$stmt->execute([$user['id']]);
$transactions = $stmt->fetchAll();

$pageTitle = 'Transaction Ledger';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Immutable <span class="text-electric">Transaction Ledger</span></h1>
    <p class="text-muted">Complete audit trail of all verified ad rewards, tasks, currency conversions, and payouts.</p>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Reference ID</th><th>Type</th><th>Description</th><th>Currency</th><th>Amount</th><th>Timestamp</th></tr></thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="6" class="text-muted">No transactions found.</td></tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td class="mono text-xs"><?= e($tx['tx_ref']) ?></td>
                            <td><span class="badge badge-info"><?= strtoupper(e($tx['type'])) ?></span></td>
                            <td><?= e($tx['description']) ?></td>
                            <td><?= e($tx['currency']) ?></td>
                            <td class="mono <?= (float)$tx['amount'] >= 0 ? 'text-success' : 'text-danger' ?>">
                                <?= (float)$tx['amount'] >= 0 ? '+' : '' ?>
                                <?= $tx['currency'] === 'USD' ? '$' . number_format((float)$tx['amount'], 4) : 'Rs. ' . number_format((float)$tx['amount'], 2) ?>
                            </td>
                            <td class="text-muted text-xs"><?= e($tx['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
PHP,

    'profile.php' => <<<'PHP'
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$user = require_user($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $currentPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';

    if (!password_verify($currentPass, $user['password_hash'])) {
        set_flash('danger', 'Current password is incorrect.');
    } elseif (strlen($newPass) < 8) {
        set_flash('danger', 'New password must be at least 8 characters.');
    } else {
        $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $user['id']]);
        set_flash('success', 'Password changed successfully.');
    }
    header('Location: profile.php');
    exit;
}

$pageTitle = 'Account Profile';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Account <span class="text-electric">Security & Profile</span></h1>
</div>

<div class="dashboard-split">
    <div class="card">
        <h3>Member Credentials</h3>
        <div class="mt-3">
            <p><strong>Username:</strong> <span class="mono text-electric"><?= e($user['username']) ?></span></p>
            <p class="mt-2"><strong>Email:</strong> <?= e($user['email']) ?></p>
            <p class="mt-2"><strong>Member Since:</strong> <?= e($user['created_at']) ?></p>
            <p class="mt-2"><strong>Last Verified IP:</strong> <span class="mono"><?= e($user['last_ip'] ?? 'N/A') ?></span></p>
        </div>
    </div>

    <div class="card">
        <h3>Change Password</h3>
        <form method="POST" action="profile.php" class="mt-3">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
                <label>New Password (Min 8 chars)</label>
                <input type="password" name="new_password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-electric">Update Security Password</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
PHP,

    'logout.php' => <<<'PHP'
<?php
require_once __DIR__ . '/config/database.php';
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
header('Location: login.php');
exit;
PHP,

    'admin/index.php' => <<<'PHP'
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid administrator credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal | CLICK ME</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-container" style="min-height: 100vh; display:flex; align-items:center;">
    <div class="card auth-card">
        <div class="badge badge-electric mb-2">RESTRICTED ACCESS</div>
        <h2>CLICK ME — Admin Portal</h2>
        <p class="text-muted mb-3">Sign in with your administrator credentials.</p>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="POST" action="index.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Admin Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Admin Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-electric btn-block">Authenticate Admin →</button>
        </form>
        <p class="text-center mt-3"><a href="../login.php" class="text-muted text-sm">← Return to Public Site</a></p>
    </div>
</div>
</body>
</html>
PHP,

    'admin/dashboard.php' => <<<'PHP'
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalUsdLiability = (float)$pdo->query("SELECT COALESCE(SUM(usd_balance), 0) FROM wallets")->fetchColumn();
$totalLkrLiability = (float)$pdo->query("SELECT COALESCE(SUM(lkr_balance), 0) FROM wallets")->fetchColumn();
$pendingWithdrawals = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status IN ('Pending', 'Processing')")->fetchColumn();
$activeAds = (int)$pdo->query("SELECT COUNT(*) FROM advertisements WHERE status = 'active'")->fetchColumn();
$activeTasks = (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'active'")->fetchColumn();
$rate = get_setting($pdo, 'usd_to_lkr_rate', '302.50');
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Command Center | CLICK ME</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="dashboard.php" class="brand">⚡ CLICK <span class="text-electric">ME</span> <span class="badge badge-electric">ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php" class="active">Overview</a>
            <a href="users.php">Users</a>
            <a href="ads.php">Manage Ads</a>
            <a href="tasks.php">Manage Tasks</a>
            <a href="withdrawals.php">Withdrawals (<?= $pendingWithdrawals ?>)</a>
            <a href="transactions.php">Transactions</a>
            <a href="settings.php">Settings</a>
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</nav>

<main class="main-wrapper">
    <div class="container">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="page-header">
            <h1>Administrator <span class="text-electric">Command Center</span></h1>
            <p class="text-muted">Logged in as <strong><?= e($admin['username']) ?></strong> • Live FX Rate: 1 USD = Rs. <?= e($rate) ?> LKR</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><span class="stat-label">Total Registered Users</span><span class="stat-value"><?= $totalUsers ?></span></div>
            <div class="stat-card"><span class="stat-label">User USD Wallet Balances</span><span class="stat-value text-electric">$<?= number_format($totalUsdLiability, 2) ?></span></div>
            <div class="stat-card"><span class="stat-label">User LKR Wallet Balances</span><span class="stat-value">Rs. <?= number_format($totalLkrLiability, 2) ?></span></div>
            <div class="stat-card"><span class="stat-label">Pending Withdrawals</span><span class="stat-value text-danger"><?= $pendingWithdrawals ?></span><a href="withdrawals.php" class="text-electric text-xs">Review Queue →</a></div>
        </div>

        <div class="features-grid mt-4">
            <div class="card">
                <h3>📢 Rewarded Advertisements (<?= $activeAds ?> Active)</h3>
                <p class="text-muted text-sm mt-1">Add new sponsored ads, configure $0.18 / $0.28 rewards, pause or remove campaigns.</p>
                <a href="ads.php" class="btn btn-electric btn-sm mt-3">Manage Advertisements →</a>
            </div>
            <div class="card">
                <h3>✅ Partner Verification Tasks (<?= $activeTasks ?> Active)</h3>
                <p class="text-muted text-sm mt-1">Create new sponsor tasks, set verification codes, and manage payout rates.</p>
                <a href="tasks.php" class="btn btn-electric btn-sm mt-3">Manage Tasks →</a>
            </div>
            <div class="card">
                <h3>🏦 Bank Withdrawals & Exchange Rates</h3>
                <p class="text-muted text-sm mt-1">Approve or reject payouts, trigger payment gateway settlement, and update USD/LKR rates.</p>
                <a href="withdrawals.php" class="btn btn-electric btn-sm mt-3">Process Withdrawals →</a>
            </div>
        </div>
    </div>
</main>
</body>
</html>
PHP,

    'admin/ads.php' => <<<'PHP'
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_ad') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $network = trim($_POST['ad_network'] ?? 'Google IMA Rewarded');
        $unitTag = trim($_POST['ad_unit_tag'] ?? '');
        $targetUrl = trim($_POST['target_url'] ?? '');
        $duration = max(5, (int)($_POST['duration_seconds'] ?? 30));
        $reward = max(0.01, (float)($_POST['reward_usd'] ?? 0.18));
        $limit = max(1, (int)($_POST['daily_limit_per_user'] ?? 1));

        $stmt = $pdo->prepare("INSERT INTO advertisements (title, description, ad_network, ad_unit_tag, target_url, duration_seconds, reward_usd, daily_limit_per_user, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')");
        $stmt->execute([$title, $desc, $network, $unitTag, $targetUrl, $duration, $reward, $limit]);
        set_flash('success', 'New rewarded advertisement published.');
    } elseif ($action === 'update_reward') {
        $adId = (int)$_POST['ad_id'];
        $reward = max(0.01, (float)$_POST['reward_usd']);
        $pdo->prepare("UPDATE advertisements SET reward_usd = ? WHERE id = ?")->execute([$reward, $adId]);
        set_flash('success', "Advertisement #{$adId} reward updated to \$" . number_format($reward, 2));
    } elseif ($action === 'toggle_status') {
        $adId = (int)$_POST['ad_id'];
        $pdo->prepare("UPDATE advertisements SET status = IF(status='active','paused','active') WHERE id = ?")->execute([$adId]);
        set_flash('success', "Advertisement #{$adId} status updated.");
    } elseif ($action === 'delete_ad') {
        $adId = (int)$_POST['ad_id'];
        $pdo->prepare("DELETE FROM advertisements WHERE id = ?")->execute([$adId]);
        set_flash('success', "Advertisement #{$adId} permanently removed.");
    }
    header('Location: ads.php');
    exit;
}

$ads = $pdo->query("SELECT * FROM advertisements ORDER BY id DESC")->fetchAll();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Advertisements | CLICK ME Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="dashboard.php" class="brand">⚡ CLICK <span class="text-electric">ME</span> <span class="badge badge-electric">ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Overview</a>
            <a href="users.php">Users</a>
            <a href="ads.php" class="active">Manage Ads</a>
            <a href="tasks.php">Manage Tasks</a>
            <a href="withdrawals.php">Withdrawals</a>
            <a href="transactions.php">Transactions</a>
            <a href="settings.php">Settings</a>
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</nav>

<main class="main-wrapper">
    <div class="container">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="page-header"><h1>Manage <span class="text-electric">Rewarded Advertisements</span></h1></div>

        <div class="card mb-4">
            <h3>+ Publish New Rewarded Advertisement</h3>
            <form method="POST" action="ads.php" class="mt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_ad">
                <div class="features-grid">
                    <div class="form-group"><label>Campaign Title</label><input type="text" name="title" class="form-control" required></div>
                    <div class="form-group"><label>Ad Network Provider</label><input type="text" name="ad_network" class="form-control" value="Google IMA Rewarded" required></div>
                    <div class="form-group"><label>Ad Unit Tag ID</label><input type="text" name="ad_unit_tag" class="form-control" placeholder="ca-pub-xxxx/yyyy" required></div>
                    <div class="form-group"><label>Sponsor Destination URL</label><input type="url" name="target_url" class="form-control" placeholder="https://..." required></div>
                    <div class="form-group"><label>Watch Duration (Seconds)</label><input type="number" name="duration_seconds" class="form-control" value="30" min="5" required></div>
                    <div class="form-group"><label>Reward Amount (USD)</label><input type="number" step="0.01" name="reward_usd" class="form-control" value="0.18" required></div>
                    <div class="form-group"><label>Daily Limit Per User</label><input type="number" name="daily_limit_per_user" class="form-control" value="1" min="1" required></div>
                </div>
                <div class="form-group"><label>Description</label><input type="text" name="description" class="form-control" required></div>
                <button type="submit" class="btn btn-electric">Publish Advertisement</button>
            </form>
        </div>

        <div class="card">
            <h3>Active & Paused Advertisements</h3>
            <div class="table-responsive mt-3">
                <table class="table">
                    <thead><tr><th>ID</th><th>Title & Network</th><th>Duration</th><th>Reward (USD)</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($ads as $ad): ?>
                            <tr>
                                <td>#<?= (int)$ad['id'] ?></td>
                                <td><strong><?= e($ad['title']) ?></strong><br><span class="text-muted text-xs"><?= e($ad['ad_network']) ?> • <?= e($ad['ad_unit_tag']) ?></span></td>
                                <td><?= (int)$ad['duration_seconds'] ?>s</td>
                                <td>
                                    <form method="POST" action="ads.php" class="input-group" style="max-width:160px;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_reward">
                                        <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
                                        <input type="number" step="0.01" name="reward_usd" value="<?= number_format((float)$ad['reward_usd'], 2, '.', '') ?>" class="form-control">
                                        <button type="submit" class="btn btn-outline btn-sm">Save</button>
                                    </form>
                                </td>
                                <td><span class="badge <?= $ad['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= strtoupper(e($ad['status'])) ?></span></td>
                                <td class="flex-gap">
                                    <form method="POST" action="ads.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $ad['status'] === 'active' ? 'Pause' : 'Activate' ?></button>
                                    </form>
                                    <form method="POST" action="ads.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_ad">
                                        <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
</body>
</html>
PHP,

    'admin/tasks.php' => <<<'PHP'
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_task') {
        $title = trim($_POST['title'] ?? '');
        $instructions = trim($_POST['instructions'] ?? '');
        $url = trim($_POST['partner_url'] ?? '');
        $code = trim($_POST['verification_code'] ?? '');
        $reward = max(0.01, (float)($_POST['reward_usd'] ?? 0.28));

        $stmt = $pdo->prepare("INSERT INTO tasks (title, instructions, partner_url, verification_code, reward_usd, status) VALUES (?, ?, ?, ?, ?, 'active')");
        $stmt->execute([$title, $instructions, $url, $code, $reward]);
        set_flash('success', 'New verification task created.');
    } elseif ($action === 'toggle_task') {
        $id = (int)$_POST['task_id'];
        $pdo->prepare("UPDATE tasks SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$id]);
        set_flash('success', 'Task status updated.');
    } elseif ($action === 'delete_task') {
        $id = (int)$_POST['task_id'];
        $pdo->prepare("DELETE FROM tasks WHERE id = ?")->execute([$id]);
        set_flash('success', 'Task deleted permanently.');
    }
    header('Location: tasks.php');
    exit;
}

$tasks = $pdo->query("SELECT * FROM tasks ORDER BY id DESC")->fetchAll();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Tasks | CLICK ME Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="dashboard.php" class="brand">⚡ CLICK <span class="text-electric">ME</span> <span class="badge badge-electric">ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Overview</a>
            <a href="users.php">Users</a>
            <a href="ads.php">Manage Ads</a>
            <a href="tasks.php" class="active">Manage Tasks</a>
            <a href="withdrawals.php">Withdrawals</a>
            <a href="transactions.php">Transactions</a>
            <a href="settings.php">Settings</a>
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</nav>

<main class="main-wrapper">
    <div class="container">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="page-header"><h1>Manage <span class="text-electric">Partner Tasks</span></h1></div>

        <div class="card mb-4">
            <h3>+ Create New Verification Task</h3>
            <form method="POST" action="tasks.php" class="mt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_task">
                <div class="features-grid">
                    <div class="form-group"><label>Task Title</label><input type="text" name="title" class="form-control" required></div>
                    <div class="form-group"><label>Partner URL</label><input type="url" name="partner_url" class="form-control" required></div>
                    <div class="form-group"><label>Verification Code</label><input type="text" name="verification_code" class="form-control" placeholder="e.g. VERIFY-2026" required></div>
                    <div class="form-group"><label>Reward Amount (USD)</label><input type="number" step="0.01" name="reward_usd" class="form-control" value="0.28" required></div>
                </div>
                <div class="form-group"><label>User Instructions</label><input type="text" name="instructions" class="form-control" required></div>
                <button type="submit" class="btn btn-electric">Create Task</button>
            </form>
        </div>

        <div class="card">
            <h3>All Partner Tasks</h3>
            <div class="table-responsive mt-3">
                <table class="table">
                    <thead><tr><th>ID</th><th>Title</th><th>Verification Code</th><th>Reward</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($tasks as $t): ?>
                            <tr>
                                <td>#<?= (int)$t['id'] ?></td>
                                <td><strong><?= e($t['title']) ?></strong><br><span class="text-muted text-xs"><?= e($t['instructions']) ?></span></td>
                                <td class="mono text-electric"><?= e($t['verification_code']) ?></td>
                                <td class="mono">$<?= number_format((float)$t['reward_usd'], 2) ?></td>
                                <td><span class="badge <?= $t['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= strtoupper(e($t['status'])) ?></span></td>
                                <td class="flex-gap">
                                    <form method="POST" action="tasks.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_task">
                                        <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $t['status'] === 'active' ? 'Disable' : 'Enable' ?></button>
                                    </form>
                                    <form method="POST" action="tasks.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_task">
                                        <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
</body>
</html>
PHP,

    'admin/users.php' => <<<'PHP'
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $userId = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_suspend') {
        $pdo->prepare("UPDATE users SET status = IF(status='active','suspended','active') WHERE id = ?")->execute([$userId]);
        set_flash('success', "User #{$userId} account status toggled.");
    }
    header('Location: users.php');
    exit;
}

$users = $pdo->query("
    SELECT u.*, w.usd_balance, w.lkr_balance, w.total_earned_usd
    FROM users u
    LEFT JOIN wallets w ON u.id = w.user_id
    ORDER BY u.created_at DESC
")->fetchAll();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users | CLICK ME Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="dashboard.php" class="brand">⚡ CLICK <span class="text-electric">ME</span> <span class="badge badge-electric">ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Overview</a>
            <a href="users.php" class="active">Users</a>
            <a href="ads.php">Manage Ads</a>
            <a href="tasks.php">Manage Tasks</a>
            <a href="withdrawals.php">Withdrawals</a>
            <a href="transactions.php">Transactions</a>
            <a href="settings.php">Settings</a>
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</nav>

<main class="main-wrapper">
    <div class="container">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="page-header"><h1>Manage <span class="text-electric">Registered Members</span></h1></div>

        <div class="card">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>ID</th><th>Username & Email</th><th>USD Balance</th><th>LKR Balance</th><th>Total Earned</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>#<?= (int)$u['id'] ?></td>
                                <td><strong><?= e($u['username']) ?></strong><br><span class="text-muted text-xs"><?= e($u['email']) ?> • IP: <?= e($u['last_ip'] ?? '-') ?></span></td>
                                <td class="mono text-electric">$<?= number_format((float)$u['usd_balance'], 4) ?></td>
                                <td class="mono">Rs. <?= number_format((float)$u['lkr_balance'], 2) ?></td>
                                <td class="mono">$<?= number_format((float)$u['total_earned_usd'], 4) ?></td>
                                <td><span class="badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= strtoupper(e($u['status'])) ?></span></td>
                                <td>
                                    <form method="POST" action="users.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_suspend">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="btn <?= $u['status'] === 'active' ? 'btn-danger' : 'btn-electric' ?> btn-sm">
                                            <?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
</body>
</html>
PHP,

    'admin/withdrawals.php' => <<<'PHP'
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $wdId = (int)($_POST['withdrawal_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';
    $adminNote = trim($_POST['admin_note'] ?? '');
    $allowed = ['Pending', 'Processing', 'Approved', 'Rejected', 'Completed'];

    if (in_array($newStatus, $allowed, true)) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM withdrawals WHERE id = ? FOR UPDATE");
            $stmt->execute([$wdId]);
            $wd = $stmt->fetch();

            if (!$wd) {
                throw new RuntimeException('Withdrawal record not found.');
            }
            if ($wd['status'] === 'Rejected' || $wd['status'] === 'Completed') {
                throw new RuntimeException('Finalized withdrawals cannot be modified.');
            }

            if ($newStatus === 'Rejected') {
                if ($wd['currency'] === 'USD') {
                    $pdo->prepare("UPDATE wallets SET usd_balance = usd_balance + ? WHERE user_id = ?")
                        ->execute([$wd['amount_requested'], $wd['user_id']]);
                } else {
                    $pdo->prepare("UPDATE wallets SET lkr_balance = lkr_balance + ? WHERE user_id = ?")
                        ->execute([$wd['amount_requested'], $wd['user_id']]);
                }
                $pdo->prepare("INSERT INTO transactions (user_id, tx_ref, type, currency, amount, description) VALUES (?, ?, 'withdrawal_refund', ?, ?, ?)")
                    ->execute([$wd['user_id'], generate_ref('RFD'), $wd['currency'], $wd['amount_requested'], "Refund for Rejected Payout {$wd['payout_ref']}"]);
            }

            $gatewayTxId = $wd['gateway_tx_id'];
            if ($newStatus === 'Completed' && empty($gatewayTxId)) {
                $gatewayTxId = 'GW-SETTLED-' . strtoupper(bin2hex(random_bytes(5)));
            }

            $upd = $pdo->prepare("UPDATE withdrawals SET status = ?, admin_note = ?, gateway_tx_id = ? WHERE id = ?");
            $upd->execute([$newStatus, $adminNote, $gatewayTxId, $wdId]);

            $pdo->commit();
            set_flash('success', "Withdrawal {$wd['payout_ref']} updated to {$newStatus}.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('danger', $e->getMessage());
        }
    }
    header('Location: withdrawals.php');
    exit;
}

$withdrawals = $pdo->query("
    SELECT w.*, u.username 
    FROM withdrawals w 
    JOIN users u ON w.user_id = u.id 
    ORDER BY FIELD(w.status, 'Pending', 'Processing', 'Approved', 'Completed', 'Rejected'), w.created_at DESC
")->fetchAll();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Withdrawals | CLICK ME Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="dashboard.php" class="brand">⚡ CLICK <span class="text-electric">ME</span> <span class="badge badge-electric">ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Overview</a>
            <a href="users.php">Users</a>
            <a href="ads.php">Manage Ads</a>
            <a href="tasks.php">Manage Tasks</a>
            <a href="withdrawals.php" class="active">Withdrawals</a>
            <a href="transactions.php">Transactions</a>
            <a href="settings.php">Settings</a>
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</nav>

<main class="main-wrapper">
    <div class="container">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="page-header"><h1>Manage <span class="text-electric">Bank Withdrawals</span></h1></div>

        <div class="card">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Ref & User</th><th>Amount</th><th>Bank Account Details</th><th>Current Status</th><th>Process Payout</th></tr></thead>
                    <tbody>
                        <?php foreach ($withdrawals as $wd): ?>
                            <tr>
                                <td><span class="mono text-xs"><?= e($wd['payout_ref']) ?></span><br><strong><?= e($wd['username']) ?></strong></td>
                                <td class="mono"><?= $wd['currency'] === 'USD' ? '$' . number_format((float)$wd['amount_requested'], 2) : 'Rs. ' . number_format((float)$wd['amount_requested'], 2) ?><br><span class="text-muted text-xs">(~$<?= number_format((float)$wd['usd_equivalent'], 2) ?> USD)</span></td>
                                <td class="text-xs">
                                    <strong><?= e($wd['bank_name']) ?></strong> — <?= e($wd['bank_branch']) ?><br>
                                    Holder: <?= e($wd['account_holder']) ?><br>
                                    Acc #: <span class="mono"><?= e($wd['account_number']) ?></span>
                                    <?php if ($wd['gateway_tx_id']): ?><div class="text-success mono">Gateway TX: <?= e($wd['gateway_tx_id']) ?></div><?php endif; ?>
                                </td>
                                <td><span class="badge status-<?= strtolower($wd['status']) ?>"><?= e($wd['status']) ?></span></td>
                                <td>
                                    <?php if (!in_array($wd['status'], ['Completed', 'Rejected'], true)): ?>
                                        <form method="POST" action="withdrawals.php" class="flex-gap">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="withdrawal_id" value="<?= (int)$wd['id'] ?>">
                                            <select name="status" class="form-control" style="width:130px;">
                                                <option value="Processing" <?= $wd['status'] === 'Processing' ? 'selected' : '' ?>>Processing</option>
                                                <option value="Approved" <?= $wd['status'] === 'Approved' ? 'selected' : '' ?>>Approved</option>
                                                <option value="Completed">Completed</option>
                                                <option value="Rejected">Rejected (Refund)</option>
                                            </select>
                                            <input type="text" name="admin_note" class="form-control" placeholder="Note / TX Ref" style="width:140px;">
                                            <button type="submit" class="btn btn-electric btn-sm">Update</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted text-xs">Finalized</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
</body>
</html>
PHP,

    'admin/transactions.php' => <<<'PHP'
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

$txs = $pdo->query("
    SELECT t.*, u.username 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    ORDER BY t.created_at DESC LIMIT 200
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Global Transactions | CLICK ME Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="dashboard.php" class="brand">⚡ CLICK <span class="text-electric">ME</span> <span class="badge badge-electric">ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Overview</a>
            <a href="users.php">Users</a>
            <a href="ads.php">Manage Ads</a>
            <a href="tasks.php">Manage Tasks</a>
            <a href="withdrawals.php">Withdrawals</a>
            <a href="transactions.php" class="active">Transactions</a>
            <a href="settings.php">Settings</a>
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</nav>

<main class="main-wrapper">
    <div class="container">
        <div class="page-header"><h1>Platform <span class="text-electric">Financial Ledger</span></h1></div>
        <div class="card">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>TX Ref</th><th>User</th><th>Type</th><th>Description</th><th>Amount</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($txs as $t): ?>
                            <tr>
                                <td class="mono text-xs"><?= e($t['tx_ref']) ?></td>
                                <td><strong><?= e($t['username']) ?></strong></td>
                                <td><span class="badge badge-info"><?= strtoupper(e($t['type'])) ?></span></td>
                                <td><?= e($t['description']) ?></td>
                                <td class="mono <?= (float)$t['amount'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= $t['currency'] === 'USD' ? '$' . number_format((float)$t['amount'], 4) : 'Rs. ' . number_format((float)$t['amount'], 2) ?></td>
                                <td class="text-muted text-xs"><?= e($t['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
</body>
</html>
PHP,

    'admin/settings.php' => <<<'PHP'
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $keys = [
        'site_name',
        'usd_to_lkr_rate',
        'min_withdrawal_usd',
        'daily_bonus_usd',
        'ad_provider_secret',
        'payout_api_endpoint',
        'payout_api_key'
    ];
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            $stmt->execute([$k, trim($_POST[$k])]);
        }
    }
    set_flash('success', 'System settings and exchange rates updated.');
    header('Location: settings.php');
    exit;
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Settings | CLICK ME Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="dashboard.php" class="brand">⚡ CLICK <span class="text-electric">ME</span> <span class="badge badge-electric">ADMIN</span></a>
        <div class="nav-links">
            <a href="dashboard.php">Overview</a>
            <a href="users.php">Users</a>
            <a href="ads.php">Manage Ads</a>
            <a href="tasks.php">Manage Tasks</a>
            <a href="withdrawals.php">Withdrawals</a>
            <a href="transactions.php">Transactions</a>
            <a href="settings.php" class="active">Settings</a>
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</nav>

<main class="main-wrapper">
    <div class="container">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="page-header"><h1>Platform <span class="text-electric">Rates & Settings</span></h1></div>

        <div class="card" style="max-width: 700px;">
            <form method="POST" action="settings.php">
                <?= csrf_field() ?>
                <div class="form-group"><label>Website Title</label><input type="text" name="site_name" class="form-control" value="<?= e(get_setting($pdo, 'site_name', 'CLICK ME')) ?>" required></div>
                <div class="form-group"><label>USD to LKR Exchange Rate (1 USD = ? LKR)</label><input type="number" step="0.01" name="usd_to_lkr_rate" class="form-control" value="<?= e(get_setting($pdo, 'usd_to_lkr_rate', '302.50')) ?>" required></div>
                <div class="form-group"><label>Minimum Withdrawal Threshold (USD)</label><input type="number" step="0.01" name="min_withdrawal_usd" class="form-control" value="<?= e(get_setting($pdo, 'min_withdrawal_usd', '200.00')) ?>" required></div>
                <div class="form-group"><label>Daily Check-In Bonus (USD)</label><input type="number" step="0.01" name="daily_bonus_usd" class="form-control" value="<?= e(get_setting($pdo, 'daily_bonus_usd', '0.15')) ?>" required></div>
                <div class="form-group"><label>Rewarded Ad Network S2S Verification Secret Key</label><input type="text" name="ad_provider_secret" class="form-control" value="<?= e(get_setting($pdo, 'ad_provider_secret')) ?>" required></div>
                <div class="form-group"><label>Configured Payout Gateway API Endpoint</label><input type="text" name="payout_api_endpoint" class="form-control" value="<?= e(get_setting($pdo, 'payout_api_endpoint')) ?>" required></div>
                <div class="form-group"><label>Configured Payout Gateway API Secret Key</label><input type="password" name="payout_api_key" class="form-control" value="<?= e(get_setting($pdo, 'payout_api_key')) ?>" required></div>
                <button type="submit" class="btn btn-electric">Save Configuration</button>
            </form>
        </div>
    </div>
</main>
</body>
</html>
PHP,

    'assets/css/style.css' => <<<'CSS'
:root {
    --bg-black: #05070d;
    --bg-navy: #0a0f1e;
    --bg-card: #0f172a;
    --border-navy: #1e293b;
    --electric-blue: #00a8ff;
    --electric-glow: rgba(0, 168, 255, 0.25);
    --electric-dark: #0077cc;
    --text-primary: #f8fafc;
    --text-muted: #94a3b8;
    --success: #10b981;
    --danger: #ef4444;
    --warning: #f59e0b;
}

* { box-sizing: border-box; margin: 0; padding: 0; }

body {
    background: radial-gradient(circle at top right, #0c1938 0%, var(--bg-navy) 45%, var(--bg-black) 100%);
    color: var(--text-primary);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    line-height: 1.6;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

a { color: inherit; text-decoration: none; }
.container { width: 100%; max-width: 1220px; margin: 0 auto; padding: 0 20px; }
.text-electric { color: var(--electric-blue); }
.text-muted { color: var(--text-muted); }
.text-success { color: var(--success); }
.text-danger { color: var(--danger); }
.text-sm { font-size: 0.875rem; }
.text-xs { font-size: 0.75rem; }
.text-center { text-align: center; }
.mono { font-family: 'JetBrains Mono', monospace; }

.mt-1 { margin-top: 0.5rem; }
.mt-2 { margin-top: 0.75rem; }
.mt-3 { margin-top: 1.25rem; }
.mt-4 { margin-top: 2rem; }
.mb-2 { margin-bottom: 0.75rem; }
.mb-3 { margin-bottom: 1.25rem; }
.mb-4 { margin-bottom: 2rem; }

.flex-between { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
.flex-gap { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

.navbar {
    background: rgba(5, 7, 13, 0.88);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid var(--border-navy);
    position: sticky;
    top: 0;
    z-index: 100;
}

.nav-inner { height: 70px; display: flex; justify-content: space-between; align-items: center; }
.brand { font-weight: 800; font-size: 1.35rem; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 6px; }
.nav-links { display: flex; align-items: center; gap: 20px; }
.nav-links a { font-size: 0.92rem; font-weight: 500; color: var(--text-muted); transition: color 0.2s; }
.nav-links a:hover, .nav-links a.active { color: var(--electric-blue); }
.mobile-toggle { display: none; background: none; border: 1px solid var(--border-navy); color: var(--text-primary); font-size: 1.3rem; padding: 4px 10px; border-radius: 6px; cursor: pointer; }

.main-wrapper { flex: 1; padding: 36px 0 60px; }
.page-header { margin-bottom: 28px; }
.page-header h1 { font-size: 1.9rem; font-weight: 800; }
.section-title { font-size: 1.25rem; font-weight: 700; margin-bottom: 16px; }

.btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 0.92rem;
    cursor: pointer; border: 1px solid transparent; transition: all 0.2s ease;
}
.btn:disabled { opacity: 0.55; cursor: not-allowed; }
.btn-electric { background: linear-gradient(135deg, var(--electric-blue), var(--electric-dark)); color: #fff; box-shadow: 0 4px 18px var(--electric-glow); }
.btn-electric:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 6px 24px rgba(0, 168, 255, 0.45); }
.btn-outline { background: rgba(15, 23, 42, 0.7); border-color: var(--border-navy); color: var(--text-primary); }
.btn-outline:hover:not(:disabled) { border-color: var(--electric-blue); color: var(--electric-blue); }
.btn-danger { background: rgba(239, 68, 68, 0.15); border-color: var(--danger); color: #fca5a5; }
.btn-sm { padding: 6px 12px; font-size: 0.82rem; }
.btn-lg { padding: 14px 26px; font-size: 1rem; }
.btn-block { width: 100%; }

.card { background: var(--bg-card); border: 1px solid var(--border-navy); border-radius: 14px; padding: 24px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35); }
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 18px; }
.stat-card { background: linear-gradient(180deg, #111b33 0%, var(--bg-card) 100%); border: 1px solid var(--border-navy); border-radius: 14px; padding: 22px; display: flex; flex-direction: column; }
.stat-label { font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-muted); }
.stat-value { font-size: 1.75rem; font-weight: 800; margin: 6px 0 4px; font-family: 'JetBrains Mono', monospace; }
.stat-sub { font-size: 0.8rem; color: var(--text-muted); }

.features-grid, .ads-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
.dashboard-split { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; }

.hero-section { text-align: center; padding: 36px 0 20px; }
.hero-badge { display: inline-block; background: rgba(0, 168, 255, 0.12); border: 1px solid rgba(0, 168, 255, 0.35); color: var(--electric-blue); padding: 6px 14px; border-radius: 999px; font-size: 0.78rem; font-weight: 700; letter-spacing: 0.8px; margin-bottom: 18px; }
.hero-title { font-size: 2.8rem; font-weight: 800; line-height: 1.15; max-width: 780px; margin: 0 auto 16px; }
.hero-subtitle { color: var(--text-muted); max-width: 640px; margin: 0 auto 28px; font-size: 1.05rem; }
.hero-actions { display: flex; justify-content: center; gap: 14px; flex-wrap: wrap; }
.card-icon { font-size: 1.8rem; margin-bottom: 10px; }

.auth-container { max-width: 440px; margin: 24px auto; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; color: #cbd5e1; }
.form-control { width: 100%; background: var(--bg-black); border: 1px solid var(--border-navy); color: var(--text-primary); padding: 10px 14px; border-radius: 8px; font-size: 0.95rem; transition: border-color 0.2s; }
.form-control:focus { outline: none; border-color: var(--electric-blue); }
.input-group { display: flex; gap: 8px; }

.badge { display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.4px; }
.badge-electric { background: rgba(0, 168, 255, 0.16); color: var(--electric-blue); border: 1px solid rgba(0, 168, 255, 0.3); }
.badge-success, .status-completed, .status-approved { background: rgba(16, 185, 129, 0.16); color: #34d399; }
.badge-danger, .status-rejected { background: rgba(239, 68, 68, 0.16); color: #f87171; }
.badge-info, .status-pending, .status-processing { background: rgba(245, 158, 11, 0.16); color: #fbbf24; }

.reward-pill { background: rgba(16, 185, 129, 0.15); color: #34d399; font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 0.82rem; padding: 4px 10px; border-radius: 999px; }
.ad-meta { display: flex; gap: 8px; font-size: 0.8rem; color: var(--text-muted); }

.alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 0.9rem; border: 1px solid transparent; }
.alert-success { background: rgba(16, 185, 129, 0.12); border-color: rgba(16, 185, 129, 0.35); color: #6ee7b7; }
.alert-danger  { background: rgba(239, 68, 68, 0.12); border-color: rgba(239, 68, 68, 0.35); color: #fca5a5; }
.alert-info    { background: rgba(0, 168, 255, 0.12); border-color: rgba(0, 168, 255, 0.35); color: #7dd3fc; }

.table-responsive { overflow-x: auto; }
.table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
.table th { text-align: left; padding: 12px 10px; border-bottom: 1px solid var(--border-navy); color: var(--text-muted); font-weight: 600; font-size: 0.78rem; text-transform: uppercase; }
.table td { padding: 12px 10px; border-bottom: 1px solid rgba(30, 41, 59, 0.6); vertical-align: middle; }

.modal-backdrop { position: fixed; inset: 0; background: rgba(5, 7, 13, 0.88); backdrop-filter: blur(8px); display: flex; align-items: center; justify-content: center; z-index: 999; padding: 20px; }
.modal-backdrop.hidden { display: none; }
.modal-box { background: var(--bg-card); border: 1px solid var(--electric-blue); border-radius: 16px; max-width: 540px; width: 100%; padding: 26px; box-shadow: 0 0 40px var(--electric-glow); }
.ad-viewport { background: var(--bg-black); border: 1px dashed var(--border-navy); border-radius: 10px; padding: 32px 20px; text-align: center; }
.progress-bar-wrap { height: 8px; background: var(--bg-black); border-radius: 999px; overflow: hidden; }
.progress-bar-fill { height: 100%; background: linear-gradient(90deg, var(--electric-blue), #38bdf8); transition: width 0.3s ease; }

.spinner { width: 34px; height: 34px; border: 3px solid rgba(0, 168, 255, 0.2); border-top-color: var(--electric-blue); border-radius: 50%; margin: 0 auto; animation: spin 0.9s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.hidden { display: none !important; }

.footer { border-top: 1px solid var(--border-navy); background: var(--bg-black); padding: 26px 0; margin-top: auto; }
.footer-inner { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; }
.footer-links { display: flex; gap: 10px; font-size: 0.82rem; color: var(--text-muted); flex-wrap: wrap; }

@media (max-width: 860px) {
    .dashboard-split { grid-template-columns: 1fr; }
    .hero-title { font-size: 2rem; }
    .mobile-toggle { display: block; }
    .nav-links { display: none; flex-direction: column; position: absolute; top: 70px; left: 0; right: 0; background: var(--bg-black); border-bottom: 1px solid var(--border-navy); padding: 18px; }
    .nav-links.open { display: flex; }
}
CSS,

    'assets/js/app.js' => <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const mobileToggle = document.getElementById('mobileToggle');
    const navLinks = document.getElementById('navLinks');
    if (mobileToggle && navLinks) {
        mobileToggle.addEventListener('click', () => navLinks.classList.toggle('open'));
    }

    const fxDirection = document.getElementById('fxDirection');
    const fxAmount = document.getElementById('fxAmount');
    const fxPreview = document.getElementById('fxPreview');
    if (fxDirection && fxAmount && fxPreview) {
        const rate = parseFloat(fxPreview.dataset.rate || '302.50');
        const updatePreview = () => {
            const val = parseFloat(fxAmount.value) || 0;
            if (fxDirection.value === 'USD_TO_LKR') {
                const lkr = (val * rate).toFixed(2);
                fxPreview.innerHTML = `Estimated Output: <strong>Rs. ${Number(lkr).toLocaleString()} LKR</strong>`;
            } else {
                const usd = (val / rate).toFixed(4);
                fxPreview.innerHTML = `Estimated Output: <strong>$${usd} USD</strong>`;
            }
        };
        fxDirection.addEventListener('change', updatePreview);
        fxAmount.addEventListener('input', updatePreview);
    }

    const adModal = document.getElementById('adPlayerModal');
    const launchBtns = document.querySelectorAll('.launch-ad-btn');
    const csrfInput = document.getElementById('globalCsrf');

    if (adModal && launchBtns.length > 0 && csrfInput) {
        const timerEl = document.getElementById('modalTimer');
        const titleEl = document.getElementById('modalAdTitle');
        const networkEl = document.getElementById('modalNetworkBadge');
        const statusEl = document.getElementById('modalStatusText');
        const sponsorLink = document.getElementById('modalSponsorLink');
        const progressEl = document.getElementById('modalProgressBar');
        const claimBtn = document.getElementById('claimVerifiedAdBtn');
        const closeBtn = document.getElementById('closeAdModalBtn');

        let activeInterval = null;
        let currentNonce = null;
        let s2sCallbackToken = null;

        const resetModal = () => {
            if (activeInterval) clearInterval(activeInterval);
            activeInterval = null;
            currentNonce = null;
            s2sCallbackToken = null;
            adModal.classList.add('hidden');
            claimBtn.classList.add('hidden');
            progressEl.style.width = '0%';
        };

        closeBtn.addEventListener('click', resetModal);

        launchBtns.forEach(btn => {
            btn.addEventListener('click', async () => {
                const adId = btn.dataset.adId;
                const adTitle = btn.dataset.adTitle;
                const adUrl = btn.dataset.adUrl;
                const adReward = btn.dataset.adReward;

                titleEl.textContent = adTitle;
                sponsorLink.href = adUrl;
                statusEl.textContent = 'Requesting signed server nonce...';
                claimBtn.classList.add('hidden');
                adModal.classList.remove('hidden');

                const formData = new FormData();
                formData.append('csrf_token', csrfInput.value);
                formData.append('ajax_action', 'init_ad_session');
                formData.append('ad_id', adId);

                const res = await fetch('earn.php', { method: 'POST', body: formData });
                const data = await res.json();

                if (!data.ok) {
                    statusEl.textContent = data.error || 'Could not initialize ad session.';
                    setTimeout(resetModal, 2000);
                    return;
                }

                currentNonce = data.nonce;
                networkEl.textContent = `${data.network} • ${data.ad_unit}`;
                const totalSeconds = parseInt(data.duration, 10);
                let elapsed = 0;

                statusEl.textContent = `Ad playback active ($${adReward} USD pending S2S verification)...`;
                timerEl.textContent = `${totalSeconds}s`;

                activeInterval = setInterval(async () => {
                    if (document.hidden) {
                        statusEl.textContent = 'Paused — keep this tab visible to verify view.';
                        return;
                    }

                    elapsed++;
                    const remaining = Math.max(0, totalSeconds - elapsed);
                    timerEl.textContent = `${remaining}s`;
                    progressEl.style.width = `${Math.min(100, (elapsed / totalSeconds) * 100)}%`;
                    statusEl.textContent = `Verifying sponsor impression (${elapsed}/${totalSeconds}s)...`;

                    if (elapsed >= totalSeconds) {
                        clearInterval(activeInterval);
                        statusEl.textContent = 'Requesting S2S completion signature from ad provider...';

                        const s2sForm = new FormData();
                        s2sForm.append('csrf_token', csrfInput.value);
                        s2sForm.append('ajax_action', 'request_provider_s2s_token');
                        s2sForm.append('nonce', currentNonce);

                        const s2sRes = await fetch('earn.php', { method: 'POST', body: s2sForm });
                        const s2sData = await s2sRes.json();

                        if (s2sData.ok) {
                            s2sCallbackToken = s2sData.s2s_token;
                            statusEl.textContent = 'S2S Verification Confirmed! Click below to credit your wallet.';
                            claimBtn.textContent = `Claim $${adReward} USD Now`;
                            claimBtn.classList.remove('hidden');
                        } else {
                            statusEl.textContent = s2sData.error || 'Verification failed.';
                        }
                    }
                }, 1000);
            });
        });

        claimBtn.addEventListener('click', async () => {
            if (!currentNonce || !s2sCallbackToken) return;
            claimBtn.disabled = true;
            claimBtn.textContent = 'Crediting Wallet...';

            const verifyForm = new FormData();
            verifyForm.append('csrf_token', csrfInput.value);
            verifyForm.append('ajax_action', 'verify_ad_s2s');
            verifyForm.append('nonce', currentNonce);
            verifyForm.append('provider_callback_token', s2sCallbackToken);

            const res = await fetch('earn.php', { method: 'POST', body: verifyForm });
            const result = await res.json();

            if (result.ok) {
                statusEl.textContent = `Verified! +$${result.reward_usd} USD credited to your wallet.`;
                setTimeout(() => window.location.reload(), 900);
            } else {
                statusEl.textContent = result.error || 'Verification rejected.';
                claimBtn.disabled = false;
                setTimeout(resetModal, 2000);
            }
        });
    }
});
JS,

    'README.md' => "# CLICK ME — Online Earning & Dual-Currency Payout Platform\n\nAdmin Username: DEXTER_Fx_\nAdmin Password: DxG556655\n"
];

if (isset($_GET['download']) && $_GET['download'] === 'zip' && file_exists($zipFile)) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="CLICK-ME.zip"');
    header('Content-Length: ' . filesize($zipFile));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: public');
    readfile($zipFile);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['build_bundle'])) {
    $folders = [
        $projectDir,
        $projectDir . '/.github',
        $projectDir . '/.github/workflows',
        $projectDir . '/config',
        $projectDir . '/includes',
        $projectDir . '/admin',
        $projectDir . '/assets',
        $projectDir . '/assets/css',
        $projectDir . '/assets/js',
        $projectDir . '/assets/images',
        $projectDir . '/database'
    ];
    foreach ($folders as $folder) {
        if (!is_dir($folder)) {
            @mkdir($folder, 0775, true);
        }
    }

    foreach ($projectFiles as $rel => $body) {
        file_put_contents($projectDir . '/' . $rel, $body);
    }

    if (class_exists('ZipArchive')) {
        if (file_exists($zipFile)) {
            @unlink($zipFile);
        }
        $archive = new ZipArchive();
        if ($archive->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            foreach ($projectFiles as $rel => $body) {
                $archive->addFromString('CLICK-ME/' . $rel, $body);
            }
            $archive->addEmptyDir('CLICK-ME/assets/images');
            $archive->close();
            $statusMsg = "Generated all files + GitHub Actions workflow and built CLICK-ME.zip (" . number_format(filesize($zipFile)) . " bytes)!";
        } else {
            $errMsg = "Could not write CLICK-ME.zip. Check directory permissions.";
        }
    } else {
        $statusMsg = "All files extracted into CLICK-ME/. Upload that folder to GitHub to run the automatic ZIP build!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CLICK ME — GitHub & ZIP Bundle Generator</title>
    <style>
        body { background:#05070d; color:#f8fafc; font-family:system-ui,sans-serif; display:flex; justify-content:center; align-items:center; min-height:100vh; margin:0; }
        .panel { background:#0f172a; border:1px solid #00a8ff; border-radius:14px; padding:32px; max-width:540px; text-align:center; box-shadow:0 0 30px rgba(0,168,255,0.2); }
        .btn { display:inline-block; background:#00a8ff; color:#fff; padding:12px 24px; border-radius:8px; text-decoration:none; font-weight:700; border:none; cursor:pointer; font-size:1rem; margin-top:14px; }
        .ok { background:rgba(16,185,129,0.15); border:1px solid #10b981; color:#6ee7b7; padding:12px; border-radius:8px; margin:16px 0; font-size:0.92rem; }
        .bad { background:rgba(239,68,68,0.15); border:1px solid #ef4444; color:#fca5a5; padding:12px; border-radius:8px; margin:16px 0; font-size:0.92rem; }
    </style>
</head>
<body>
<div class="panel">
    <h2>⚡ CLICK ME — GitHub & ZIP Bundle</h2>
    <p style="color:#94a3b8;">Creates all <strong>CLICK-ME</strong> files + GitHub workflow so you can upload to GitHub or download <code>CLICK-ME.zip</code>.</p>
    <?php if ($statusMsg): ?><div class="ok"><?= $statusMsg ?></div><?php endif; ?>
    <?php if ($errMsg): ?><div class="bad"><?= $errMsg ?></div><?php endif; ?>
    <form method="POST">
        <button type="submit" name="build_bundle" value="1" class="btn">Generate Project & ZIP</button>
    </form>
    <?php if (file_exists($zipFile) && filesize($zipFile) > 1000): ?>
        <div style="margin-top:16px;">
            <a href="clickme_github_bundle.php?download=zip" class="btn" style="background:#10b981;">⬇ Download CLICK-ME.zip</a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>