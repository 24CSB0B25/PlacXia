<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

$user = requireAuth('student');
$db   = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $db->prepare("
        SELECT sp.*, u.name, u.email
        FROM student_profiles sp
        JOIN users u ON u.id = sp.user_id
        WHERE sp.user_id = ?
    ");
    $stmt->execute([$user['id']]);
    $profile = $stmt->fetch();
    jsonResponse(['profile' => $profile]);
}

if ($method === 'POST' || $method === 'PUT') {
    $body = getBody();
    $fields = ['branch','semester','cgpa','gender','phone','linkedin_url','github_url','skills','roll_number'];
    $set = []; $params = [];
    foreach ($fields as $f) {
        if (isset($body[$f])) {
            $set[]    = "$f = ?";
            $params[] = $body[$f];
        }
    }
    // Also update name
    if (isset($body['name'])) {
        $upd = $db->prepare("UPDATE users SET name = ? WHERE id = ?");
        $upd->execute([$body['name'], $user['id']]);
        $_SESSION['user']['name'] = $body['name'];
    }
    if ($set) {
        $params[] = $user['id'];
        $db->prepare("UPDATE student_profiles SET " . implode(', ', $set) . " WHERE user_id = ?")->execute($params);
    }
    jsonResponse(['message' => 'Profile updated']);
}

jsonResponse(['error' => 'Method not allowed'], 405);
