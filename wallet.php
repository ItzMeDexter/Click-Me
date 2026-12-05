<?php
require_once __DIR__ . '/includes/auth.php';
$u = require_login(); $uid = (int)$u['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $from = $_POST['from'] ?? ''; $amt = parse_amount($_POST['amount'] ?? '');
    if (!in_array($from, ['USD', 'LKR'], true) || !$amt) { flash('Enter a valid amount.', 'err'); redirect('wallet.php'); }
    $to = $from === 'USD' ? 'LKR' : 'USD';
    $got = $from === 'USD' ? $amt * rate() : $amt / rate();
    $got = round($got * (1 - (float)setting('conversion_fee_percent', 0) / 100), 2);
    if ($got <= 0) { flash('Amount too small.', 'err'); redirect('wallet.php'); }
    try {
        db()->beginTransaction();
        wallet_move($uid, $from, -$amt, 'convert_out', "Converted to $to @ " . rate());
        wallet_move($uid, $to, $got, 'convert_in', "Converted from $from @ " . rate());
        db()->commit();
        flash('Converted ' . money($amt, $from) . ' to ' . money($got, $to) . '.');
    } catch (Throwable $ex) { if (db()->inTransaction()) db()->rollBack(); flash($ex->getMessage(), 'err'); }
    redirect('wallet.php');
}
$title = 'Wallet';
$tx = q('SELECT * FROM transactions WHERE user_id=? ORDER BY id DESC LIMIT 10', [$uid])->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<h1>Wallet</h1>
<section class="grid2">
  <div class="card stat"><span class="muted">USD wallet</span><b><?= money(wallet_balance($uid, 'USD')) ?></b></div>
  <div class="card stat"><span class="muted">LKR wallet</span><b><?= money(wallet_balance($uid, 'LKR'), 'LKR') ?></b></div>
</section>
<section class="card"><h3>Convert currency</h3>
<p class="muted">Rate: 1 USD = <?= number_format(rate(), 2) ?> LKR<?= (float)setting('conversion_fee_percent', 0) > 0 ? ' (fee ' . e(setting('conversion_fee_percent')) . '%)' : '' ?></p>
<form method="post" class="inline" id="convForm" data-rate="<?= e(rate()) ?>" data-fee="<?= e(setting('conversion_fee_percent', 0)) ?>"><?= csrf_field() ?>
<label>From<select name="from" id="convFrom"><option>USD</option><option>LKR</option></select></label>
<label>Amount<input name="amount" id="convAmt" required inputmode="decimal"></label>
<label>You receive<input id="convOut" readonly placeholder="0.00"></label>
<button class="btn">Convert</button></form></section>
<section class="card"><h3>Recent activity</h3><div class="tbl"><table><tr><th>Date</th><th>Type</th><th>Amount</th><th>Balance</th></tr>
<?php foreach ($tx as $t): ?><tr><td><?= e(date('M d, H:i', strtotime($t['created_at']))) ?></td><td><?= e(type_label($t['type'])) ?></td><td class="<?= $t['amount'] >= 0 ? 'pos' : 'neg' ?>"><?= ($t['amount'] >= 0 ? '+' : '') . money($t['amount'], $t['currency']) ?></td><td><?= money($t['balance_after'], $t['currency']) ?></td></tr><?php endforeach; if (!$tx) echo '<tr><td colspan="4" class="muted">No activity.</td></tr>'; ?></table></div></section>
<?php require __DIR__ . '/includes/footer.php';
