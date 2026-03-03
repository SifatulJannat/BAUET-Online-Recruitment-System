<?php
require_once 'config.php';
$admin = requireAdmin();

$db     = getDB();
$job_id = (int)($_GET['job_id'] ?? 0);
$status = trim($_GET['status']  ?? '');
$search = trim($_GET['search']  ?? '');

$where  = ['1=1'];
$params = [];
if ($job_id) { $where[] = 'ap.job_id = ?'; $params[] = $job_id; }
if ($status)  { $where[] = 'ap.status = ?'; $params[] = $status; }
if ($search)  { $where[] = '(a.name LIKE ? OR a.email LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

$sql = "SELECT ap.id as app_id, ap.status, ap.applied_at,
               a.id as applicant_id, a.name, a.email, a.phone, a.photo,
               j.id as job_id, j.title as job_title, j.department,
               p.status as payment_status, p.transaction_id,
               ac.roll_number, ac.exam_date, ac.exam_time, ac.exam_center
        FROM applications ap
        JOIN applicants a ON a.id = ap.applicant_id
        JOIN job_circulars j ON j.id = ap.job_id
        LEFT JOIN payments p ON p.application_id = ap.id
        LEFT JOIN admit_cards ac ON ac.application_id = ap.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY ap.applied_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$applicants = $stmt->fetchAll();

$jobs = $db->query("SELECT id, title, department FROM job_circulars WHERE is_active=1 ORDER BY created_at DESC")->fetchAll();

$statsStmt = $db->query("SELECT status, COUNT(*) as cnt FROM applications GROUP BY status");
$stats = ['pending'=>0,'shortlisted'=>0,'rejected'=>0,'total'=>0];
foreach ($statsStmt->fetchAll() as $s) { $stats[$s['status']] = (int)$s['cnt']; $stats['total'] += (int)$s['cnt']; }

jsonResponse(true, 'OK', ['applicants'=>$applicants,'jobs'=>$jobs,'stats'=>$stats]);
