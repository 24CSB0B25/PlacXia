<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

$user   = requireAuth();
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $db->prepare("
        SELECT * FROM notifications
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$user['id']]);
    $notifications = $stmt->fetchAll();
    $unread = array_filter($notifications, fn($n) => !$n['is_read']);
    jsonResponse(['notifications' => $notifications, 'unread_count' => count($unread)]);
}

if ($method === 'POST') {
    // Mark as read
    $b = getBody();
    $ids = $b['ids'] ?? 'all';
    if ($ids === 'all') {
        $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$user['id']]);
    } else {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge(array_map('intval', $ids), [$user['id']]);
        $db->prepare("UPDATE notifications SET is_read=1 WHERE id IN ($placeholders) AND user_id=?")->execute($params);
    }
    jsonResponse(['message' => 'Marked as read']);
}

jsonResponse(['error' => 'Method not allowed'], 405);
