<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user = requireAuth('recruiter');
$db   = getDB();

$companyStmt = $db->prepare("SELECT id FROM companies WHERE user_id = ?");
$companyStmt->execute([$user['id']]);
$company = $companyStmt->fetch();
if (!$company) jsonResponse(['error' => 'Company not found'], 404);

$jobId = (int)($_GET['job_id'] ?? 0);
if (!$jobId) {
    // All applicants across all jobs
    $stmt = $db->prepare("
        SELECT a.*, j.title AS job_title, u.name AS student_name, u.email AS student_email,
               sp.branch, sp.cgpa, sp.phone, sp.resume_path, sp.skills, sp.roll_number
        FROM applications a
        JOIN jobs j ON j.id = a.job_id
        JOIN users u ON u.id = a.student_id
        LEFT JOIN student_profiles sp ON sp.user_id = a.student_id
        WHERE j.company_id = ?
        ORDER BY a.applied_at DESC
    ");
    $stmt->execute([$company['id']]);
} else {
    $stmt = $db->prepare("
        SELECT a.*, j.title AS job_title, u.name AS student_name, u.email AS student_email,
               sp.branch, sp.cgpa, sp.phone, sp.resume_path, sp.skills, sp.roll_number
        FROM applications a
        JOIN jobs j ON j.id = a.job_id
        JOIN users u ON u.id = a.student_id
        LEFT JOIN student_profiles sp ON sp.user_id = a.student_id
        WHERE a.job_id = ? AND j.company_id = ?
        ORDER BY a.applied_at DESC
    ");
    $stmt->execute([$jobId, $company['id']]);
}
jsonResponse(['applicants' => $stmt->fetchAll()]);
