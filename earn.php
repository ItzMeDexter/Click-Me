<?php
require_once __DIR__ . '/includes/auth.php';
$u = require_login(); $uid = (int)$u['id'];

function jout(array $d, int $code = 200): void { http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    if ($act === 'daily') {
        try {
            $amt = (float)setting('daily_bonus_usd', 0);
            if ($amt <= 0) throw new RuntimeException('Daily bonus is disabled.');
            db()->beginTransaction();
            $r = q('SELECT last_bonus_date FROM users WHERE id=? FOR UPDATE', [$uid])->fetch();
            if ($r['last_bonus_date'] === date('Y-m-d')) throw new RuntimeException('You already claimed today\'s bonus.');
            q('UPDATE users SET last_bonus_date=CURDATE() WHERE id=?', [$uid]);
            wallet_move($uid, 'USD', $amt, 'daily_bonus', 'Daily bonus', 'bonus:' . $uid . ':' . date('Ymd'));
            db()->commit();
            flash('Daily bonus of ' . money($amt) . ' added!');
        } catch (Throwable $ex) { if (db()->inTransaction()) db()->rollBack(); flash($ex->getMessage(), 'err'); }
        redirect('earn.php');
    }
    if ($act === 'start') {
        $tid = (int)($_POST['task_id'] ?? 0);
        $t = q('SELECT t.*, a.ad_code, a.video_url, a.duration, a.status ast, r.amount_usd, r.active ract FROM tasks t JOIN advertisements a ON a.id=t.ad_id JOIN rewards r ON r.id=t.reward_id WHERE t.id=? AND t.active=1', [$tid])->fetch();
        if (!$t || $t['ast'] !== 'active' || !$t['ract']) jout(['ok' => false, 'msg' => 'Task unavailable'], 404);
        q("UPDATE ad_views SET status='expired' WHERE user_id=? AND status='pending' AND started_at < (NOW() - INTERVAL 30 MINUTE)", [$uid]);
        if (q("SELECT 1 FROM ad_views WHERE user_id=? AND status='pending'", [$uid])->fetch()) {
            q("UPDATE ad_views SET status='expired' WHERE user_id=? AND status='pending'", [$uid]); // only one live view at a time
        }
        $n = q("SELECT COUNT(*) c FROM ad_views WHERE user_id=? AND task_id=? AND status='completed' AND DATE(completed_at)=CURDATE()", [$uid, $tid])->fetch()['c'];
        $all = q("SELECT COUNT(*) c FROM ad_views WHERE user_id=? AND status='completed' AND DATE(completed_at)=CURDATE()", [$uid])->fetch()['c'];
        if ($n >= $t['daily_limit']) jout(['ok' => false, 'msg' => 'Daily limit for this task reached'], 429);
        if ($all >= (int)setting('max_daily_ads', 20)) jout(['ok' => false, 'msg' => 'Daily ad limit reached'], 429);
        $tok = bin2hex(random_bytes(32));
        q('INSERT INTO ad_views(user_id,task_id,token,reward_usd,ip,started_at) VALUES(?,?,?,?,?,NOW())', [$uid, $tid, $tok, $t['amount_usd'], client_ip()]);
        $code = str_replace('{{TOKEN}}', $tok, (string)$t['ad_code']);
        jout(['ok' => true, 'token' => $tok, 'duration' => (int)$t['duration'], 'ad_code' => $code, 'video' => $t['video_url'], 'test' => setting('ad_test_mode') === '1']);
    }
    if ($act === 'complete_test') {
        if (setting('ad_test_mode') !== '1') jout(['ok' => false, 'msg' => 'Test mode is off. Rewards require provider verification.'], 403);
        $tok = (string)($_POST['token'] ?? '');
        $v = q("SELECT v.id, TIMESTAMPDIFF(SECOND, v.started_at, NOW()) el, a.duration FROM ad_views v JOIN tasks t ON t.id=v.task_id JOIN advertisements a ON a.id=t.ad_id WHERE v.token=? AND v.user_id=? AND v.status='pending'", [$tok, $uid])->fetch();
        if (!$v) jout(['ok' => false, 'msg' => 'Invalid session'], 400);
        if ($v['el'] < $v['duration']) jout(['ok' => false, 'msg' => 'Ad not finished yet'], 400);
        [$ok, $m] = complete_view($tok); jout(['ok' => $ok, 'msg' => $m]);
    }
    jout(['ok' => false, 'msg' => 'Bad request'], 400);
}
if (isset($_GET['status'])) {
    $v = q('SELECT status FROM ad_views WHERE token=? AND user_id=?', [(string)$_GET['status'], $uid])->fetch();
    jout(['status' => $v['status'] ?? 'none']);
}

