<?php
require_once __DIR__ . '/../includes/auth.php';
if (!empty($_SESSION['admin_id']) && q('SELECT 1 FROM admin_users WHERE id=?', [$_SESSION['admin_id']])->fetch()) redirect('dashboard.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r = attempt_login(trim($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''), true);
    if ($r === 'admin') redirect('dashboard.php');
    flash(substr($r, 1), 'err'); redirect('index.php');
}
$title = 'Admin login'; $isAdminPage = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="auth card"><h2>Administrator login</h2>
<form method="post"><?= csrf_field() ?>
<label>Admin username<input name="username" required autofocus></label>
<label>Password<input type="password" name="password" required></label>
<button class="btn full">Login</button></form></div>
<?php require __DIR__ . '/../includes/footer.php';
