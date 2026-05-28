<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user = requireAuth('student');
$db   = getDB();

// Fetch student profile for eligibility check
$sp = $db->prepare("SELECT branch, cgpa FROM student_profiles WHERE user_id = ?");
$sp->execute([$user['id']]);
$profile = $sp->fetch();

// Fetch open + approved jobs
$stmt = $db->query("
    SELECT j.*, c.name AS company_name, c.logo_path
    FROM jobs j
    JOIN companies c ON c.id = j.company_id
    WHERE j.status = 'approved'
      AND (j.deadline IS NULL OR j.deadline >= CURDATE())
    ORDER BY j.created_at DESC
");
$jobs = $stmt->fetchAll();

// Mark eligibility
foreach ($jobs as &$job) {
    $eligible = true;
    $reasons  = [];

    if ($profile) {
        if ((float)$profile['cgpa'] < (float)$job['min_cgpa']) {
            $eligible = false;
            $reasons[] = "CGPA below " . $job['min_cgpa'];
        }
        if ($job['allowed_branches']) {
            $branches = json_decode($job['allowed_branches'], true) ?: [];
            if ($branches && !in_array($profile['branch'], $branches)) {
                $eligible = false;
                $reasons[] = "Branch not eligible";
            }
        }
    }

    // Check if already applied
    $appChk = $db->prepare("SELECT id FROM applications WHERE job_id = ? AND student_id = ?");
    $appChk->execute([$job['id'], $user['id']]);
    $job['already_applied'] = (bool) $appChk->fetch();
    $job['eligible']  = $eligible;
    $job['ineligible_reasons'] = $reasons;
    $job['allowed_branches'] = json_decode($job['allowed_branches'], true) ?: [];
}
unset($job);

jsonResponse(['jobs' => $jobs]);
