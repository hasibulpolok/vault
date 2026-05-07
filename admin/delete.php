<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth/auth.php';
requireAdmin();

$id   = (int)($_GET['id'] ?? 0);
$csrf = $_GET['csrf'] ?? '';

if (!verifyCsrfToken($csrf)) {
    die('Invalid CSRF token.');
}

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM media WHERE id = ?");
$stmt->execute([$id]);
$media = $stmt->fetch();

if (!$media) {
    header('Location: ' . APP_URL . '/media.php?error=not_found');
    exit;
}

// Delete physical files
$filePath = UPLOAD_DIR . $media['file_path'];
if (file_exists($filePath)) @unlink($filePath);

if ($media['thumbnail'] && $media['thumbnail'] !== $media['file_path']) {
    $thumbPath = UPLOAD_DIR . $media['thumbnail'];
    if (file_exists($thumbPath)) @unlink($thumbPath);
}

// Delete DB record
$db->prepare("DELETE FROM media WHERE id = ?")->execute([$id]);

header('Location: ' . APP_URL . '/media.php?deleted=1');
exit;
