<?php
require_once __DIR__ . '/../../config/session.php';
session_destroy();
jsonResponse(['message' => 'Logged out successfully']);
