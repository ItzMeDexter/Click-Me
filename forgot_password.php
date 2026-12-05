<?php
require_once __DIR__ . '/includes/auth.php';
$link = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $em = strtolower(trim($_POST['email'] ?? ''));
    if (filter_var($em, FILTER_VALIDATE_EMAIL) && q('SELECT COUNT(*) c FROM login_attempts WHERE ip=? AND username=? AND created_at > (NOW() - INTERVAL 1 HOUR)', [client_ip(), 'reset'])->fetch()['c'] < 5) {
        login_fail('reset');
        $u = q("SELECT id,username FROM users WHERE email=? AND status='active'", [$em])->fetch();
        if ($u) {
            $tok = bin2hex(random_bytes(32));
            q('UPDATE users SET reset_token=?, reset_expires=(NOW() + INTERVAL 1 HOUR) WHERE id=?', [hash('sha256', $tok), $u['id']]);
            $scheme = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
            $url = $scheme . '://' . $_SERVER['HTTP_HOST'] . BASE_URL . '/reset_password.php?token=' . $tok;
            $body = "Hello {$u['username']},\n\nReset your CLICK ME password (valid 1 hour):\n$url\n\nIgnore this email if you did not request it.";
            @mail($em, 'CLICK ME password reset', $body, 'From: ' . setting('mail_from', 'no-reply@example.com'));
            if (DEBUG_RESET_LINK) $link = $url;
        }
    }
    flash('If that email is registered, a reset link has been sent.');
    if (!$link) redirect(BASE_URL . '/forgot_password.php');
}
$title = 'Forgot password';
require __DIR__ . '/includes/header.php';
?>
<div class="auth card">
  <h2>Reset password</h2>
  <?php if ($link): ?><div class="alert ok">Debug link: <a href="<?= e($link) ?>"><?= e($link) ?></a></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <label>Registered email<input type="email" name="email" required></label>
    <button class="btn full">Send reset link</button>
  </form>
  <p class="muted center"><a href="login.php">Back to login</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php';
