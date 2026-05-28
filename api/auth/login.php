<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$body = getBody();
$email    = trim($body['email']    ?? '');
$password = trim($body['password'] ?? '');

if (!$email || !$password) jsonResponse(['error' => 'Email and password are required'], 422);

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    jsonResponse(['error' => 'Invalid email or password'], 401);
}

$_SESSION['user'] = [
    'id'   => $user['id'],
    'name' => $user['name'],
    'email'=> $user['email'],
    'role' => $user['role'],
];

jsonResponse(['message' => 'Login successful', 'user' => $_SESSION['user']]);
