<?php
require_once __DIR__ . '/includes/auth.php';
$tok = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$u = preg_match('/^[a-f0-9]{64}$/', $tok) ? q('SELECT id FROM users WHERE reset_token=? AND reset_expires > NOW()', [hash('sha256', $tok)])->fetch() : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $u) {
    csrf_check();
    $pw = (string)($_POST['password'] ?? '');
    if (strlen($pw) < 8 || $pw !== ($_POST['password2'] ?? '')) { flash('Passwords must match and be at least 8 characters.', 'err'); redirect('reset_password.php?token=' . $tok); }
    q('UPDATE users SET password_hash=?, reset_token=NULL, reset_expires=NULL WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    flash('Password updated. You can log in now.'); redirect(BASE_URL . '/login.php');
}
$title = 'New password';
require __DIR__ . '/includes/header.php';
?>
<div class="auth card">
<?php if (!$u): ?><h2>Link invalid</h2><p class="muted">This reset link is invalid or expired.</p><a class="btn" href="forgot_password.php">Request new link</a>
<?php else: ?><h2>Choose new password</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($tok) ?>">
    <label>New password<input type="password" name="password" required minlength="8"></label>
    <label>Confirm password<input type="password" name="password2" required minlength="8"></label>
    <button class="btn full">Update password</button>
  </form><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
