<?php
/**
 * stream.php - Secure video streaming with byte-range support
 * Serves video via PHP only after verifying session
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth/auth.php';

requireLogin();

$id = (int)($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT * FROM media WHERE id = ? AND type = 'video'");
$stmt->execute([$id]);
$media = $stmt->fetch();

if (!$media) {
    http_response_code(404);
    die('Not found');
}

$filePath = UPLOAD_DIR . $media['file_path'];
if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404);
    die('File not found');
}

// Determine MIME type
$ext  = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$mime = match($ext) {
    'mp4'  => 'video/mp4',
    'webm' => 'video/webm',
    'ogg'  => 'video/ogg',
    default => 'application/octet-stream',
};

$fileSize = filesize($filePath);
$start    = 0;
$end      = $fileSize - 1;

// Byte-range support for video seeking
if (isset($_SERVER['HTTP_RANGE'])) {
    $range = $_SERVER['HTTP_RANGE'];
    if (preg_match('/bytes=(\d*)-(\d*)/', $range, $m)) {
        $start = $m[1] !== '' ? (int)$m[1] : 0;
        $end   = $m[2] !== '' ? (int)$m[2] : $fileSize - 1;
    }
    if ($start > $end || $start >= $fileSize || $end >= $fileSize) {
        http_response_code(416);
        header("Content-Range: bytes */$fileSize");
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$fileSize");
} else {
    http_response_code(200);
}

$length = $end - $start + 1;

header("Content-Type: $mime");
header("Content-Length: $length");
header("Accept-Ranges: bytes");
header("Cache-Control: private, no-store, no-cache");
header("X-Content-Type-Options: nosniff");
header("Content-Disposition: inline");
// Block hotlinking
header("X-Frame-Options: SAMEORIGIN");

// Stream the file
$fp = fopen($filePath, 'rb');
fseek($fp, $start);
$remaining = $length;
$chunkSize = 1024 * 64; // 64KB chunks

while (!feof($fp) && $remaining > 0) {
    $read = min($chunkSize, $remaining);
    echo fread($fp, $read);
    $remaining -= $read;
    flush();
}
fclose($fp);
