<?php
require_once __DIR__ . '/includes/auth.php';
if (!empty($_SESSION['user_id'])) redirect(BASE_URL . '/dashboard.php');
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $un = trim($_POST['username'] ?? ''); $em = strtolower(trim($_POST['email'] ?? '')); $pw = (string)($_POST['password'] ?? ''); $pw2 = (string)($_POST['password2'] ?? '');
    if (setting('registration_open', '1') !== '1') $err[] = 'Registration is currently closed.';
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $un)) $err[] = 'Username must be 3-30 letters, numbers or underscore.';
    if (!filter_var($em, FILTER_VALIDATE_EMAIL) || strlen($em) > 190) $err[] = 'Enter a valid email.';
    if (strlen($pw) < 8) $err[] = 'Password must be at least 8 characters.';
    if ($pw !== $pw2) $err[] = 'Passwords do not match.';
    if (!$err) {
        if (q('SELECT 1 FROM users WHERE username=?', [$un])->fetch() || q('SELECT 1 FROM admin_users WHERE username=?', [$un])->fetch()) $err[] = 'Username already taken.';
        if (q('SELECT 1 FROM users WHERE email=?', [$em])->fetch()) $err[] = 'Email already registered.';
        if (!$err && q("SELECT COUNT(*) c FROM users WHERE ip=? AND created_at > (NOW() - INTERVAL 1 DAY)", [client_ip()])->fetch()['c'] >= 3) $err[] = 'Too many accounts created from your network today.';
    }
    if (!$err) {
        try {
            db()->beginTransaction();
            q('INSERT INTO users(username,email,password_hash,ip) VALUES(?,?,?,?)', [$un, $em, password_hash($pw, PASSWORD_DEFAULT), client_ip()]);
            $id = (int)db()->lastInsertId();
            q("INSERT INTO wallets(user_id,currency) VALUES(?,'USD'),(?,'LKR')", [$id, $id]);
            db()->commit();
            start_session_for('user', $id);
            flash('Account created. Welcome to CLICK ME!');
            redirect(BASE_URL . '/dashboard.php');
        } catch (PDOException $ex) { if (db()->inTransaction()) db()->rollBack(); $err[] = 'Could not create account (username or email may already exist).'; }
    }
}
$title = 'Register';
require __DIR__ . '/includes/header.php';
foreach ($err as $m) echo '<div class="alert err">' . e($m) . '</div>';
?>
<div class="auth card">
  <h2>Create account</h2>
  <form method="post"><?= csrf_field() ?>
    <label>Username<input name="username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+" value="<?= e($_POST['username'] ?? '') ?>"></label>
    <label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" required minlength="8"></label>
    <label>Confirm password<input type="password" name="password2" required minlength="8"></label>
    <button class="btn full">Register</button>
  </form>
  <p class="muted center">Already a member? <a href="login.php">Login</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php';
