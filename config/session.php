<?php
// Placxia — Session + Response Helpers
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function requireAuth(?string $role = null): array {
    if (empty($_SESSION['user'])) {
        jsonResponse(['error' => 'Unauthorized'], 401);
    }
    $user = $_SESSION['user'];
    if ($role && $user['role'] !== $role) {
        jsonResponse(['error' => 'Forbidden'], 403);
    }
    return $user;
}

function getBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}
