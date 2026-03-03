<?php
// =============================================
// BAUET e-Recruitment — Get Job Circulars
// GET /api/get_jobs.php
// =============================================

require_once 'config.php';

$db = getDB();

// ---- Optional filters from query string ----
$dept   = trim($_GET['dept']   ?? '');
$search = trim($_GET['search'] ?? '');
$limit  = (int)($_GET['limit'] ?? 20);
$limit  = min($limit, 50); // max 50

// ---- Build Query ----
$where  = ['is_active = 1', 'deadline >= CURDATE()'];
$params = [];

if (!empty($dept)) {
    $where[]  = 'department = ?';
    $params[] = $dept;
}

if (!empty($search)) {
    $where[]  = '(title LIKE ? OR department LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql = 'SELECT id, title, department, description, requirements,
               salary_range, application_fee, deadline, created_at
        FROM job_circulars
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY created_at DESC
        LIMIT ' . $limit;

$stmt = $db->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

// ---- Format deadline ----
foreach ($jobs as &$job) {
    $deadline = new DateTime($job['deadline']);
    $today    = new DateTime();
    $diff     = $today->diff($deadline);

    $job['deadline_formatted'] = $deadline->format('d M Y');
    $job['days_left']          = (int)$diff->days;
    $job['is_urgent']          = $job['days_left'] <= 7;
    $job['fee_formatted']      = '৳' . number_format($job['application_fee'], 0);
}
unset($job);

// ---- Get distinct departments for filter dropdown ----
$deptStmt = $db->query('SELECT DISTINCT department FROM job_circulars WHERE is_active = 1 ORDER BY department');
$departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

jsonResponse(true, 'Jobs fetched successfully.', [
    'jobs'        => $jobs,
    'total'       => count($jobs),
    'departments' => $departments,
]);
