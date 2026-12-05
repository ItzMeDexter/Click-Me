<?php
require_once __DIR__ . '/functions.php';

function current_user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = !empty($_SESSION['user_id']) ? (q('SELECT * FROM users WHERE id=?', [$_SESSION['user_id']])->fetch() ?: null) : null;
    }
    return $u;
}
function require_login(): array {
    $u = current_user();
    if (!$u) redirect(BASE_URL . '/login.php');
    if ($u['status'] !== 'active') { session_unset(); session_start(); flash('Your account is suspended. Contact support.', 'err'); redirect(BASE_URL . '/login.php'); }
    return $u;
}
function require_admin(): array {
    if (!empty($_SESSION['admin_id'])) {
        $a = q('SELECT * FROM admin_users WHERE id=?', [$_SESSION['admin_id']])->fetch();
        if ($a) return $a;
    }
    redirect(BASE_URL . '/admin/index.php');
}
function login_blocked(string $name): bool {
    return q('SELECT COUNT(*) c FROM login_attempts WHERE (ip=? OR username=?) AND created_at > (NOW() - INTERVAL 15 MINUTE)', [client_ip(), $name])->fetch()['c'] >= 8;
}
function login_fail(string $name): void { q('INSERT INTO login_attempts(ip,username) VALUES(?,?)', [client_ip(), substr($name, 0, 60)]); }
function login_ok(string $name): void { q('DELETE FROM login_attempts WHERE ip=? OR username=?', [client_ip(), $name]); }
function start_session_for(string $kind, int $id): void {
    session_regenerate_id(true);
    unset($_SESSION['user_id'], $_SESSION['admin_id']);
    $_SESSION[$kind === 'admin' ? 'admin_id' : 'user_id'] = $id;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
/** Try admin credentials, then user credentials. Returns 'admin', 'user' or an error string starting with '!'. */
function attempt_login(string $username, string $password, bool $adminOnly = false): string {
    if (login_blocked($username)) return '!Too many attempts. Try again in 15 minutes.';
    $a = q('SELECT * FROM admin_users WHERE username=?', [$username])->fetch();
    if ($a && password_verify($password, $a['password_hash'])) {
        login_ok($username); q('UPDATE admin_users SET last_login=NOW() WHERE id=?', [$a['id']]); start_session_for('admin', (int)$a['id']); return 'admin';
    }
    if (!$adminOnly) {
        $u = q('SELECT * FROM users WHERE username=?', [$username])->fetch();
        if ($u && password_verify($password, $u['password_hash'])) {
            if ($u['status'] !== 'active') return '!Your account is suspended.';
            login_ok($username); q('UPDATE users SET last_login=NOW() WHERE id=?', [$u['id']]); start_session_for('user', (int)$u['id']); return 'user';
        }
    }
    login_fail($username);
    return '!Invalid username or password.';
}
