<?php
require_once __DIR__ . '/includes/auth.php';
$u = require_login(); $uid = (int)$u['id'];
$methods = ['Bank Transfer', 'Online Bank Transfer'];
$min = (float)setting('min_withdrawal_usd', 200);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $cur = $_POST['currency'] ?? ''; $amt = parse_amount($_POST['amount'] ?? ''); $m = $_POST['method'] ?? '';
    $f = []; foreach (['account_holder', 'bank_name', 'account_number', 'branch'] as $k) $f[$k] = trim(preg_replace('/\s+/', ' ', (string)($_POST[$k] ?? '')));
    $err = null;
    if (!in_array($cur, ['USD', 'LKR'], true)) $err = 'Select a currency.';
    elseif (!$amt) $err = 'Enter a valid amount.';
    elseif (!in_array($m, $methods, true)) $err = 'Select a payment method.';
    elseif (in_array('', $f, true) || strlen($f['account_holder']) > 120 || strlen($f['bank_name']) > 120 || strlen($f['branch']) > 120) $err = 'Fill in all bank details.';
    elseif (!preg_match('/^[0-9A-Za-z\-]{5,34}$/', $f['account_number'])) $err = 'Enter a valid account number.';
    else {
        $usdv = $cur === 'USD' ? $amt : $amt / rate();
        if ($usdv + 0.0001 < $min) $err = 'Minimum withdrawal is ' . money($min) . ' (or the LKR equivalent: ' . money($min * rate(), 'LKR') . ').';
    }
    if (!$err && q("SELECT COUNT(*) c FROM withdrawals WHERE user_id=? AND status IN('pending','processing')", [$uid])->fetch()['c'] >= 3) $err = 'You already have 3 open withdrawal requests.';
    if (!$err) {
        try {
            db()->beginTransaction();
            q('INSERT INTO withdrawals(user_id,currency,amount,usd_value,method,account_holder,bank_name,account_number,branch) VALUES(?,?,?,?,?,?,?,?,?)', [$uid, $cur, $amt, round($usdv, 4), $m, $f['account_holder'], $f['bank_name'], $f['account_number'], $f['branch']]);
            $wid = db()->lastInsertId();
            wallet_move($uid, $cur, -$amt, 'withdrawal', 'Withdrawal request #' . $wid, 'wd:' . $wid);
            db()->commit();
            flash('Withdrawal request submitted. Status: Pending.'); redirect('withdraw.php');
        } catch (Throwable $ex) { if (db()->inTransaction()) db()->rollBack(); $err = $ex->getMessage(); }
    }
    flash($err, 'err'); redirect('withdraw.php');
}
$title = 'Withdraw';
$hist = q('SELECT * FROM withdrawals WHERE user_id=? ORDER BY id DESC LIMIT 50', [$uid])->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<h1>Withdraw</h1>
<p class="muted">Minimum <?= money($min) ?> (LKR equivalent accepted). Balances: <?= money(wallet_balance($uid, 'USD')) ?> / <?= money(wallet_balance($uid, 'LKR'), 'LKR') ?>. The amount is held when you submit and returned if rejected.</p>
<form method="post" class="card grid2"><?= csrf_field() ?>
<label>Currency<select name="currency"><option>USD</option><option>LKR</option></select></label>
<label>Amount<input name="amount" required inputmode="decimal"></label>
<label>Payment method<select name="method"><?php foreach ($methods as $m) echo '<option>' . e($m) . '</option>'; ?></select></label>
<label>Account holder name<input name="account_holder" required maxlength="120"></label>
<label>Bank name<input name="bank_name" required maxlength="120"></label>
<label>Account number<input name="account_number" required maxlength="34"></label>
<label>Branch<input name="branch" required maxlength="120"></label>
<div class="end"><button class="btn full">Request withdrawal</button></div>
</form>
<h2>Withdrawal history</h2>
<div class="card tbl"><table><tr><th>#</th><th>Date</th><th>Amount</th><th>Bank</th><th>Status</th><th>Note</th></tr>
<?php foreach ($hist as $w): ?><tr><td><?= (int)$w['id'] ?></td><td><?= e(date('M d, Y', strtotime($w['created_at']))) ?></td><td><?= money($w['amount'], $w['currency']) ?></td><td><?= e($w['bank_name']) ?> &middot; ****<?= e(substr($w['account_number'], -4)) ?></td><td><?= status_badge($w['status']) ?></td><td class="muted"><?= e($w['admin_note']) ?></td></tr><?php endforeach; if (!$hist) echo '<tr><td colspan="6" class="muted">No withdrawals yet.</td></tr>'; ?></table></div>
<?php require __DIR__ . '/includes/footer.php';
