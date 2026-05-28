<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user = requireAuth('officer');
$db   = getDB();

$totalStudents   = $db->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$placedStudents  = $db->query("SELECT COUNT(*) FROM student_profiles WHERE placement_status='placed'")->fetchColumn();
$totalCompanies  = $db->query("SELECT COUNT(*) FROM companies WHERE approved=1")->fetchColumn();
$totalJobs       = $db->query("SELECT COUNT(*) FROM jobs WHERE status='approved'")->fetchColumn();
$pendingJobs     = $db->query("SELECT COUNT(*) FROM jobs WHERE status='pending'")->fetchColumn();
$totalApps       = $db->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$offeredApps     = $db->query("SELECT COUNT(*) FROM applications WHERE status='offered'")->fetchColumn();

// By branch
$branchStats = $db->query("
    SELECT sp.branch, COUNT(*) AS total,
           SUM(CASE WHEN sp.placement_status='placed' THEN 1 ELSE 0 END) AS placed
    FROM student_profiles sp
    GROUP BY sp.branch
    ORDER BY total DESC
")->fetchAll();

// Top companies by offers
$topCompanies = $db->query("
    SELECT c.name, COUNT(a.id) AS offers
    FROM applications a
    JOIN jobs j ON j.id=a.job_id
    JOIN companies c ON c.id=j.company_id
    WHERE a.status='offered'
    GROUP BY c.id
    ORDER BY offers DESC
    LIMIT 5
")->fetchAll();

// Monthly applications (last 6 months)
$monthlyApps = $db->query("
    SELECT DATE_FORMAT(applied_at,'%Y-%m') AS month, COUNT(*) AS count
    FROM applications
    WHERE applied_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month ASC
")->fetchAll();

jsonResponse([
    'stats' => [
        'total_students'  => (int)$totalStudents,
        'placed_students' => (int)$placedStudents,
        'placement_rate'  => $totalStudents > 0 ? round($placedStudents / $totalStudents * 100, 1) : 0,
        'total_companies' => (int)$totalCompanies,
        'total_jobs'      => (int)$totalJobs,
        'pending_jobs'    => (int)$pendingJobs,
        'total_applications' => (int)$totalApps,
        'offered'         => (int)$offeredApps,
    ],
    'branch_stats'   => $branchStats,
    'top_companies'  => $topCompanies,
    'monthly_apps'   => $monthlyApps,
]);
