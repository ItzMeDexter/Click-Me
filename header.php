<?php
require_once __DIR__ . '/auth.php';
$B = BASE_URL; $isAdm = !empty($_SESSION['admin_id']); $isUsr = !empty($_SESSION['user_id']); $inAdmin = !empty($isAdminPage);
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'CLICK ME') ?> • <?= e(setting('site_name', 'CLICK ME')) ?></title>
<link rel="stylesheet" href="<?= $B ?>/assets/css/style.css"></head>
<body data-csrf="<?= e(csrf_token()) ?>">
<header class="nav"><a class="logo" href="<?= $B ?>/">CLICK<span>ME</span></a>
<button class="burger" id="burger" aria-label="Menu">&#9776;</button>
<nav id="menu">
<?php if ($inAdmin && $isAdm): ?>
<a href="<?= $B ?>/admin/dashboard.php">Dashboard</a><a href="<?= $B ?>/admin/users.php">Users</a><a href="<?= $B ?>/admin/ads.php">Ads</a><a href="<?= $B ?>/admin/tasks.php">Tasks</a><a href="<?= $B ?>/admin/withdrawals.php">Withdrawals</a><a href="<?= $B ?>/admin/transactions.php">Transactions</a><a href="<?= $B ?>/admin/settings.php">Settings</a><a class="btn sm ghost" href="<?= $B ?>/logout.php?t=<?= e(csrf_token()) ?>">Logout</a>
<?php elseif ($isUsr): ?>
<a href="<?= $B ?>/dashboard.php">Dashboard</a><a href="<?= $B ?>/earn.php">Earn</a><a href="<?= $B ?>/wallet.php">Wallet</a><a href="<?= $B ?>/withdraw.php">Withdraw</a><a href="<?= $B ?>/transactions.php">Transactions</a><a href="<?= $B ?>/profile.php">Profile</a><a class="btn sm ghost" href="<?= $B ?>/logout.php?t=<?= e(csrf_token()) ?>">Logout</a>
<?php elseif ($isAdm): ?>
<a href="<?= $B ?>/admin/dashboard.php">Admin Panel</a><a class="btn sm ghost" href="<?= $B ?>/logout.php?t=<?= e(csrf_token()) ?>">Logout</a>
<?php else: ?>
<a href="<?= $B ?>/login.php">Login</a><a class="btn sm" href="<?= $B ?>/register.php">Register</a>
<?php endif; ?>
</nav></header>
<main class="wrap"><?php show_flash(); ?>
