<?php
require_once 'config.php';
$token = $_COOKIE['auth_token'] ?? '';
if ($token) {
    $db = getDB();
    $db->prepare("DELETE FROM auth_tokens WHERE token=?")->execute([$token]);
}
setcookie('auth_token', '', time()-3600, '/');
header('Location: ../login.html');
exit;
