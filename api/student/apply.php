<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user = requireAuth('student');
$db   = getDB();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$body    = getBody();
$jobId   = (int)($body['job_id'] ?? 0);
$cover   = $body['cover_letter'] ?? '';

if (!$jobId) jsonResponse(['error' => 'job_id required'], 422);

// Validate job exists & is approved
$jobStmt = $db->prepare("SELECT j.*, c.name AS company_name FROM jobs j JOIN companies c ON c.id=j.company_id WHERE j.id=? AND j.status='approved'");
$jobStmt->execute([$jobId]);
$job = $jobStmt->fetch();
if (!$job) jsonResponse(['error' => 'Job not found or not open'], 404);

// Check deadline
if ($job['deadline'] && $job['deadline'] < date('Y-m-d')) {
    jsonResponse(['error' => 'Application deadline has passed'], 422);
}

// Check eligibility
$sp = $db->prepare("SELECT branch, cgpa FROM student_profiles WHERE user_id = ?");
$sp->execute([$user['id']]);
$profile = $sp->fetch();

if ($profile) {
    if ((float)$profile['cgpa'] < (float)$job['min_cgpa']) {
        jsonResponse(['error' => 'Your CGPA does not meet the minimum requirement'], 403);
    }
    if ($job['allowed_branches']) {
        $branches = json_decode($job['allowed_branches'], true) ?: [];
        if ($branches && !in_array($profile['branch'], $branches)) {
            jsonResponse(['error' => 'Your branch is not eligible for this job'], 403);
        }
    }
}

// Check duplicate
$dup = $db->prepare("SELECT id FROM applications WHERE job_id=? AND student_id=?");
$dup->execute([$jobId, $user['id']]);
if ($dup->fetch()) jsonResponse(['error' => 'Already applied to this job'], 409);

// Insert
$ins = $db->prepare("INSERT INTO applications (job_id, student_id, cover_letter) VALUES (?,?,?)");
$ins->execute([$jobId, $user['id'], $cover]);
$appId = (int)$db->lastInsertId();

// Notify recruiter
$recStmt = $db->prepare("SELECT c.user_id FROM companies c JOIN jobs j ON j.company_id=c.id WHERE j.id=?");
$recStmt->execute([$jobId]);
$rec = $recStmt->fetch();
if ($rec) {
    $notif = $db->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)");
    $notif->execute([
        $rec['user_id'],
        'New Application',
        $user['name'] . ' applied for ' . $job['title'],
        '/dashboard/recruiter.html'
    ]);
}

jsonResponse(['message' => 'Application submitted successfully', 'application_id' => $appId], 201);
