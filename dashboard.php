<?php
require_once __DIR__ . '/includes/auth.php';
$u = require_login(); $uid = (int)$u['id'];
$title = 'Dashboard';
$usd = wallet_balance($uid, 'USD'); $lkr = wallet_balance($uid, 'LKR');
$done = q("SELECT COUNT(*) c FROM ad_views WHERE user_id=? AND status='completed'", [$uid])->fetch()['c'];
$tx = q('SELECT * FROM transactions WHERE user_id=? ORDER BY id DESC LIMIT 8', [$uid])->fetchAll();
$wd = q('SELECT * FROM withdrawals WHERE user_id=? ORDER BY id DESC LIMIT 5', [$uid])->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<h1>Hello, <span class="glow"><?= e($u['username']) ?></span></h1>
<section class="grid4">
  <div class="card stat"><span class="muted">USD balance</span><b><?= money($usd) ?></b></div>
  <div class="card stat"><span class="muted">LKR balance</span><b><?= money($lkr, 'LKR') ?></b></div>
  <div class="card stat"><span class="muted">Today's earnings</span><b><?= money(today_earned($uid)) ?></b></div>
  <div class="card stat"><span class="muted">Total earnings</span><b><?= money(total_earned($uid)) ?></b></div>
  <div class="card stat"><span class="muted">Completed ads</span><b><?= (int)$done ?></b></div>
</section>
<div class="row"><a class="btn" href="earn.php">Earn now</a><a class="btn ghost" href="wallet.php">Wallet</a><a class="btn ghost" href="withdraw.php">Withdraw</a></div>
<div class="grid2">
<section class="card"><h3>Recent transactions</h3>
<?php if (!$tx) echo '<p class="muted">No transactions yet.</p>'; else { ?>
<div class="tbl"><table><tr><th>Date</th><th>Type</th><th>Amount</th></tr>
<?php foreach ($tx as $t): ?><tr><td><?= e(date('M d, H:i', strtotime($t['created_at']))) ?></td><td><?= e(type_label($t['type'])) ?></td><td class="<?= $t['amount'] >= 0 ? 'pos' : 'neg' ?>"><?= ($t['amount'] >= 0 ? '+' : '') . money($t['amount'], $t['currency']) ?></td></tr><?php endforeach; ?></table></div><?php } ?>
<a href="transactions.php">View all &rarr;</a></section>
<section class="card"><h3>Withdrawal history</h3>
<?php if (!$wd) echo '<p class="muted">No withdrawals yet.</p>'; else { ?>
<div class="tbl"><table><tr><th>Date</th><th>Amount</th><th>Status</th></tr>
<?php foreach ($wd as $w): ?><tr><td><?= e(date('M d', strtotime($w['created_at']))) ?></td><td><?= money($w['amount'], $w['currency']) ?></td><td><?= status_badge($w['status']) ?></td></tr><?php endforeach; ?></table></div><?php } ?>
<a href="withdraw.php">View all &rarr;</a></section>
</div>
<?php require __DIR__ . '/includes/footer.php';
