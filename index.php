<?php
$title = 'Earn by watching ads';
require_once __DIR__ . '/includes/header.php';
$users = q('SELECT COUNT(*) c FROM users')->fetch()['c'];
?>
<section class="hero">
  <h1>Watch ads. <span class="glow">Earn real rewards.</span></h1>
  <p>CLICK ME pays you only for <b>verified</b> rewarded-ad completions. Hold balances in USD and LKR, convert instantly, and withdraw to your bank.</p>
  <div class="row center">
    <?php if (empty($_SESSION['user_id'])): ?><a class="btn" href="register.php">Create free account</a><a class="btn ghost" href="login.php">Login</a>
    <?php else: ?><a class="btn" href="earn.php">Start earning</a><?php endif; ?>
  </div>
</section>
<section class="grid3">
  <div class="card"><h3>Verified rewards</h3><p class="muted">Every reward is confirmed by the ad provider's server-side callback. No fake clicks, no duplicates.</p></div>
  <div class="card"><h3>Two wallets</h3><p class="muted">Separate USD and LKR balances with live conversion at the current exchange rate.</p></div>
  <div class="card"><h3>Bank withdrawals</h3><p class="muted">Request withdrawals from <?= money(setting('min_withdrawal_usd', 200)) ?> and track every status.</p></div>
</section>
<p class="center muted"><?= number_format($users) ?> members joined</p>
<?php require __DIR__ . '/includes/footer.php';
