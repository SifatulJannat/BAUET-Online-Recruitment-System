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
if (strtotime($jobData['deadline']) < time()) jsonResponse(false, 'Deadline passed.');

$stmt = $db->prepare("UPDATE applicants SET name=?,father_name=?,mother_name=?,dob=?,gender=?,nationality=?,religion=?,marital_status=?,national_id=?,birth_reg=?,passport_id=?,phone=?,department=? WHERE id=?");
$stmt->execute([
    trim($_POST['name']??''), trim($_POST['father']??''), trim($_POST['mother']??''),
    trim($_POST['dob']??'')?:null, trim($_POST['gender']??''), trim($_POST['nationality']??''),
    trim($_POST['religion']??''), trim($_POST['marital']??''), trim($_POST['nid']??''),
    trim($_POST['birth_reg']??''), trim($_POST['passport']??''), trim($_POST['phone']??''),
    trim($_POST['dept']??''), $applicant_id
]);

$db->prepare("DELETE FROM addresses WHERE applicant_id=?")->execute([$applicant_id]);
foreach (['present','permanent'] as $type) {
    $db->prepare("INSERT INTO addresses (applicant_id, type, village_road, district, upazilla, post_code) VALUES (?,?,?,?,?,?)")
       ->execute([$applicant_id, $type, trim($_POST["{$type}_village"]??''), trim($_POST["{$type}_district"]??''), trim($_POST["{$type}_upazilla"]??''), trim($_POST["{$type}_postcode"]??'')]);
}

$db->prepare("DELETE FROM education WHERE applicant_id=?")->execute([$applicant_id]);
foreach ($_POST['edu']??[] as $level => $data) {
    if (empty($data['examination']) && empty($data['university'])) continue;
    $db->prepare("INSERT INTO education (applicant_id, level, examination, roll, group_name, board, university, subject_degree, result, passing_year, course_duration) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
       ->execute([$applicant_id, $level, $data['examination']??'', $data['roll']??'', $data['group_name']??'', $data['board']??'', $data['university']??'', $data['subject_degree']??'', $data['result']??'', !empty($data['passing_year'])?(int)$data['passing_year']:null, $data['course_duration']??'']);
}

$dup = $db->prepare("SELECT id FROM applications WHERE applicant_id=? AND job_id=?");
$dup->execute([$applicant_id, $job_id]);
$existing = $dup->fetch();
if ($existing) { $app_id = $existing['id']; }
else {
    $db->prepare("INSERT INTO applications (applicant_id, job_id) VALUES (?,?)")->execute([$applicant_id, $job_id]);
    $app_id = $db->lastInsertId();
}
jsonResponse(true, 'Saved!', ['application_id'=>$app_id, 'job_title'=>$jobData['title']]);
