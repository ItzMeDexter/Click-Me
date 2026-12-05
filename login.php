<?php
require_once __DIR__ . '/includes/auth.php';
if (!empty($_SESSION['admin_id'])) redirect(BASE_URL . '/admin/dashboard.php');
if (!empty($_SESSION['user_id'])) redirect(BASE_URL . '/dashboard.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r = attempt_login(trim($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''));
    if ($r === 'admin') redirect(BASE_URL . '/admin/dashboard.php');
    if ($r === 'user') redirect(BASE_URL . '/dashboard.php');
    flash(substr($r, 1), 'err');
    redirect(BASE_URL . '/login.php');
}
$title = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="auth card">
  <h2>Welcome back</h2>
  <form method="post" autocomplete="on"><?= csrf_field() ?>
    <label>Username<input name="username" required maxlength="40" autofocus></label>
    <label>Password<input type="password" name="password" required></label>
    <button class="btn full">Login</button>
  </form>
  <p class="muted center"><a href="forgot_password.php">Forgot password?</a> &middot; <a href="register.php">Create account</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php';
