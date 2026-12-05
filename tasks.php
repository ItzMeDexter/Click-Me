<?php
require_once __DIR__ . '/../includes/auth.php'; $adm = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'reward_add' || $a === 'reward_edit') {
        $name = substr(trim($_POST['name'] ?? ''), 0, 80); $amt = $_POST['amount_usd'] ?? '';
        if ($name === '' || !preg_match('/^\d{1,4}(\.\d{1,4})?$/', $amt) || (float)$amt <= 0) flash('Invalid reward.', 'err');
        elseif ($a === 'reward_add') { q('INSERT INTO rewards(name,amount_usd) VALUES(?,?)', [$name, $amt]); flash('Reward added.'); }
        else { q('UPDATE rewards SET name=?, amount_usd=?, active=? WHERE id=?', [$name, $amt, isset($_POST['active']) ? 1 : 0, $id]); flash('Reward updated (new views use the new amount).'); }
    }
    if ($a === 'task_add' || $a === 'task_edit') {
        $v = [substr(trim($_POST['title'] ?? ''), 0, 120), substr(trim($_POST['description'] ?? ''), 0, 255), (int)($_POST['ad_id'] ?? 0), (int)($_POST['reward_id'] ?? 0), max(1, min(100, (int)($_POST['daily_limit'] ?? 1)))];
        if ($v[0] === '' || !q('SELECT 1 FROM advertisements WHERE id=?', [$v[2]])->fetch() || !q('SELECT 1 FROM rewards WHERE id=?', [$v[3]])->fetch()) flash('Invalid task.', 'err');
        elseif ($a === 'task_add') { q('INSERT INTO tasks(title,description,ad_id,reward_id,daily_limit) VALUES(?,?,?,?,?)', $v); flash('Task added.'); }
        else { q('UPDATE tasks SET title=?,description=?,ad_id=?,reward_id=?,daily_limit=?,active=? WHERE id=?', array_merge($v, [isset($_POST['active']) ? 1 : 0, $id])); flash('Task updated.'); }
    }
    if ($a === 'task_delete') { q('DELETE FROM tasks WHERE id=?', [$id]); flash('Task deleted.'); }
    redirect('tasks.php');
}
$title = 'Tasks & rewards'; $isAdminPage = true;
$rewards = q('SELECT * FROM rewards ORDER BY amount_usd')->fetchAll(); $ads = q('SELECT id,title FROM advertisements ORDER BY title')->fetchAll();
$tasks = q('SELECT * FROM tasks ORDER BY id DESC')->fetchAll();
require __DIR__ . '/../includes/header.php';
function task_form(array $t, array $ads, array $rewards): void { ?>
<label>Title<input name="title" required value="<?= e($t['title'] ?? '') ?>"></label>
<label>Description<input name="description" value="<?= e($t['description'] ?? '') ?>"></label>
<label>Advertisement<select name="ad_id"><?php foreach ($ads as $a) echo '<option value="' . $a['id'] . '"' . (($t['ad_id'] ?? 0) == $a['id'] ? ' selected' : '') . '>' . e($a['title']) . '</option>'; ?></select></label>
<label>Reward<select name="reward_id"><?php foreach ($rewards as $r) echo '<option value="' . $r['id'] . '"' . (($t['reward_id'] ?? 0) == $r['id'] ? ' selected' : '') . '>' . e($r['name']) . ' — $' . e($r['amount_usd']) . '</option>'; ?></select></label>
<label>Daily limit per user<input type="number" name="daily_limit" min="1" max="100" value="<?= e($t['daily_limit'] ?? 1) ?>"></label>
<?php } ?>
<h1>Reward amounts</h1>
<div class="card">
<?php foreach ($rewards as $r): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="reward_edit"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<input name="name" value="<?= e($r['name']) ?>"> $<input name="amount_usd" size="8" value="<?= e(rtrim(rtrim($r['amount_usd'], '0'), '.')) ?>"><label class="chk"><input type="checkbox" name="active" <?= $r['active'] ? 'checked' : '' ?>> Active</label><button class="btn sm">Save</button></form><?php endforeach; ?>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="reward_add"><input name="name" placeholder="New reward name" required> $<input name="amount_usd" size="8" placeholder="0.18" required><button class="btn sm ghost">Add reward</button></form></div>
<h1>Tasks</h1>
<details class="card"><summary><b>Add task</b></summary><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="task_add"><?php task_form([], $ads, $rewards); ?><button class="btn">Add task</button></form></details>
<?php foreach ($tasks as $t): ?><details class="card"><summary><b><?= e($t['title']) ?></b> <?= $t['active'] ? status_badge('active') : status_badge('paused') ?></summary>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="task_edit"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><?php task_form($t, $ads, $rewards); ?>
<label class="chk"><input type="checkbox" name="active" <?= $t['active'] ? 'checked' : '' ?>> Active</label><button class="btn">Save</button></form>
<form method="post" onsubmit="return confirm('Delete task?')"><?= csrf_field() ?><input type="hidden" name="action" value="task_delete"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn danger sm">Delete</button></form></details><?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php';
