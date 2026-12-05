<?php
require_once __DIR__ . '/../includes/auth.php'; $adm = require_admin();
$title = 'Admin dashboard'; $isAdminPage = true;
$s = fn($sql) => q($sql)->fetch();
$users = $s('SELECT COUNT(*) c, SUM(status="suspended") sus, SUM(DATE(created_at)=CURDATE()) today FROM users');
$bal = $s("SELECT COALESCE(SUM(CASE WHEN currency='USD' THEN balance END),0) usd, COALESCE(SUM(CASE WHEN currency='LKR' THEN balance END),0) lkr FROM wallets");
$wd = $s("SELECT SUM(status='pending') p, SUM(status='processing') pr, COALESCE(SUM(CASE WHEN status='completed' THEN usd_value END),0) paid FROM withdrawals");
$ads = $s("SELECT COUNT(*) c, COALESCE(SUM(reward_usd),0) r, SUM(DATE(completed_at)=CURDATE()) t FROM ad_views WHERE status='completed'");
require __DIR__ . '/../includes/header.php';
?>
<h1>Admin dashboard</h1>
<?php if (setting('ad_test_mode') === '1'): ?><div class="alert warn">Ad test mode is ON. Turn it off in Settings before going live.</div><?php endif; ?>
<section class="grid4">
<div class="card stat"><span class="muted">Users</span><b><?= (int)$users['c'] ?></b><small><?= (int)$users['today'] ?> today &middot; <?= (int)$users['sus'] ?> suspended</small></div>
<div class="card stat"><span class="muted">Total USD held</span><b><?= money($bal['usd']) ?></b></div>
<div class="card stat"><span class="muted">Total LKR held</span><b><?= money($bal['lkr'], 'LKR') ?></b></div>
<div class="card stat"><span class="muted">Ads completed</span><b><?= (int)$ads['c'] ?></b><small><?= (int)$ads['t'] ?> today</small></div>
<div class="card stat"><span class="muted">Rewards paid</span><b><?= money($ads['r']) ?></b></div>
<div class="card stat"><span class="muted">Pending withdrawals</span><b><?= (int)$wd['p'] ?></b><small><?= (int)$wd['pr'] ?> processing</small></div>
<div class="card stat"><span class="muted">Withdrawn (completed)</span><b><?= money($wd['paid']) ?></b></div>
<div class="card stat"><span class="muted">Exchange rate</span><b>1 USD = <?= number_format(rate(), 2) ?> LKR</b></div>
</section>
<?php require __DIR__ . '/../includes/footer.php';
