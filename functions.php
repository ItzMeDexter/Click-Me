<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('CLICKME_SID');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    if (isset($_SESSION['last']) && time() - $_SESSION['last'] > 7200) { session_unset(); session_destroy(); session_start(); }
    $_SESSION['last'] = time();
}

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed. Check config/database.php and import database/clickme.sql');
        }
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $url): void { header('Location: ' . $url); exit; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function show_flash(): void {
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) echo '<div class="alert ' . e($t) . '">' . e($m) . '</div>';
    unset($_SESSION['flash']);
}
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$t || !hash_equals($_SESSION['csrf'] ?? '', $t)) { http_response_code(419); exit('Invalid or expired form token. Go back and refresh the page.'); }
}
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }

function setting(string $k, $d = null) {
    static $c = null;
    if ($c === null) { $c = []; foreach (q('SELECT `name`,`value` FROM settings')->fetchAll() as $r) $c[$r['name']] = $r['value']; }
    return $c[$k] ?? $d;
}
function set_setting(string $k, string $v): void { q('INSERT INTO settings(`name`,`value`) VALUES(?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)', [$k, $v]); }
function rate(): float { return max(0.0001, (float)setting('usd_lkr', 300)); }

function money($a, string $cur = 'USD'): string {
    return $cur === 'LKR' ? 'Rs ' . number_format((float)$a, 2) : '$' . number_format((float)$a, 2);
}
function parse_amount($v): ?float {
    $v = trim((string)$v);
    if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $v)) return null;
    $f = (float)$v; return $f > 0 ? $f : null;
}
function wallet_balance(int $uid, string $cur): float {
    $r = q('SELECT balance FROM wallets WHERE user_id=? AND currency=?', [$uid, $cur])->fetch();
    return $r ? (float)$r['balance'] : 0.0;
}
/** Atomically change a wallet balance (server-side) and write a transaction row. $amt may be negative. */
function wallet_move(int $uid, string $cur, float $amt, string $type, string $desc, ?string $ref = null): float {
    $own = !db()->inTransaction();
    if ($own) db()->beginTransaction();
    try {
        $w = q('SELECT id,balance FROM wallets WHERE user_id=? AND currency=? FOR UPDATE', [$uid, $cur])->fetch();
        if (!$w) throw new RuntimeException('Wallet not found');
        $new = round((float)$w['balance'] + $amt, 4);
        if ($new < 0) throw new RuntimeException('Insufficient balance');
        q('UPDATE wallets SET balance=? WHERE id=?', [$new, $w['id']]);
        q('INSERT INTO transactions(user_id,currency,type,amount,balance_after,description,reference) VALUES(?,?,?,?,?,?,?)', [$uid, $cur, $type, $amt, $new, $desc, $ref]);
        if ($own) db()->commit();
        return $new;
    } catch (Throwable $ex) { if ($own && db()->inTransaction()) db()->rollBack(); throw $ex; }
}
function today_earned(int $uid): float {
    return (float)q("SELECT COALESCE(SUM(amount),0) s FROM transactions WHERE user_id=? AND currency='USD' AND type IN('ad_reward','daily_bonus') AND DATE(created_at)=CURDATE()", [$uid])->fetch()['s'];
}
function total_earned(int $uid): float {
    return (float)q("SELECT COALESCE(SUM(amount),0) s FROM transactions WHERE user_id=? AND currency='USD' AND type IN('ad_reward','daily_bonus')", [$uid])->fetch()['s'];
}
function type_label(string $t): string {
    return ['ad_reward' => 'Ad reward', 'daily_bonus' => 'Daily bonus', 'convert_in' => 'Conversion in', 'convert_out' => 'Conversion out',
        'withdrawal' => 'Withdrawal', 'withdrawal_refund' => 'Withdrawal refund', 'admin_adjust' => 'Admin adjustment'][$t] ?? $t;
}
function status_badge(string $s): string { return '<span class="badge b-' . e($s) . '">' . e(ucfirst($s)) . '</span>'; }

/** Complete a verified ad view exactly once and pay the reward. Returns [ok, message]. */
function complete_view(string $token): array {
    db()->beginTransaction();
    try {
        $v = q("SELECT * FROM ad_views WHERE token=? AND status='pending' FOR UPDATE", [$token])->fetch();
        if (!$v) { db()->rollBack(); return [false, 'Invalid, already completed or expired']; }
        if (q('SELECT TIMESTAMPDIFF(MINUTE,?,NOW()) m', [$v['started_at']])->fetch()['m'] > 30) {
            q("UPDATE ad_views SET status='expired' WHERE id=?", [$v['id']]); db()->commit(); return [false, 'Expired'];
        }
        $u = q('SELECT status FROM users WHERE id=?', [$v['user_id']])->fetch();
        if (!$u || $u['status'] !== 'active') { db()->rollBack(); return [false, 'Account not active']; }
        $t = q('SELECT daily_limit FROM tasks WHERE id=?', [$v['task_id']])->fetch();
        $n = q("SELECT COUNT(*) c FROM ad_views WHERE user_id=? AND task_id=? AND status='completed' AND DATE(completed_at)=CURDATE()", [$v['user_id'], $v['task_id']])->fetch()['c'];
        $all = q("SELECT COUNT(*) c FROM ad_views WHERE user_id=? AND status='completed' AND DATE(completed_at)=CURDATE()", [$v['user_id']])->fetch()['c'];
        if (($t && $n >= $t['daily_limit']) || $all >= (int)setting('max_daily_ads', 20)) {
            q("UPDATE ad_views SET status='rejected' WHERE id=?", [$v['id']]); db()->commit(); return [false, 'Daily limit reached'];
        }
        q("UPDATE ad_views SET status='completed', completed_at=NOW() WHERE id=?", [$v['id']]);
        wallet_move((int)$v['user_id'], 'USD', (float)$v['reward_usd'], 'ad_reward', 'Rewarded ad completed', 'view:' . $v['id']);
        db()->commit();
        return [true, 'Reward credited'];
    } catch (Throwable $ex) { if (db()->inTransaction()) db()->rollBack(); return [false, 'Error']; }
}
