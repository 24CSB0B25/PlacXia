<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user = requireAuth('recruiter');
$db   = getDB();
if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') jsonResponse(['error' => 'Method not allowed'], 405);

$companyStmt = $db->prepare("SELECT id FROM companies WHERE user_id = ?");
$companyStmt->execute([$user['id']]);
$company = $companyStmt->fetch();
if (!$company) jsonResponse(['error' => 'Company not found'], 404);

$b      = getBody();
$appId  = (int)($b['application_id'] ?? 0);
$status = $b['status'] ?? '';
$allowed = ['shortlisted','offered','rejected','interview_scheduled'];

if (!$appId || !in_array($status, $allowed)) {
    jsonResponse(['error' => 'application_id and valid status required'], 422);
}

// Verify the application belongs to this company
$check = $db->prepare("
    SELECT a.id, a.student_id, j.title, u.name AS student_name
    FROM applications a
    JOIN jobs j ON j.id = a.job_id
    JOIN users u ON u.id = a.student_id
    WHERE a.id = ? AND j.company_id = ?
");
$check->execute([$appId, $company['id']]);
$app = $check->fetch();
if (!$app) jsonResponse(['error' => 'Application not found'], 404);

$upd = $db->prepare("UPDATE applications SET status = ? WHERE id = ?");
$upd->execute([$status, $appId]);

// Update placement status if offered
if ($status === 'offered') {
    $db->prepare("UPDATE student_profiles SET placement_status='placed' WHERE user_id=?")->execute([$app['student_id']]);
}

// Notify student
$statusLabel = ucfirst(str_replace('_', ' ', $status));
$notif = $db->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)");
$notif->execute([
    $app['student_id'],
    "Application Update: {$statusLabel}",
    "Your application for {$app['title']} has been updated to: {$statusLabel}",
    '/dashboard/student.html'
]);

jsonResponse(['message' => "Application status updated to {$status}"]);
