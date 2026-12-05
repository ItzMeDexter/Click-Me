<?php
require_once __DIR__ . '/../includes/auth.php'; $adm = require_admin();
$title = 'All transactions'; $isAdminPage = true;
$sq = trim($_GET['u'] ?? ''); $type = $_GET['type'] ?? '';
$page = max(1, (int)($_GET['p'] ?? 1)); $per = 50;
$where = 'u.username LIKE ?'; $par = ["%$sq%"]; if ($type !== '') { $where .= ' AND t.type=?'; $par[] = $type; }
$total = (int)q("SELECT COUNT(*) c FROM transactions t JOIN users u ON u.id=t.user_id WHERE $where", $par)->fetch()['c'];
$st = db()->prepare("SELECT t.*, u.username FROM transactions t JOIN users u ON u.id=t.user_id WHERE $where ORDER BY t.id DESC LIMIT $per OFFSET " . (($page - 1) * $per)); $st->execute($par); $rows = $st->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Transactions</h1>
<form class="row"><input name="u" placeholder="Username" value="<?= e($sq) ?>"><select name="type"><option value="">All types</option><?php foreach (['ad_reward', 'daily_bonus', 'convert_in', 'convert_out', 'withdrawal', 'withdrawal_refund', 'admin_adjust'] as $t) echo '<option value="' . $t . '"' . ($type === $t ? ' selected' : '') . '>' . type_label($t) . '</option>'; ?></select><button class="btn sm">Filter</button></form>
<div class="card tbl"><table><tr><th>ID</th><th>Date</th><th>User</th><th>Type</th><th>Description</th><th>Amount</th><th>Balance after</th></tr>
<?php foreach ($rows as $t): ?><tr><td><?= (int)$t['id'] ?></td><td><?= e($t['created_at']) ?></td><td><?= e($t['username']) ?></td><td><?= e(type_label($t['type'])) ?></td><td class="muted"><?= e($t['description']) ?></td><td class="<?= $t['amount'] >= 0 ? 'pos' : 'neg' ?>"><?= ($t['amount'] >= 0 ? '+' : '') . money($t['amount'], $t['currency']) ?></td><td><?= money($t['balance_after'], $t['currency']) ?></td></tr><?php endforeach; ?></table></div>
<div class="row"><?php for ($i = 1; $i <= max(1, min(40, ceil($total / $per))); $i++) echo '<a class="btn sm ' . ($i == $page ? '' : 'ghost') . '" href="?p=' . $i . '&u=' . urlencode($sq) . '&type=' . urlencode($type) . '">' . $i . '</a>'; ?></div>
<?php require __DIR__ . '/../includes/footer.php';
