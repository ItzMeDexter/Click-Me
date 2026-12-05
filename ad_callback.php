<?php
// Server-to-server verification endpoint for your rewarded-ad provider.
// Call: https://YOURSITE/ad_callback.php?token=<token>&sig=<hex hmac-sha256(token, ad_secret)>
// The secret is shown in Admin > Settings. Requests with a bad signature are rejected.
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: text/plain');
$token = (string)($_REQUEST['token'] ?? ''); $sig = (string)($_REQUEST['sig'] ?? '');
if (!preg_match('/^[a-f0-9]{64}$/', $token) || !$sig) { http_response_code(400); exit('bad request'); }
$expected = hash_hmac('sha256', $token, (string)setting('ad_secret', ''));
if (!hash_equals($expected, strtolower($sig))) { http_response_code(403); exit('invalid signature'); }
[$ok, $msg] = complete_view($token);
http_response_code($ok ? 200 : 409);
echo $ok ? 'OK' : $msg;
