<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user   = requireAuth('officer');
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $db->query("
        SELECT i.*, j.title AS job_title, c.name AS company_name,
               u.name AS student_name, u.email AS student_email
        FROM interview_slots i
        JOIN jobs j ON j.id=i.job_id
        JOIN companies c ON c.id=j.company_id
        JOIN applications a ON a.id=i.application_id
        JOIN users u ON u.id=a.student_id
        ORDER BY i.scheduled_at ASC
    ");
    jsonResponse(['interviews' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $b     = getBody();
    $appId = (int)($b['application_id'] ?? 0);
    $dt    = $b['scheduled_at'] ?? '';
    if (!$appId || !$dt) jsonResponse(['error' => 'application_id and scheduled_at required'], 422);

    // Get job_id from application
    $appQ = $db->prepare("SELECT job_id, student_id FROM applications WHERE id=?");
    $appQ->execute([$appId]);
    $app = $appQ->fetch();
    if (!$app) jsonResponse(['error' => 'Application not found'], 404);

    $ins = $db->prepare("INSERT INTO interview_slots (job_id, application_id, scheduled_at, venue, mode, notes, created_by) VALUES (?,?,?,?,?,?,?)");
    $ins->execute([$app['job_id'], $appId, $dt, $b['venue']??'', $b['mode']??'offline', $b['notes']??'', $user['id']]);

    // Update application status
    $db->prepare("UPDATE applications SET status='interview_scheduled' WHERE id=?")->execute([$appId]);

    // Notify student
    $db->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)")
       ->execute([$app['student_id'], 'Interview Scheduled', "Your interview has been scheduled for " . $dt, '/dashboard/student.html']);

    jsonResponse(['message' => 'Interview scheduled'], 201);
}

jsonResponse(['error' => 'Method not allowed'], 405);
