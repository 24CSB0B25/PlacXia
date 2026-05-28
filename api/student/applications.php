<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user = requireAuth('student');
$db   = getDB();

$stmt = $db->prepare("
    SELECT a.*, j.title AS job_title, j.job_type, j.salary_lpa, j.location,
           c.name AS company_name, c.logo_path,
           i.scheduled_at AS interview_at, i.venue AS interview_venue, i.mode AS interview_mode
    FROM applications a
    JOIN jobs j ON j.id = a.job_id
    JOIN companies c ON c.id = j.company_id
    LEFT JOIN interview_slots i ON i.application_id = a.id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
");
$stmt->execute([$user['id']]);
$applications = $stmt->fetchAll();

jsonResponse(['applications' => $applications]);
