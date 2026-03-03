<?php
require_once 'config.php';
$admin = requireAdmin();
$app_id = (int)($_GET['app_id'] ?? 0);
if (!$app_id) jsonResponse(false, 'Invalid application ID.');

$db = getDB();
$stmt = $db->prepare("
    SELECT ap.id as app_id, ap.status, ap.applied_at,
           a.id as applicant_id, a.name, a.father_name, a.mother_name,
           a.dob, a.gender, a.nationality, a.religion, a.marital_status,
           a.national_id, a.birth_reg, a.passport_id,
           a.phone, a.email, a.department, a.photo, a.signature,
           j.id as job_id, j.title as job_title, j.department as job_dept,
           j.application_fee, j.deadline,
           p.status as payment_status, p.method, p.transaction_id, p.paid_at,
           ac.roll_number, ac.exam_date, ac.exam_time, ac.exam_center
    FROM applications ap
    JOIN applicants a ON a.id = ap.applicant_id
    JOIN job_circulars j ON j.id = ap.job_id
    LEFT JOIN payments p ON p.application_id = ap.id
    LEFT JOIN admit_cards ac ON ac.application_id = ap.id
    WHERE ap.id = ?");
$stmt->execute([$app_id]);
$data = $stmt->fetch();
if (!$data) jsonResponse(false, 'Not found.');

$addrStmt = $db->prepare("SELECT * FROM addresses WHERE applicant_id = ?");
$addrStmt->execute([$data['applicant_id']]);
$addresses = [];
foreach ($addrStmt->fetchAll() as $a) { $addresses[$a['type']] = $a; }

$eduStmt = $db->prepare("SELECT * FROM education WHERE applicant_id = ? ORDER BY FIELD(level,'SSC','HSC','Graduation','Masters')");
$eduStmt->execute([$data['applicant_id']]);
$education = $eduStmt->fetchAll();

jsonResponse(true, 'OK', ['application'=>$data,'addresses'=>$addresses,'education'=>$education]);
