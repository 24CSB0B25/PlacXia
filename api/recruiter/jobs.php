<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user   = requireAuth('recruiter');
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// Get company record for this recruiter
$companyStmt = $db->prepare("SELECT * FROM companies WHERE user_id = ?");
$companyStmt->execute([$user['id']]);
$company = $companyStmt->fetch();
if (!$company) jsonResponse(['error' => 'Company not found'], 404);

if ($method === 'GET') {
    $jobId = $_GET['id'] ?? null;
    if ($jobId) {
        $s = $db->prepare("SELECT * FROM jobs WHERE id = ? AND company_id = ?");
        $s->execute([(int)$jobId, $company['id']]);
        jsonResponse(['job' => $s->fetch()]);
    }
    $s = $db->prepare("SELECT j.*, (SELECT COUNT(*) FROM applications a WHERE a.job_id=j.id) AS applicant_count FROM jobs j WHERE j.company_id = ? ORDER BY j.created_at DESC");
    $s->execute([$company['id']]);
    jsonResponse(['jobs' => $s->fetchAll()]);
}

if ($method === 'POST') {
    $b = getBody();
    $required = ['title'];
    foreach ($required as $r) {
        if (empty($b[$r])) jsonResponse(['error' => "$r is required"], 422);
    }
    $ins = $db->prepare("INSERT INTO jobs (company_id, title, description, location, job_type, salary_lpa, min_cgpa, allowed_branches, backlog_allowed, deadline) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $ins->execute([
        $company['id'],
        $b['title'],
        $b['description'] ?? '',
        $b['location'] ?? '',
        $b['job_type'] ?? 'full_time',
        $b['salary_lpa'] ?? null,
        $b['min_cgpa'] ?? 0.0,
        isset($b['allowed_branches']) ? json_encode($b['allowed_branches']) : null,
        (int)($b['backlog_allowed'] ?? 0),
        $b['deadline'] ?? null
    ]);
    $jobId = (int)$db->lastInsertId();
    // Notify officer
    $officerStmt = $db->query("SELECT id FROM users WHERE role='officer' LIMIT 1");
    $officer = $officerStmt->fetch();
    if ($officer) {
        $notif = $db->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)");
        $notif->execute([$officer['id'], 'New Job Pending Approval', $company['name'] . ' posted a new job: ' . $b['title'], '/dashboard/officer.html']);
    }
    jsonResponse(['message' => 'Job created, pending approval', 'job_id' => $jobId], 201);
}

if ($method === 'PUT') {
    $b     = getBody();
    $jobId = (int)($b['id'] ?? 0);
    if (!$jobId) jsonResponse(['error' => 'id required'], 422);
    $fields = ['title','description','location','job_type','salary_lpa','min_cgpa','allowed_branches','backlog_allowed','deadline'];
    $set = []; $params = [];
    foreach ($fields as $f) {
        if (isset($b[$f])) {
            $set[] = "$f = ?";
            $params[] = $f === 'allowed_branches' ? json_encode($b[$f]) : $b[$f];
        }
    }
    if ($set) {
        $params[] = $jobId; $params[] = $company['id'];
        $db->prepare("UPDATE jobs SET " . implode(', ', $set) . ", status='pending' WHERE id=? AND company_id=?")->execute($params);
    }
    jsonResponse(['message' => 'Job updated, re-submitted for approval']);
}

if ($method === 'DELETE') {
    $jobId = (int)($_GET['id'] ?? 0);
    if (!$jobId) jsonResponse(['error' => 'id required'], 422);
    $db->prepare("DELETE FROM jobs WHERE id=? AND company_id=?")->execute([$jobId, $company['id']]);
    jsonResponse(['message' => 'Job deleted']);
}

jsonResponse(['error' => 'Method not allowed'], 405);
