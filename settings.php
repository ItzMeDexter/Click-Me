<?php
require_once __DIR__ . '/../includes/auth.php'; $adm = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['action'] ?? '';
    if ($a === 'settings') {
        $num = fn($k, $min, $max) => is_numeric($_POST[$k] ?? '') && $_POST[$k] >= $min && $_POST[$k] <= $max;
        if (!$num('usd_lkr', 1, 100000) || !$num('min_withdrawal_usd', 1, 1000000) || !$num('daily_bonus_usd', 0, 100) || !$num('max_daily_ads', 1, 1000) || !$num('conversion_fee_percent', 0, 50)) flash('Invalid numeric value.', 'err');
        else {
            foreach (['usd_lkr', 'min_withdrawal_usd', 'daily_bonus_usd', 'max_daily_ads', 'conversion_fee_percent'] as $k) set_setting($k, (string)$_POST[$k]);
            set_setting('site_name', substr(trim($_POST['site_name'] ?? 'CLICK ME'), 0, 40) ?: 'CLICK ME');
            set_setting('mail_from', filter_var($_POST['mail_from'] ?? '', FILTER_VALIDATE_EMAIL) ?: 'no-reply@example.com');
            set_setting('registration_open', isset($_POST['registration_open']) ? '1' : '0');
            set_setting('ad_test_mode', isset($_POST['ad_test_mode']) ? '1' : '0');
            flash('Settings saved.');
        }
    }
    if ($a === 'secret') { set_setting('ad_secret', bin2hex(random_bytes(24))); flash('New ad verification secret generated. Update it at your ad provider.'); }
    if ($a === 'password') {
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), $adm['password_hash'])) flash('Current password incorrect.', 'err');
        elseif (strlen($new) < 10 || $new !== ($_POST['new2'] ?? '')) flash('New password must match and be 10+ characters.', 'err');
        else { q('UPDATE admin_users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $adm['id']]); flash('Admin password changed.'); }
    }
    redirect('settings.php');
}
$title = 'Settings'; $isAdminPage = true;
$scheme = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
require __DIR__ . '/../includes/header.php';
?>
<h1>Website settings</h1>
<form method="post" class="card grid2"><?= csrf_field() ?><input type="hidden" name="action" value="settings">
<label>Site name<input name="site_name" value="<?= e(setting('site_name')) ?>"></label>
<label>Exchange rate (1 USD = ? LKR)<input name="usd_lkr" value="<?= e(setting('usd_lkr')) ?>"></label>
<label>Conversion fee %<input name="conversion_fee_percent" value="<?= e(setting('conversion_fee_percent')) ?>"></label>
<label>Minimum withdrawal (USD)<input name="min_withdrawal_usd" value="<?= e(setting('min_withdrawal_usd')) ?>"></label>
<label>Daily bonus (USD)<input name="daily_bonus_usd" value="<?= e(setting('daily_bonus_usd')) ?>"></label>
<label>Max ads per user per day<input name="max_daily_ads" value="<?= e(setting('max_daily_ads')) ?>"></label>
<label>Mail "From" address<input name="mail_from" value="<?= e(setting('mail_from')) ?>"></label>
<div><label class="chk"><input type="checkbox" name="registration_open" <?= setting('registration_open') === '1' ? 'checked' : '' ?>> Registration open</label>
<label class="chk"><input type="checkbox" name="ad_test_mode" <?= setting('ad_test_mode') === '1' ? 'checked' : '' ?>> Ad TEST mode (timer-based rewards — never use in production)</label></div>
<div class="end"><button class="btn full">Save settings</button></div></form>
<section class="card"><h3>Ad provider verification</h3>
<p class="muted">Configure your rewarded-ad provider's server-side callback (postback) URL as:</p>
<p><code><?= e($scheme . '://' . $_SERVER['HTTP_HOST'] . BASE_URL) ?>/ad_callback.php?token={TOKEN}&amp;sig={SIGNATURE}</code></p>
<p class="muted">Signature = HMAC-SHA256 of the token with the secret below (hex). Secret: <code><?= e(setting('ad_secret')) ?></code></p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="secret"><button class="btn sm ghost" onclick="return confirm('Regenerate secret?')">Regenerate secret</button></form></section>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="password"><h3>Change admin password</h3>
<label>Current password<input type="password" name="current" required></label><label>New password (10+ chars)<input type="password" name="new" minlength="10" required></label><label>Confirm<input type="password" name="new2" minlength="10" required></label><button class="btn">Change password</button></form>
<?php require __DIR__ . '/../includes/footer.php';
