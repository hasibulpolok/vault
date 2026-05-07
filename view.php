<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare("SELECT m.*, u.name as uploader_name, u.email as uploader_email
                       FROM media m JOIN users u ON u.id = m.uploaded_by WHERE m.id = ?");
$stmt->execute([$id]);
$media = $stmt->fetch();

if (!$media) {
    http_response_code(404);
    die('<p style="color:white;text-align:center;padding:4rem;">Media not found.</p>');
}

// Increment views
$db->prepare("UPDATE media SET views = views + 1 WHERE id = ?")->execute([$id]);

// Log access
$currentUser = getCurrentUser();
$db->prepare("INSERT INTO access_logs (user_id, media_id, ip_address, user_agent) VALUES (?,?,?,?)")
   ->execute([$currentUser['id'], $id, $_SERVER['REMOTE_ADDR'], substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500)]);

$pageTitle = htmlspecialchars($media['title']) . ' — ' . APP_NAME;
$extraJs = 'player';
require_once __DIR__ . '/includes/header.php';

// Tags array
$tags = array_filter(array_map('trim', explode(',', $media['tags'] ?? '')));
?>

<div class="player-wrap" data-watermark="<?= htmlspecialchars($currentUser['email']) ?>">
    <div class="page-header" style="margin-bottom:20px;">
        <div>
            <div style="margin-bottom:8px;">
                <a href="<?= APP_URL ?>/media.php?type=<?= $media['type'] ?>" class="btn btn-ghost btn-sm">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><polyline points="15 18 9 12 15 6"/></svg>
                    Back
                </a>
            </div>
            <h1 style="font-size:22px;"><?= htmlspecialchars($media['title']) ?></h1>
        </div>
        <?php if ($isAdmin): ?>
        <a href="<?= APP_URL ?>/admin/delete.php?id=<?= $id ?>&csrf=<?= generateCsrfToken() ?>"
           class="btn btn-danger btn-sm"
           data-confirm="Delete this media? This cannot be undone.">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6m4-6v6"/></svg>
            Delete
        </a>
        <?php endif; ?>
    </div>

    <?php if ($media['type'] === 'video'): ?>
    <!-- VIDEO PLAYER -->
    <div class="video-container" id="videoContainer">
        <video id="mainVideo"
               preload="metadata"
               controlslist="nodownload noremoteplayback"
               disablepictureinpicture
               playsinline>
            <source src="<?= APP_URL ?>/stream.php?id=<?= $id ?>" type="video/mp4">
            Your browser does not support HTML5 video.
        </video>

        <div class="video-controls">
            <div class="seek-bar" id="seekBar">
                <div class="seek-bar-fill" id="seekFill"></div>
                <div class="seek-bar-thumb" id="seekThumb"></div>
            </div>
            <div class="controls-row">
                <button class="ctrl-btn" data-play title="Play/Pause">
                    <svg viewBox="0 0 24 24" fill="white" width="20" height="20"><polygon points="5,3 19,12 5,21"/></svg>
                </button>
                <div class="volume-wrap">
                    <button class="ctrl-btn" data-mute title="Mute">
                        <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" width="18" height="18"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>
                    </button>
                    <input type="range" class="volume-slider" min="0" max="100" value="100">
                </div>
                <div class="time-display">0:00 / 0:00</div>
                <button class="ctrl-btn" data-fullscreen title="Fullscreen" style="margin-left:8px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" width="18" height="18"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                </button>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const video = document.getElementById('mainVideo');
        const container = document.getElementById('videoContainer');
        initVideoPlayer(video, container);
    });
    </script>

    <?php else: ?>
    <!-- IMAGE VIEWER -->
    <div class="card" style="padding:0;overflow:hidden;text-align:center;background:#000;">
        <img src="<?= APP_URL ?>/file.php?id=<?= $id ?>"
             alt="<?= htmlspecialchars($media['title']) ?>"
             class="no-select"
             draggable="false"
             style="max-width:100%;max-height:75vh;object-fit:contain;display:block;margin:0 auto;">
    </div>
    <?php endif; ?>

    <!-- Media Info -->
    <div class="card mt-3">
        <div style="display:flex;gap:24px;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;">
                <?php if ($media['description']): ?>
                <p style="color:var(--text-secondary);line-height:1.7;margin-bottom:16px;"><?= nl2br(htmlspecialchars($media['description'])) ?></p>
                <?php endif; ?>
                <?php if ($tags): ?>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <?php foreach ($tags as $tag): ?>
                    <a href="<?= APP_URL ?>/media.php?tag=<?= urlencode($tag) ?>"
                       style="background:var(--bg-elevated);border:1px solid var(--border);padding:3px 10px;border-radius:99px;font-size:12px;color:var(--text-secondary);">
                        #<?= htmlspecialchars($tag) ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div style="font-size:13px;color:var(--text-muted);min-width:160px;">
                <div style="margin-bottom:8px;"><strong style="color:var(--text-secondary);">Uploaded by</strong><br><?= htmlspecialchars($media['uploader_name']) ?></div>
                <div style="margin-bottom:8px;"><strong style="color:var(--text-secondary);">Date</strong><br><?= date('F j, Y \a\t g:i A', strtotime($media['created_at'])) ?></div>
                <div style="margin-bottom:8px;"><strong style="color:var(--text-secondary);">Views</strong><br><?= number_format($media['views']) ?></div>
                <?php if ($media['file_size']): ?>
                <div><strong style="color:var(--text-secondary);">Size</strong><br><?= round($media['file_size'] / 1048576, 1) ?> MB</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
