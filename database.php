<?php
// ===== CLICK ME configuration — edit these values =====
define('DB_HOST', 'localhost');
define('DB_NAME', 'clickme');
define('DB_USER', 'root');
define('DB_PASS', '');

// Leave empty to auto-detect the sub-folder (e.g. "/CLICK-ME"). Or set manually, e.g. '' for domain root.
define('BASE_URL_OVERRIDE', null);

// Show password-reset link on screen (ONLY for testing when your server cannot send mail). Keep false in production.
define('DEBUG_RESET_LINK', false);

date_default_timezone_set('Asia/Colombo');

if (BASE_URL_OVERRIDE !== null) {
    define('BASE_URL', BASE_URL_OVERRIDE);
} else {
    $docroot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
    define('BASE_URL', ($docroot && strpos($root, $docroot) === 0) ? rtrim(substr($root, strlen($docroot)), '/') : '');
}
