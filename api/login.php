<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid request method.');

$email = strtolower(trim($_POST['email'] ?? ''));
$pin   = trim($_POST['pin']   ?? '');
$role  = trim($_POST['role']  ?? 'applicant');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(false, 'Please enter a valid email address.');
if (empty($pin)) jsonResponse(false, 'PIN is required.');

$db = getDB();

if ($role === 'admin') {
    $stmt = $db->prepare('SELECT id, name, email, password FROM admins WHERE email = ?');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    if (!$admin || !password_verify($pin, $admin['password'])) jsonResponse(false, 'Invalid admin credentials.');
    
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+8 hours'));
    $db->prepare("INSERT INTO auth_tokens (token, user_id, user_name, role, expires_at) VALUES (?,?,?,?,?)")
       ->execute([$token, $admin['id'], $admin['name'], 'admin', $expires]);
    
    // Set cookie
    setcookie('auth_token', $token, strtotime('+8 hours'), '/', '', false, true);
    
    jsonResponse(true, 'Admin login successful!', [
        'redirect' => 'admin_dashboard.html',
        'token'    => $token,
        'role'     => 'admin',
        'name'     => $admin['name'],
    ]);
}

// Applicant login
$stmt = $db->prepare('SELECT id, name, email, phone, pin FROM applicants WHERE email = ?');
$stmt->execute([$email]);
$applicant = $stmt->fetch();
if (!$applicant || !password_verify($pin, $applicant['pin'])) jsonResponse(false, 'Invalid email or PIN. Please try again.');

$token = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', strtotime('+8 hours'));
$db->prepare("INSERT INTO auth_tokens (token, user_id, user_name, role, expires_at) VALUES (?,?,?,?,?)")
   ->execute([$token, $applicant['id'], $applicant['name'], 'applicant', $expires]);

setcookie('auth_token', $token, strtotime('+8 hours'), '/', '', false, true);

jsonResponse(true, 'Login successful!', [
    'redirect'     => 'applicant_dashboard.html',
    'token'        => $token,
    'role'         => 'applicant',
    'name'         => $applicant['name'],
    'applicant_id' => $applicant['id'],
]);
