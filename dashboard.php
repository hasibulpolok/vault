<?php
require_once __DIR__ . '/config.php';
$pageTitle = 'Dashboard — ' . APP_NAME;
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Stats
$stats = [];
$stats['users']  = $db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$stats['admins'] = $db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$stats['videos'] = $db->query("SELECT COUNT(*) FROM media WHERE type='video'")->fetchColumn();
$stats['images'] = $db->query("SELECT COUNT(*) FROM media WHERE type='image'")->fetchColumn();

// Recent uploads
$recent = $db->query(
    "SELECT m.*, u.name as uploader_name FROM media m
     JOIN users u ON u.id = m.uploaded_by
     ORDER BY m.created_at DESC LIMIT 8"
)->fetchAll();
?>

<div class="page-header">
    <div>
        <h1>Welcome back, <?= htmlspecialchars($currentUser['name']) ?> 👋</h1>
        <p>Here's what's happening in your vault today.</p>
    </div>
    <?php if ($isAdmin): ?>
    <a href="<?= APP_URL ?>/admin/upload.php" class="btn btn-primary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Upload Media
    </a>
    <?php endif; ?>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>
        </div>
        <div>
            <div class="stat-value"><?= number_format($stats['videos']) ?></div>
            <div class="stat-label">Videos</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
        </div>
        <div>
            <div class="stat-value"><?= number_format($stats['images']) ?></div>
            <div class="stat-label">Images</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </div>
        <div>
            <div class="stat-value"><?= number_format($stats['users']) ?></div>
            <div class="stat-label">Users</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <div>
            <div class="stat-value"><?= number_format($stats['videos'] + $stats['images']) ?></div>
            <div class="stat-label">Total Media</div>
        </div>
    </div>
</div>

<!-- Recent Uploads -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
    <h2 style="font-family:var(--font-display);font-size:20px;font-weight:700;">Recent Uploads</h2>
    <a href="<?= APP_URL ?>/media.php" class="btn btn-ghost btn-sm">View All</a>
</div>

<?php if (empty($recent)): ?>
<div class="empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
    <h3>No media yet</h3>
    <p>Upload some videos or images to get started.</p>
</div>
<?php else: ?>
<div class="media-grid">
    <?php foreach ($recent as $item): ?>
    <div class="media-card" onclick="window.location='<?= APP_URL ?>/view.php?id=<?= $item['id'] ?>'">
        <div class="media-thumb">
            <?php if ($item['thumbnail']): ?>
            <img src="<?= APP_URL ?>/file.php?id=<?= $item['id'] ?>&thumb=1" alt="" loading="lazy">
            <?php else: ?>
            <div class="media-thumb-placeholder">
                <?php if ($item['type'] === 'video'): ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>
                <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <span class="media-type-badge"><?= $item['type'] ?></span>
            <?php if ($item['type'] === 'video'): ?>
            <div class="media-play-overlay">
                <svg viewBox="0 0 24 24" fill="white"><polygon points="5,3 19,12 5,21"/></svg>
            </div>
            <?php endif; ?>
        </div>
        <div class="media-info">
            <div class="media-title"><?= htmlspecialchars($item['title']) ?></div>
            <div class="media-meta">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <?= date('M j, Y', strtotime($item['created_at'])) ?>
                <span>by <?= htmlspecialchars($item['uploader_name']) ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
