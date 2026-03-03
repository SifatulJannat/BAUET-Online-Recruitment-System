<?php
require_once 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
$user = requireApplicant();
$applicant_id = $user['id'];
$job_id = (int)($_POST['job_id'] ?? 0);
if (!$job_id) jsonResponse(false, 'Invalid job selected.');
$db = getDB();
$job = $db->prepare("SELECT id, title, deadline, is_active FROM job_circulars WHERE id=?");
$job->execute([$job_id]);
$jobData = $job->fetch();
if (!$jobData || !$jobData['is_active']) jsonResponse(false, 'This job is no longer active.');
if (strtotime($jobData['deadline']) < time()) jsonResponse(false, 'Application deadline has passed.');
$dup = $db->prepare("SELECT id FROM applications WHERE applicant_id=? AND job_id=?");
$dup->execute([$applicant_id, $job_id]);
if ($dup->fetch()) jsonResponse(false, 'You have already applied for this position.');
$stmt = $db->prepare("INSERT INTO applications (applicant_id, job_id) VALUES (?,?)");
$stmt->execute([$applicant_id, $job_id]);
jsonResponse(true, 'Application submitted!', ['application_id'=>$db->lastInsertId()]);
