<?php
require_once 'config.php';
$user = requireApplicant();
$id = $user['id'];
$db = getDB();

$apStmt = $db->prepare("SELECT id, name, email, phone, photo, signature, father_name, mother_name, dob, national_id, gender, nationality FROM applicants WHERE id=?");
$apStmt->execute([$id]);
$applicant = $apStmt->fetch();
if (!$applicant) jsonResponse(false, 'Applicant not found.');

$appStmt = $db->prepare("
    SELECT ap.id as app_id, ap.job_id, ap.status, ap.applied_at,
           j.title, j.department, j.application_fee, j.deadline,
           p.status as payment_status, p.method, p.transaction_id,
           ac.roll_number, ac.exam_date, ac.exam_time, ac.exam_center
    FROM applications ap
    JOIN job_circulars j ON j.id = ap.job_id
    LEFT JOIN payments p ON p.application_id = ap.id
    LEFT JOIN admit_cards ac ON ac.application_id = ap.id
    WHERE ap.applicant_id = ?
    ORDER BY ap.applied_at DESC");
$appStmt->execute([$id]);
$applications = $appStmt->fetchAll();

jsonResponse(true, 'OK', ['applicant'=>$applicant,'applications'=>$applications]);
