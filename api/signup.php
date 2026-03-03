<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid request method.');

$name  = trim($_POST['name']  ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$pin   = trim($_POST['pin']   ?? '');

if (empty($name))  jsonResponse(false, 'Name is required.');
if (empty($phone)) jsonResponse(false, 'Phone is required.');
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(false, 'Valid email is required.');
if (empty($pin) || !preg_match('/^\d{4}$/', $pin)) jsonResponse(false, 'PIN must be exactly 4 digits.');

try {
    $db = getDB();
    $stmt = $db->prepare('SELECT id FROM applicants WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) jsonResponse(false, 'This email is already registered. Please login.');

    $hashedPin = password_hash($pin, PASSWORD_BCRYPT);
    $stmt = $db->prepare('INSERT INTO applicants (name, phone, email, pin) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $phone, $email, $hashedPin]);
    $applicantId = $db->lastInsertId();

    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+8 hours'));
    $db->prepare("INSERT INTO auth_tokens (token, user_id, user_name, role, expires_at) VALUES (?,?,?,?,?)")
       ->execute([$token, $applicantId, $name, 'applicant', $expires]);
    
    setcookie('auth_token', $token, strtotime('+8 hours'), '/', '', false, true);

    jsonResponse(true, 'Account created successfully!', [
        'redirect' => 'applicant_dashboard.html',
        'token'    => $token,
    ]);
} catch (Exception $e) {
    jsonResponse(false, 'Registration failed: ' . $e->getMessage());
}
