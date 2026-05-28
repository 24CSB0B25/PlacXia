<?php
// Minimal PHP router for the Placxia dev server
// Run: php -S localhost:8080 router.php

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Strip query string, normalize
$uri = rtrim($uri, '/') ?: '/';

// Serve API PHP files
if (str_starts_with($uri, '/api/')) {
    $file = __DIR__ . $uri;
    if (file_exists($file) && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
        require $file;
        return true;
    }
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'API endpoint not found: ' . $uri]);
    return true;
}

// Serve static files (CSS, JS, images)
$staticFile = __DIR__ . $uri;
if (is_file($staticFile)) {
    return false; // Let PHP's built-in server handle it
}

// Serve HTML pages
$htmlCandidates = [
    __DIR__ . $uri . '.html',
    __DIR__ . $uri . '/index.html',
    __DIR__ . '/index.html',
];
foreach ($htmlCandidates as $candidate) {
    if (file_exists($candidate)) {
        $ext = pathinfo($candidate, PATHINFO_EXTENSION);
        $mimeTypes = ['html' => 'text/html', 'css' => 'text/css', 'js' => 'application/javascript'];
        $mime = $mimeTypes[$ext] ?? 'text/plain';
        header("Content-Type: $mime; charset=utf-8");
        readfile($candidate);
        return true;
    }
}

// 404
http_response_code(404);
echo '<h1>404 — Not Found</h1><p><a href="/">Back to Home</a></p>';
return true;
