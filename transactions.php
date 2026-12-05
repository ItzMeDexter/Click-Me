<?php
require_once __DIR__ . '/includes/auth.php';
$u = require_login(); $uid = (int)$u['id'];
$title = 'Transactions';
$cur = in_array($_GET['cur'] ?? '', ['USD', 'LKR'], true) ? $_GET['cur'] : '';
$page = max(1, (int)($_GET['p'] ?? 1)); $per = 25;
$where = 'user_id=?'; $par = [$uid]; if ($cur) { $where .= ' AND currency=?'; $par[] = $cur; }
$total = (int)q("SELECT COUNT(*) c FROM transactions WHERE $where", $par)->fetch()['c'];
$rows = db()->prepare("SELECT * FROM transactions WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$rows->execute($par); $rows = $rows->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<h1>Transactions</h1>
<div class="row"><a class="btn sm <?= $cur ? 'ghost' : '' ?>" href="?">All</a><a class="btn sm <?= $cur === 'USD' ? '' : 'ghost' ?>" href="?cur=USD">USD</a><a class="btn sm <?= $cur === 'LKR' ? '' : 'ghost' ?>" href="?cur=LKR">LKR</a></div>
<div class="card tbl"><table><tr><th>Date</th><th>Type</th><th>Description</th><th>Amount</th><th>Balance after</th></tr>
<?php foreach ($rows as $t): ?><tr><td><?= e($t['created_at']) ?></td><td><?= e(type_label($t['type'])) ?></td><td class="muted"><?= e($t['description']) ?></td><td class="<?= $t['amount'] >= 0 ? 'pos' : 'neg' ?>"><?= ($t['amount'] >= 0 ? '+' : '') . money($t['amount'], $t['currency']) ?></td><td><?= money($t['balance_after'], $t['currency']) ?></td></tr><?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="muted">No transactions.</td></tr>'; ?></table></div>
<div class="row"><?php for ($i = 1; $i <= max(1, ceil($total / $per)); $i++) echo '<a class="btn sm ' . ($i == $page ? '' : 'ghost') . '" href="?p=' . $i . ($cur ? '&cur=' . $cur : '') . '">' . $i . '</a>'; ?></div>
<?php require __DIR__ . '/includes/footer.php';
