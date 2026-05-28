<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user   = requireAuth('officer');
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $db->query("
        SELECT c.*, u.name AS owner_name, u.email AS owner_email,
               (SELECT COUNT(*) FROM jobs j WHERE j.company_id=c.id) AS job_count
        FROM companies c
        JOIN users u ON u.id=c.user_id
        ORDER BY c.created_at DESC
    ");
    jsonResponse(['companies' => $stmt->fetchAll()]);
}

if ($method === 'PATCH') {
    $b       = getBody();
    $compId  = (int)($b['company_id'] ?? 0);
    $action  = $b['action'] ?? '';
    if (!$compId || !in_array($action, ['approve','reject'])) {
        jsonResponse(['error' => 'company_id and action required'], 422);
    }
    $approved = ($action === 'approve') ? 1 : 0;
    $db->prepare("UPDATE companies SET approved=?, approved_by=?, approved_at=NOW() WHERE id=?")
       ->execute([$approved, $user['id'], $compId]);

    // Notify recruiter
    $comp = $db->prepare("SELECT user_id, name FROM companies WHERE id=?");
    $comp->execute([$compId]);
    $c = $comp->fetch();
    if ($c) {
        $db->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")
           ->execute([$c['user_id'], "Company Registration " . ucfirst($action) . "d", "Your company '{$c['name']}' has been {$action}d."]);
    }
    jsonResponse(['message' => "Company {$action}d"]);
}

jsonResponse(['error' => 'Method not allowed'], 405);
