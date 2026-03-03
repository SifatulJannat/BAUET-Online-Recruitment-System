<?php
require_once 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
$user = requireApplicant();
$applicant_id = $user['id'];
$uploadDir = '../uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
$allowed = ['image/jpeg','image/jpg','image/png'];
$maxSize = 2 * 1024 * 1024;
$updated = [];
foreach (['photo','signature'] as $field) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) continue;
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) jsonResponse(false, ucfirst($field).' upload error.');
    if (!in_array($file['type'], $allowed)) jsonResponse(false, ucfirst($field).' must be JPG or PNG.');
    if ($file['size'] > $maxSize) jsonResponse(false, ucfirst($field).' must be under 2MB.');
    if (!getimagesize($file['tmp_name'])) jsonResponse(false, ucfirst($field).' is not a valid image.');
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $field.'_'.$applicant_id.'_'.time().'.'.$ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir.$filename)) jsonResponse(false, 'Failed to save '.$field.'.');
    $updated[$field] = $filename;
}
if (empty($updated)) jsonResponse(false, 'No files uploaded.');
$db = getDB();
foreach ($updated as $col => $filename) {
    $db->prepare("UPDATE applicants SET $col=? WHERE id=?")->execute([$filename, $applicant_id]);
}
jsonResponse(true, 'Files uploaded successfully!', ['uploaded'=>array_keys($updated)]);
