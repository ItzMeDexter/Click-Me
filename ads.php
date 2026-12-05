<?php
require_once __DIR__ . '/../includes/auth.php'; $adm = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $vals = fn() => [substr(trim($_POST['title'] ?? ''), 0, 120), substr(trim($_POST['provider'] ?? 'custom'), 0, 60), (string)($_POST['ad_code'] ?? ''), substr(trim($_POST['video_url'] ?? ''), 0, 500), max(5, min(600, (int)($_POST['duration'] ?? 30))), ($_POST['status'] ?? '') === 'paused' ? 'paused' : 'active'];
    $video = trim($_POST['video_url'] ?? '');
    if ($video !== '' && !preg_match('#^https://#i', $video)) { flash('Video URL must start with https://', 'err'); redirect('ads.php'); }
    if ($a === 'add' && trim($_POST['title'] ?? '') !== '') { q('INSERT INTO advertisements(title,provider,ad_code,video_url,duration,status) VALUES(?,?,?,?,?,?)', $vals()); flash('Ad added.'); }
    if ($a === 'edit') { q('UPDATE advertisements SET title=?,provider=?,ad_code=?,video_url=?,duration=?,status=? WHERE id=?', array_merge($vals(), [$id])); flash('Ad updated.'); }
    if ($a === 'delete') { try { q('DELETE FROM advertisements WHERE id=?', [$id]); flash('Ad deleted (and its tasks).'); } catch (Throwable $e) { flash('Cannot delete.', 'err'); } }
    redirect('ads.php');
}
$title = 'Advertisements'; $isAdminPage = true;
$rows = q('SELECT * FROM advertisements ORDER BY id DESC')->fetchAll();
require __DIR__ . '/../includes/header.php';
function ad_form(array $r = []): void { ?>
<label>Title<input name="title" required value="<?= e($r['title'] ?? '') ?>"></label>
<label>Provider name<input name="provider" value="<?= e($r['provider'] ?? 'custom') ?>"></label>
<label>Duration (seconds)<input type="number" name="duration" min="5" max="600" value="<?= e($r['duration'] ?? 30) ?>"></label>
<label>Video URL (https, optional)<input name="video_url" value="<?= e($r['video_url'] ?? '') ?>"></label>
<label>Provider ad embed code (HTML/JS; use <code>{{TOKEN}}</code> where the provider needs the custom/user id)<textarea name="ad_code" rows="4"><?= e($r['ad_code'] ?? '') ?></textarea></label>
<label>Status<select name="status"><option value="active" <?= ($r['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option><option value="paused" <?= ($r['status'] ?? '') === 'paused' ? 'selected' : '' ?>>Paused</option></select></label>
<?php } ?>
<h1>Advertisements</h1>
<p class="muted">Ads render in a sandboxed frame. Real rewards are issued only when your provider calls <code>ad_callback.php</code> with a valid signature (see README).</p>
<details class="card" open><summary><b>Add advertisement</b></summary><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add"><?php ad_form(); ?><button class="btn">Add</button></form></details>
<?php foreach ($rows as $r): ?>
<details class="card"><summary><b><?= e($r['title']) ?></b> &middot; <?= (int)$r['duration'] ?>s &middot; <?= status_badge($r['status']) ?></summary>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><?php ad_form($r); ?><button class="btn">Save</button></form>
<form method="post" onsubmit="return confirm('Delete this ad and its tasks?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn danger sm">Delete</button></form></details>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php';
