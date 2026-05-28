<?php
require_once __DIR__ . '/../../config/session.php';
if (empty($_SESSION['user'])) {
    jsonResponse(['error' => 'Not authenticated'], 401);
}
jsonResponse(['user' => $_SESSION['user']]);
