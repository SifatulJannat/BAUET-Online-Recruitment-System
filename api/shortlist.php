<?php
require_once 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
$admin = requireAdmin();

$action     = trim($_POST['action']      ?? '');
$app_ids    = $_POST['app_ids']          ?? [];
$exam_date  = trim($_POST['exam_date']   ?? '');
$exam_time  = trim($_POST['exam_time']   ?? '');
$exam_center= trim($_POST['exam_center'] ?? '');

if (empty($app_ids) || !is_array($app_ids)) jsonResponse(false, 'No applicants selected.');
$db = getDB();
$placeholders = implode(',', array_fill(0, count($app_ids), '?'));

if ($action === 'shortlist' || $action === 'reject') {
    $newStatus = $action === 'shortlist' ? 'shortlisted' : 'rejected';
    $stmt = $db->prepare("UPDATE applications SET status=? WHERE id IN ($placeholders)");
    $stmt->execute(array_merge([$newStatus], $app_ids));
    jsonResponse(true, ucfirst($newStatus) . ' updated for ' . count($app_ids) . ' applicant(s).');
}

if ($action === 'generate_admit') {
    if (!$exam_date || !$exam_time || !$exam_center) jsonResponse(false, 'Exam date, time and center required.');
    $stmt = $db->prepare("SELECT ap.id, ap.applicant_id FROM applications ap WHERE ap.id IN ($placeholders) AND ap.status='shortlisted'");
    $stmt->execute($app_ids);
    $apps = $stmt->fetchAll();
    if (empty($apps)) jsonResponse(false, 'No shortlisted applicants in selection.');
    $generated = 0;
    foreach ($apps as $app) {
        $check = $db->prepare("SELECT id FROM admit_cards WHERE application_id=?");
        $check->execute([$app['id']]);
        if ($check->fetch()) continue;
        $roll = 'BAUET-' . date('Y') . '-' . str_pad($app['id'], 5, '0', STR_PAD_LEFT);
        $db->prepare("INSERT INTO admit_cards (application_id, applicant_id, exam_date, exam_time, exam_center, roll_number) VALUES (?,?,?,?,?,?)")
           ->execute([$app['id'], $app['applicant_id'], $exam_date, $exam_time, $exam_center, $roll]);
        $generated++;
    }
    jsonResponse(true, "Admit cards generated for $generated applicant(s).", ['generated'=>$generated]);
}
jsonResponse(false, 'Unknown action.');
