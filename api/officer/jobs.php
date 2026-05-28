<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user   = requireAuth('officer');
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $db->query("
        SELECT j.*, c.name AS company_name,
               (SELECT COUNT(*) FROM applications a WHERE a.job_id=j.id) AS applicant_count
        FROM jobs j
        JOIN companies c ON c.id=j.company_id
        ORDER BY j.created_at DESC
    ");
    jsonResponse(['jobs' => $stmt->fetchAll()]);
}

if ($method === 'PATCH') {
    $b      = getBody();
    $jobId  = (int)($b['job_id'] ?? 0);
    $action = $b['action'] ?? '';
    if (!$jobId || !in_array($action, ['approve','reject'])) {
        jsonResponse(['error' => 'job_id and action required'], 422);
    }
    $newStatus = ($action === 'approve') ? 'approved' : 'rejected';
    $db->prepare("UPDATE jobs SET status=?, approved_by=?, approved_at=NOW() WHERE id=?")
       ->execute([$newStatus, $user['id'], $jobId]);

    // Get job+company info and notify recruiter
    $jobQ = $db->prepare("SELECT j.title, c.user_id FROM jobs j JOIN companies c ON c.id=j.company_id WHERE j.id=?");
    $jobQ->execute([$jobId]);
    $jobData = $jobQ->fetch();
    if ($jobData) {
        $db->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")
           ->execute([$jobData['user_id'], "Job Posting " . ucfirst($action) . "d", "Your job posting '{$jobData['title']}' has been {$action}d."]);
    }

    // If approved, notify all eligible students
    if ($action === 'approve') {
        $fullJob = $db->prepare("SELECT * FROM jobs WHERE id=?")->execute([$jobId]);
        $fullJob = $db->prepare("SELECT * FROM jobs WHERE id=?");
        $fullJob->execute([$jobId]);
        $jd = $fullJob->fetch();
        $branches = json_decode($jd['allowed_branches'] ?? '[]', true) ?: [];
        $branchCond = $branches ? " AND sp.branch IN ('" . implode("','", array_map(fn($b) => addslashes($b), $branches)) . "')" : '';
        $eligible = $db->prepare("
            SELECT sp.user_id FROM student_profiles sp
            WHERE sp.cgpa >= ?" . $branchCond
        );
        $eligible->execute([$jd['min_cgpa']]);
        $notif = $db->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)");
        foreach ($eligible->fetchAll() as $s) {
            $notif->execute([$s['user_id'], "New Job: " . $jd['title'], "A new job matching your profile is available. Apply before " . ($jd['deadline'] ?? 'deadline'), '/dashboard/student.html']);
        }
    }
    jsonResponse(['message' => "Job {$action}d"]);
}

jsonResponse(['error' => 'Method not allowed'], 405);
