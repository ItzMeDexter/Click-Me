<?php
require_once __DIR__ . '/../includes/auth.php'; $adm = require_admin();
$flow = ['pending' => ['processing', 'approved', 'rejected', 'completed'], 'processing' => ['approved', 'rejected', 'completed'], 'approved' => ['completed', 'rejected'], 'rejected' => [], 'completed' => []];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $id = (int)($_POST['id'] ?? 0); $to = $_POST['status'] ?? ''; $note = substr(trim($_POST['note'] ?? ''), 0, 255);
    try {
        db()->beginTransaction();
        $w = q('SELECT * FROM withdrawals WHERE id=? FOR UPDATE', [$id])->fetch();
        if (!$w || !in_array($to, $flow[$w['status']] ?? [], true)) throw new RuntimeException('Invalid status change.');
        q('UPDATE withdrawals SET status=?, admin_note=?, updated_at=NOW() WHERE id=?', [$to, $note, $id]);
        if ($to === 'rejected') wallet_move((int)$w['user_id'], $w['currency'], (float)$w['amount'], 'withdrawal_refund', 'Refund for withdrawal #' . $id, 'wdr:' . $id);
        db()->commit(); flash("Withdrawal #$id set to $to.");
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); flash($e->getMessage(), 'err'); }
    redirect('withdrawals.php' . (!empty($_GET['s']) ? '?s=' . urlencode($_GET['s']) : ''));
}
$title = 'Withdrawals'; $isAdminPage = true;
$s = $_GET['s'] ?? '';
$rows = ($s && isset($flow[$s]))
    ? q('SELECT w.*, u.username FROM withdrawals w JOIN users u ON u.id=w.user_id WHERE w.status=? ORDER BY w.id DESC LIMIT 200', [$s])->fetchAll()
    : q('SELECT w.*, u.username FROM withdrawals w JOIN users u ON u.id=w.user_id ORDER BY FIELD(w.status,"pending","processing","approved","completed","rejected"), w.id DESC LIMIT 200')->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Withdrawals</h1>
<div class="row"><a class="btn sm ghost" href="?">All</a><?php foreach (array_keys($flow) as $k) echo '<a class="btn sm ghost" href="?s=' . $k . '">' . ucfirst($k) . '</a>'; ?></div>
<p class="muted">Payments are sent manually from your bank, then mark the request Completed. Rejecting refunds the user's wallet automatically.</p>
<?php foreach ($rows as $w): ?>
<div class="card"><div class="row between"><b>#<?= (int)$w['id'] ?> &middot; <?= e($w['username']) ?></b><?= status_badge($w['status']) ?></div>
<p><b><?= money($w['amount'], $w['currency']) ?></b> <span class="muted">(≈ <?= money($w['usd_value']) ?>) &middot; <?= e($w['method']) ?> &middot; <?= e($w['created_at']) ?></span></p>
<p class="muted">Holder: <?= e($w['account_holder']) ?> &middot; Bank: <?= e($w['bank_name']) ?> &middot; Branch: <?= e($w['branch']) ?> &middot; Account: <b><?= e($w['account_number']) ?></b></p>
<?php if ($flow[$w['status']]): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
<select name="status"><?php foreach ($flow[$w['status']] as $o) echo '<option value="' . $o . '">' . ucfirst($o) . '</option>'; ?></select><input name="note" placeholder="Note to user (optional)" value="<?= e($w['admin_note']) ?>"><button class="btn sm">Update</button></form>
<?php elseif ($w['admin_note']) echo '<p class="muted">Note: ' . e($w['admin_note']) . '</p>'; ?></div>
<?php endforeach; if (!$rows) echo '<p class="muted">No withdrawals.</p>'; ?>
<?php require __DIR__ . '/../includes/footer.php';