$title = 'Earn';
$tasks = q("SELECT t.*, a.title ad_title, a.duration, r.amount_usd,
  (SELECT COUNT(*) FROM ad_views v WHERE v.task_id=t.id AND v.user_id=? AND v.status='completed' AND DATE(v.completed_at)=CURDATE()) done
  FROM tasks t JOIN advertisements a ON a.id=t.ad_id JOIN rewards r ON r.id=t.reward_id
  WHERE t.active=1 AND a.status='active' AND r.active=1 ORDER BY r.amount_usd DESC", [$uid])->fetchAll();
$hist = q("SELECT v.completed_at, v.reward_usd, t.title FROM ad_views v JOIN tasks t ON t.id=v.task_id WHERE v.user_id=? AND v.status='completed' ORDER BY v.id DESC LIMIT 15", [$uid])->fetchAll();
$claimed = $u['last_bonus_date'] === date('Y-m-d');
require __DIR__ . '/includes/header.php';
?>
<h1>Earn rewards</h1>
<p class="muted">Rewards are credited automatically after the ad provider confirms you watched the full ad.</p>
<?php if (setting('ad_test_mode') === '1'): ?><div class="alert warn">Test mode is ON (admin setting). Rewards are timer-based. Turn it off for production.</div><?php endif; ?>
<section class="card row between"><div><h3>Daily bonus</h3><p class="muted">Claim <?= money(setting('daily_bonus_usd', 0)) ?> once every day.</p></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="daily"><button class="btn" <?= $claimed ? 'disabled' : '' ?>><?= $claimed ? 'Claimed today' : 'Claim bonus' ?></button></form></section>
<h2>Available tasks</h2>
<div class="grid3">
<?php foreach ($tasks as $t): $left = $t['daily_limit'] - $t['done']; ?>
<div class="card task"><span class="reward"><?= money($t['amount_usd']) ?></span><h3><?= e($t['title']) ?></h3><p class="muted"><?= e($t['description']) ?></p>
<p class="muted small"><?= (int)$t['duration'] ?>s &middot; <?= max(0, $left) ?> left today</p>
<button class="btn full watch" data-task="<?= (int)$t['id'] ?>" <?= $left <= 0 ? 'disabled' : '' ?>><?= $left <= 0 ? 'Completed for today' : 'Watch ad' ?></button></div>
<?php endforeach; if (!$tasks) echo '<p class="muted">No tasks available right now.</p>'; ?>
</div>
<h2>Completed tasks</h2>
<div class="card tbl"><table><tr><th>Date</th><th>Task</th><th>Reward</th></tr>
<?php foreach ($hist as $h): ?><tr><td><?= e(date('M d, H:i', strtotime($h['completed_at']))) ?></td><td><?= e($h['title']) ?></td><td class="pos">+<?= money($h['reward_usd']) ?></td></tr><?php endforeach; if (!$hist) echo '<tr><td colspan="3" class="muted">Nothing completed yet.</td></tr>'; ?></table></div>

<div class="modal" id="adModal" hidden><div class="modal-box">
  <div class="row between"><b id="adStatus">Loading ad…</b><span class="timer" id="adTimer"></span></div>
  <div id="adStage" class="ad-stage"></div>
  <div class="bar"><i id="adBar"></i></div>
  <button class="btn ghost full" id="adClose">Close</button>
</div></div>
<?php require __DIR__ . '/includes/footer.php';
