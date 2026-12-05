<?php
require_once __DIR__ . '/../includes/auth.php'; $adm = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $id = (int)($_POST['id'] ?? 0); $a = $_POST['action'] ?? '';
    if ($a === 'status') { q('UPDATE users SET status=? WHERE id=?', [($_POST['to'] ?? '') === 'suspended' ? 'suspended' : 'active', $id]); flash('User updated.'); }
    if ($a === 'adjust') {
        $cur = $_POST['currency'] ?? ''; $amt = parse_amount($_POST['amount'] ?? ''); $sign = ($_POST['sign'] ?? '+') === '-' ? -1 : 1; $why = trim($_POST['reason'] ?? '');
        if (in_array($cur, ['USD', 'LKR'], true) && $amt && $why !== '') {
            try { wallet_move($id, $cur, $sign * $amt, 'admin_adjust', 'Admin: ' . substr($why, 0, 200)); flash('Balance adjusted.'); } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
        } else flash('Provide currency, valid amount and reason.', 'err');
    }
    if ($a === 'resetpw') {
        $pw = (string)($_POST['password'] ?? '');
        if (strlen($pw) >= 8) { q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]); flash('Password reset.'); } else flash('Password too short.', 'err');
    }
    redirect('users.php' . (!empty($_POST['q']) ? '?q=' . urlencode($_POST['q']) : ''));
}
$title = 'Users'; $isAdminPage = true;
$sq = trim($_GET['q'] ?? '');
$rows = q("SELECT u.*, (SELECT balance FROM wallets WHERE user_id=u.id AND currency='USD') usd, (SELECT balance FROM wallets WHERE user_id=u.id AND currency='LKR') lkr,
 (SELECT COUNT(*) FROM ad_views WHERE user_id=u.id AND status='completed') ads FROM users u WHERE u.username LIKE ? OR u.email LIKE ? ORDER BY u.id DESC LIMIT 200", ["%$sq%", "%$sq%"])->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Users</h1>
<form class="row"><input name="q" placeholder="Search username or email" value="<?= e($sq) ?>"><button class="btn sm">Search</button></form>
<div class="card tbl"><table><tr><th>ID</th><th>User</th><th>USD</th><th>LKR</th><th>Ads</th><th>Status</th><th>Actions</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= (int)$r['id'] ?></td><td><b><?= e($r['username']) ?></b><br><span class="muted small"><?= e($r['email']) ?></span></td>
<td><?= money($r['usd']) ?></td><td><?= money($r['lkr'], 'LKR') ?></td><td><?= (int)$r['ads'] ?></td><td><?= status_badge($r['status']) ?></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="q" value="<?= e($sq) ?>">
<input type="hidden" name="to" value="<?= $r['status'] === 'active' ? 'suspended' : 'active' ?>"><button class="btn sm <?= $r['status'] === 'active' ? 'danger' : '' ?>"><?= $r['status'] === 'active' ? 'Suspend' : 'Activate' ?></button></form>
<details><summary>More</summary>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="adjust"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<select name="sign"><option>+</option><option>-</option></select><select name="currency"><option>USD</option><option>LKR</option></select><input name="amount" size="6" placeholder="amt" required><input name="reason" placeholder="reason" required><button class="btn sm">Adjust</button></form>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="resetpw"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input name="password" placeholder="new password" minlength="8" required><button class="btn sm ghost">Reset password</button></form></details></td></tr>
<?php endforeach; ?></table></div>
<?php require __DIR__ . '/../includes/footer.php';
