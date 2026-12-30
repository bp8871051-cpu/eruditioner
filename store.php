<?php
require_once __DIR__ . '/includes/helpers.php';
$pageTitle = 'Study Materials Store';
require_once __DIR__ . '/includes/header.php';

$subjects = get_active_subjects();
$filterSubject = trim($_GET['subject'] ?? 'all');
$filterType = trim($_GET['type'] ?? 'all');

$where = ['m.is_active = 1'];
$params = [];
if ($filterSubject !== 'all' && $filterSubject !== '') {
    $where[] = 's.slug = ?';
    $params[] = $filterSubject;
}
if ($filterType === 'free') {
    $where[] = 'm.is_paid = 0';
} elseif ($filterType === 'paid') {
    $where[] = 'm.is_paid = 1';
}

$materials = db_fetch_all(
    "SELECT m.*, s.name AS subject_name, s.icon AS subject_icon
     FROM study_materials m LEFT JOIN subjects s ON m.subject_id = s.id
     WHERE " . implode(' AND ', $where) . " ORDER BY m.is_paid DESC, m.id DESC",
    $params
);
$user = current_user();
?>

<section class="hero" style="padding:46px 0;">
    <div class="container">
        <div class="pill-badge">🛍 Study Materials &amp; E-Books</div>
        <h1 style="margin:0 0 10px;">Downloadable Study Materials</h1>
        <p class="hero-lead" style="margin-bottom:0;">
            Grab free revision workbooks or add premium interview &amp; formula packs to your cart for instant checkout and lifetime access.
        </p>
    </div>
</section>

<div class="container section">
    <div class="filter-bar">
        <a href="<?= e(url_for('store.php?subject=all&type=' . urlencode($filterType))) ?>" class="filter-pill <?= $filterSubject === 'all' ? 'active' : '' ?>">All Subjects</a>
        <?php foreach ($subjects as $sub): ?>
            <a href="<?= e(url_for('store.php?subject=' . urlencode($sub['slug']) . '&type=' . urlencode($filterType))) ?>" class="filter-pill <?= $filterSubject === $sub['slug'] ? 'active' : '' ?>">
                <?= e($sub['icon'] . ' ' . $sub['name']) ?>
            </a>
        <?php endforeach; ?>
        <span style="margin-left:auto;display:flex;gap:8px;">
            <a href="<?= e(url_for('store.php?subject=' . urlencode($filterSubject) . '&type=all')) ?>" class="filter-pill <?= $filterType === 'all' ? 'active' : '' ?>">All</a>
            <a href="<?= e(url_for('store.php?subject=' . urlencode($filterSubject) . '&type=free')) ?>" class="filter-pill <?= $filterType === 'free' ? 'active' : '' ?>">Free</a>
            <a href="<?= e(url_for('store.php?subject=' . urlencode($filterSubject) . '&type=paid')) ?>" class="filter-pill <?= $filterType === 'paid' ? 'active' : '' ?>">Premium</a>
        </span>
    </div>

    <?php if (empty($materials)): ?>
        <div class="alert alert-info">No study materials found matching your filter.</div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php foreach ($materials as $mat): ?>
                <div class="card" data-reveal>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <span class="chip"><?= e(($mat['subject_icon'] ?? '📘') . ' ' . ($mat['subject_name'] ?? 'General')) ?></span>
                        <?php if (!empty($mat['preview_badge'])): ?>
                            <span class="chip chip-warn"><?= e($mat['preview_badge']) ?></span>
                        <?php endif; ?>
                    </div>
                    <h3 style="margin:0 0 8px;"><?= e($mat['title']) ?></h3>
                    <p style="color:var(--text-muted);font-size:0.92rem;flex:1;margin:0 0 14px;"><?= e($mat['description']) ?></p>

                    <div style="display:flex;justify-content:space-between;align-items:center;padding-top:12px;border-top:1px solid var(--border);">
                        <strong style="font-size:1.15rem;color:var(--primary);">
                            <?= $mat['is_paid'] ? CURRENCY_SYMBOL . number_format((float)$mat['price'], 2) : 'FREE' ?>
                        </strong>
                        <?php if ($mat['is_paid']): ?>
                            <?php if ($user && has_purchased_material((int)$user['id'], (int)$mat['id'])): ?>
                                <a href="<?= e(url_for('download.php?material_id=' . (int)$mat['id'])) ?>" class="btn btn-success btn-sm">⬇ Download Owned</a>
                            <?php else: ?>
                                <button type="button" class="btn btn-primary btn-sm" onclick="eruditionerAddToCart(<?= (int)$mat['id'] ?>, this)">
                                    🛒 Add to Cart
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?= e(url_for('download.php?material_id=' . (int)$mat['id'])) ?>" class="btn btn-success btn-sm">⬇ Free Download</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
