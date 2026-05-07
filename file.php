<?php
/**
 * file.php - Secure image/thumbnail serving
 * Never exposes /uploads/ directory directly
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth/auth.php';

requireLogin();

$id    = (int)($_GET['id'] ?? 0);
$thumb = isset($_GET['thumb']);

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM media WHERE id = ?");
$stmt->execute([$id]);
$media = $stmt->fetch();

if (!$media) {
    http_response_code(404);
    die('Not found');
}

// Choose file path
if ($thumb && $media['thumbnail']) {
    $filePath = UPLOAD_DIR . $media['thumbnail'];
} elseif ($media['type'] === 'image') {
    $filePath = UPLOAD_DIR . $media['file_path'];
} elseif ($thumb && $media['type'] === 'video') {
    // Return placeholder for video without thumbnail
    http_response_code(404);
    die('No thumbnail');
} else {
    http_response_code(403);
    die('Forbidden');
}

if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404);
    die('File not found');
}

// Resolve real path and ensure it's within uploads dir
$realPath    = realpath($filePath);
$uploadsReal = realpath(UPLOAD_DIR);
if (!$realPath || !str_starts_with($realPath, $uploadsReal)) {
    http_response_code(403);
    die('Access denied');
}

$ext  = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));
$mime = match($ext) {
    'jpg', 'jpeg' => 'image/jpeg',
    'png'         => 'image/png',
    'webp'        => 'image/webp',
    'gif'         => 'image/gif',
    default       => 'application/octet-stream',
};

$size = filesize($realPath);
header("Content-Type: $mime");
header("Content-Length: $size");
header("Cache-Control: private, max-age=3600");
header("X-Content-Type-Options: nosniff");
header("Content-Disposition: inline");
header("X-Frame-Options: SAMEORIGIN");

readfile($realPath);
