<?php
require_once __DIR__ . '/../config.php';
$pageTitle = 'Upload Media — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$message = '';
$error   = '';
$csrf    = generateCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token.';
    } elseif (empty($_FILES['media_file']['tmp_name'])) {
        $error = 'Please select a file to upload.';
    } else {
        $file    = $_FILES['media_file'];
        $title   = trim($_POST['title'] ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $tags    = trim($_POST['tags'] ?? '');
        $type    = '';

        if (empty($title)) $error = 'Title is required.';

        if (!$error) {
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $videoExts = ['mp4', 'webm', 'ogg', 'mov'];
            $imageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (in_array($ext, $videoExts))      $type = 'video';
            elseif (in_array($ext, $imageExts))  $type = 'image';
            else $error = 'Invalid file type. Allowed: MP4, WEBM, JPG, PNG, WEBP, GIF.';
        }

        if (!$error && $file['size'] > MAX_FILE_SIZE) {
            $error = 'File too large. Max: ' . round(MAX_FILE_SIZE / 1048576) . 'MB.';
        }

        if (!$error) {
            // Create subdirectory
            $subDir = $type === 'video' ? 'videos/' : 'images/';
            $destDir = UPLOAD_DIR . $subDir;
            if (!is_dir($destDir)) mkdir($destDir, 0755, true);

            $fileName = uniqid('', true) . '.' . $ext;
            $destPath = $destDir . $fileName;
            $dbPath   = $subDir . $fileName;

            if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                $error = 'Failed to save file. Check directory permissions.';
            } else {
                // Handle thumbnail upload (optional)
                $thumbDbPath = null;
                if (!empty($_FILES['thumbnail']['tmp_name'])) {
                    $tFile = $_FILES['thumbnail'];
                    $tExt  = strtolower(pathinfo($tFile['name'], PATHINFO_EXTENSION));
                    if (in_array($tExt, ['jpg','jpeg','png','webp'])) {
                        $tName = 'thumb_' . uniqid() . '.' . $tExt;
                        $tDest = UPLOAD_DIR . 'thumbnails/' . $tName;
                        if (!is_dir(UPLOAD_DIR . 'thumbnails/')) mkdir(UPLOAD_DIR . 'thumbnails/', 0755, true);
                        if (move_uploaded_file($tFile['tmp_name'], $tDest)) {
                            $thumbDbPath = 'thumbnails/' . $tName;
                        }
                    }
                }

                // Auto-thumbnail for images
                if ($type === 'image' && !$thumbDbPath) {
                    $thumbDbPath = $dbPath; // Use the image itself as its thumbnail
                }

                $db = getDB();
                $stmt = $db->prepare(
                    "INSERT INTO media (type, title, description, tags, file_path, thumbnail, file_size, uploaded_by)
                     VALUES (?,?,?,?,?,?,?,?)"
                );
                $stmt->execute([
                    $type, $title, $desc, $tags, $dbPath, $thumbDbPath,
                    $file['size'], $currentUser['id']
                ]);
                $newId = $db->lastInsertId();
                $message = 'Upload successful!';
                header("Location: " . APP_URL . "/view.php?id=$newId&uploaded=1");
                exit;
            }
        }
    }
}
?>

<div class="page-header">
    <div>
        <h1>Upload Media</h1>
        <p>Add videos or images to the vault.</p>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-error">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div style="max-width:680px;">
    <form method="POST" enctype="multipart/form-data" id="uploadForm">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_FILE_SIZE ?>">

        <div class="card" style="margin-bottom:20px;">
            <div class="upload-zone" id="uploadZone">
                <input type="file" name="media_file" id="mediaFile" accept="video/mp4,video/webm,image/jpeg,image/png,image/webp,image/gif" required>
                <div class="upload-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
                </div>
                <div class="upload-text" id="uploadLabel">Drag & drop or click to choose file</div>
                <div class="upload-hint">MP4, WEBM, JPG, PNG, WEBP · Max <?= round(MAX_FILE_SIZE / 1048576) ?>MB</div>
            </div>
            <div class="progress-bar" id="progressBar">
                <div class="progress-fill" id="progressFill"></div>
            </div>
        </div>

        <div class="card">
            <div class="form-group">
                <label for="title">Title *</label>
                <input type="text" id="title" name="title" required
                       value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                       placeholder="Enter a descriptive title">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4"
                          placeholder="Optional description…"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="tags">Tags (comma-separated)</label>
                    <input type="text" id="tags" name="tags"
                           value="<?= htmlspecialchars($_POST['tags'] ?? '') ?>"
                           placeholder="nature, travel, 2024">
                </div>
                <div class="form-group">
                    <label for="thumbnail">Custom Thumbnail (optional)</label>
                    <input type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" id="submitBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
                Upload Media
            </button>
        </div>
    </form>
</div>

<script>
document.getElementById('mediaFile').addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        document.getElementById('uploadLabel').textContent = file.name + ' (' + Math.round(file.size / 1048576 * 10) / 10 + ' MB)';
        // Auto-fill title
        const titleEl = document.getElementById('title');
        if (!titleEl.value) {
            titleEl.value = file.name.replace(/\.[^/.]+$/, '').replace(/[-_]/g, ' ');
        }
    }
});

document.getElementById('uploadForm').addEventListener('submit', function() {
    document.getElementById('progressBar').style.display = 'block';
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('submitBtn').textContent = 'Uploading…';
    // Simulate progress (real progress needs XHR)
    let pct = 0;
    const fill = document.getElementById('progressFill');
    const interval = setInterval(() => {
        pct = Math.min(pct + Math.random() * 8, 90);
        fill.style.width = pct + '%';
    }, 300);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
