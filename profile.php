<?php
require_once __DIR__ . '/includes/auth.php';
$u = require_login(); $uid = (int)$u['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'email') {
        $em = strtolower(trim($_POST['email'] ?? ''));
        if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) flash('Current password is incorrect.', 'err');
        elseif (!filter_var($em, FILTER_VALIDATE_EMAIL)) flash('Invalid email.', 'err');
        elseif (q('SELECT 1 FROM users WHERE email=? AND id<>?', [$em, $uid])->fetch()) flash('Email already in use.', 'err');
        else { q('UPDATE users SET email=? WHERE id=?', [$em, $uid]); flash('Email updated.'); }
    } else {
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) flash('Current password is incorrect.', 'err');
        elseif (strlen($new) < 8 || $new !== ($_POST['new2'] ?? '')) flash('New passwords must match and be 8+ characters.', 'err');
        else { q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $uid]); session_regenerate_id(true); flash('Password changed.'); }
    }
    redirect('profile.php');
}
$title = 'Profile';
require __DIR__ . '/includes/header.php';
?>
<h1>Profile</h1>
<p class="muted">Username: <b><?= e($u['username']) ?></b> &middot; Member since <?= e(date('M d, Y', strtotime($u['created_at']))) ?></p>
<div class="grid2">
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="email"><h3>Change email</h3>
<label>Email<input type="email" name="email" value="<?= e($u['email']) ?>" required></label>
<label>Current password<input type="password" name="current" required></label><button class="btn full">Update email</button></form>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="password"><h3>Change password</h3>
<label>Current password<input type="password" name="current" required></label>
<label>New password<input type="password" name="new" minlength="8" required></label>
<label>Confirm new password<input type="password" name="new2" minlength="8" required></label><button class="btn full">Change password</button></form>
</div>
<?php require __DIR__ . '/includes/footer.php';
