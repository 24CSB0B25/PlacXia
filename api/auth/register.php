<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$body     = getBody();
$name     = trim($body['name']     ?? '');
$email    = trim($body['email']    ?? '');
$password = trim($body['password'] ?? '');
$role     = $body['role'] ?? 'student';

if (!$name || !$email || !$password) jsonResponse(['error' => 'All fields required'], 422);
if (!in_array($role, ['student','recruiter'])) jsonResponse(['error' => 'Invalid role'], 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(['error' => 'Invalid email'], 422);
if (strlen($password) < 6) jsonResponse(['error' => 'Password must be at least 6 characters'], 422);

$db = getDB();

// Check for duplicate
$chk = $db->prepare("SELECT id FROM users WHERE email = ?");
$chk->execute([$email]);
if ($chk->fetch()) jsonResponse(['error' => 'Email already registered'], 409);

$hash = password_hash($password, PASSWORD_BCRYPT);
$ins  = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
$ins->execute([$name, $email, $hash, $role]);
$userId = (int) $db->lastInsertId();

if ($role === 'student') {
    $branch  = $body['branch']  ?? 'CSE';
    $cgpa    = $body['cgpa']    ?? 0.0;
    $phone   = $body['phone']   ?? '';
    $roll    = $body['roll_number'] ?? '';
    $sp = $db->prepare("INSERT INTO student_profiles (user_id, branch, cgpa, phone, roll_number) VALUES (?,?,?,?,?)");
    $sp->execute([$userId, $branch, $cgpa, $phone, $roll]);
} elseif ($role === 'recruiter') {
    $companyName = $body['company_name'] ?? $name . "'s Company";
    $website     = $body['website']      ?? '';
    $industry    = $body['industry']     ?? '';
    $cp = $db->prepare("INSERT INTO companies (user_id, name, website, industry) VALUES (?,?,?,?)");
    $cp->execute([$userId, $companyName, $website, $industry]);
}

$_SESSION['user'] = ['id' => $userId, 'name' => $name, 'email' => $email, 'role' => $role];
jsonResponse(['message' => 'Registration successful', 'user' => $_SESSION['user']], 201);
