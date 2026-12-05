<?php
require_once __DIR__ . '/includes/auth.php';
if (isset($_GET['t']) && hash_equals($_SESSION['csrf'] ?? '', $_GET['t'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']); }
    session_destroy();
    session_start(); flash('You have been logged out.');
}
redirect(BASE_URL . '/login.php');
