<?php
require_once __DIR__ . '/config.php';

$type = in_array($_GET['type'] ?? '', ['video', 'image']) ? $_GET['type'] : null;
$q    = trim($_GET['q'] ?? '');
$tag  = trim($_GET['tag'] ?? '');
$sort = in_array($_GET['sort'] ?? '', ['oldest', 'views']) ? $_GET['sort'] : 'newest';

$pageTitle = ($type ? ucfirst($type) . 's' : 'All Media') . ' — ' . APP_NAME;
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Build query
$where = ['1=1'];
$params = [];

if ($type) { $where[] = 'm.type = ?'; $params[] = $type; }
if ($q)    {
    $where[] = 'MATCH(m.title, m.description, m.tags) AGAINST(? IN BOOLEAN MODE)';
    $params[] = $q . '*';
}
if ($tag)  { $where[] = 'FIND_IN_SET(?, m.tags)'; $params[] = $tag; }

$orderBy = match($sort) {
    'oldest' => 'm.created_at ASC',
    'views'  => 'm.views DESC',
    default  => 'm.created_at DESC',
};

$sql = "SELECT m.*, u.name as uploader_name
        FROM media m JOIN users u ON u.id = m.uploaded_by
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $orderBy";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$isImagePage = ($type === 'image');
?>

<div class="page-header">
    <div>
        <h1><?= $type ? ucfirst($type) . 's' : 'All Media' ?></h1>
        <p><?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?><?= $q ? ' matching "' . htmlspecialchars($q) . '"' : '' ?></p>
    </div>
    <?php if ($isAdmin): ?>
    <a href="<?= APP_URL ?>/admin/upload.php" class="btn btn-primary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Upload
    </a>
    <?php endif; ?>
</div>

<!-- Filters -->
<div class="filter-bar">
    <div class="filter-tabs">
        <a href="?<?= $q ? 'q=' . urlencode($q) . '&' : '' ?>" class="filter-tab <?= !$type ? 'active' : '' ?>">All</a>
        <a href="?type=video<?= $q ? '&q=' . urlencode($q) : '' ?>" class="filter-tab <?= $type === 'video' ? 'active' : '' ?>">Videos</a>
        <a href="?type=image<?= $q ? '&q=' . urlencode($q) : '' ?>" class="filter-tab <?= $type === 'image' ? 'active' : '' ?>">Images</a>
    </div>
    <form method="GET" style="display:flex;gap:8px;margin-left:auto;">
        <?php if ($type): ?><input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>"><?php endif; ?>
        <input type="text" name="q" placeholder="Search…" value="<?= htmlspecialchars($q) ?>" style="width:200px;">
        <select name="sort" class="filter-select" onchange="this.form.submit()">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
            <option value="views"  <?= $sort === 'views'  ? 'selected' : '' ?>>Most Viewed</option>
        </select>
        <button type="submit" class="btn btn-ghost btn-sm">Go</button>
    </form>
</div>

<?php if (empty($items)): ?>
<div class="empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <h3>No media found</h3>
    <p><?= $q ? 'Try a different search term.' : 'Nothing has been uploaded yet.' ?></p>
</div>
<?php else: ?>

<?php if ($isImagePage): ?>
<!-- Image Gallery with Lightbox -->
<div class="media-grid" id="image-grid">
    <?php foreach ($items as $item): ?>
    <div class="media-card">
        <div class="media-thumb" style="cursor:zoom-in;">
            <img src="<?= APP_URL ?>/file.php?id=<?= $item['id'] ?>&thumb=1"
                 data-lightbox="<?= APP_URL ?>/file.php?id=<?= $item['id'] ?>"
                 data-title="<?= htmlspecialchars($item['title']) ?>"
                 alt="<?= htmlspecialchars($item['title']) ?>"
                 loading="lazy"
                 class="no-select"
                 draggable="false">
        </div>
        <div class="media-info">
            <div class="media-title"><?= htmlspecialchars($item['title']) ?></div>
            <div class="media-meta">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <?= date('M j, Y', strtotime($item['created_at'])) ?>
            </div>
        </div>
        <?php if ($isAdmin): ?>
        <div class="media-actions">
            <a href="<?= APP_URL ?>/view.php?id=<?= $item['id'] ?>" class="btn btn-ghost btn-sm">View</a>
            <a href="<?= APP_URL ?>/admin/delete.php?id=<?= $item['id'] ?>&csrf=<?= generateCsrfToken() ?>"
               class="btn btn-danger btn-sm"
               data-confirm="Delete '<?= htmlspecialchars($item['title']) ?>'? This cannot be undone.">Delete</a>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<!-- Lightbox -->
<div id="lightbox">
    <button class="lb-close" aria-label="Close">✕</button>
    <button class="lb-nav lb-prev" aria-label="Previous">‹</button>
    <img id="lb-img" src="" alt="" class="no-select" draggable="false">
    <button class="lb-nav lb-next" aria-label="Next">›</button>
    <div class="lb-caption" id="lb-caption"></div>
</div>

<?php else: ?>
<!-- Video/All Grid -->
<div class="media-grid">
    <?php foreach ($items as $item): ?>
    <div class="media-card" onclick="window.location='<?= APP_URL ?>/view.php?id=<?= $item['id'] ?>'">
        <div class="media-thumb">
            <?php if ($item['thumbnail']): ?>
            <img src="<?= APP_URL ?>/file.php?id=<?= $item['id'] ?>&thumb=1"
                 alt="" loading="lazy" class="no-select" draggable="false">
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
                <span class="badge badge-<?= $item['type'] ?>"><?= $item['type'] ?></span>
                <?= date('M j, Y', strtotime($item['created_at'])) ?>
                · <?= number_format($item['views']) ?> views
            </div>
        </div>
        <?php if ($isAdmin): ?>
        <div class="media-actions" onclick="event.stopPropagation()">
            <a href="<?= APP_URL ?>/admin/delete.php?id=<?= $item['id'] ?>&csrf=<?= generateCsrfToken() ?>"
               class="btn btn-danger btn-sm"
               data-confirm="Delete '<?= htmlspecialchars($item['title']) ?>'?">Delete</a>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
