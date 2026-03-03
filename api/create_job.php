<?php
require_once 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
$admin = requireAdmin();

$title       = trim($_POST['title']        ?? '');
$department  = trim($_POST['department']   ?? '');
$description = trim($_POST['description']  ?? '');
$requirements= trim($_POST['requirements'] ?? '');
$salary      = trim($_POST['salary_range'] ?? '');
$fee         = (float)($_POST['application_fee'] ?? 0);
$deadline    = trim($_POST['deadline']     ?? '');

if (!$title || !$department || !$deadline) jsonResponse(false, 'Title, department and deadline are required.');
if (strtotime($deadline) < time()) jsonResponse(false, 'Deadline must be a future date.');

$db = getDB();
$stmt = $db->prepare('INSERT INTO job_circulars (title, department, description, requirements, salary_range, application_fee, deadline, created_by) VALUES (?,?,?,?,?,?,?,?)');
$stmt->execute([$title, $department, $description, $requirements, $salary, $fee, $deadline, $admin['id']]);

jsonResponse(true, 'Job circular published successfully!', ['job_id' => $db->lastInsertId()]);
