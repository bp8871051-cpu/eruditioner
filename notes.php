<?php
require_once __DIR__ . '/includes/helpers.php';
$pageTitle = 'Study Notes Library';
require_once __DIR__ . '/includes/header.php';

$subjects = get_active_subjects();
$filterSubject = trim($_GET['subject'] ?? 'all');
$openSlug = trim($_GET['open'] ?? '');
$user = current_user();

// If user directly navigated to ?open=slug while NOT logged in, redirect to login gate
if ($openSlug !== '' && !$user) {
    set_flash('info', 'Please sign in or create a free account to open Study Notes.');
    header('Location: ' . url_for('login.php?next=' . urlencode($_SERVER['REQUEST_URI'])));
    exit;
}

$openedNote = null;
if ($openSlug !== '' && $user) {
    $openedNote = db_fetch_one(
        "SELECT n.*, s.name AS subject_name, s.icon AS subject_icon
         FROM study_notes n LEFT JOIN subjects s ON n.subject_id = s.id
         WHERE n.slug = ? AND n.is_published = 1",
        [$openSlug]
    );
}

$where = ['n.is_published = 1'];
$params = [];
if ($filterSubject !== 'all' && $filterSubject !== '') {
    $where[] = 's.slug = ?';
    $params[] = $filterSubject;
}

$notes = db_fetch_all(
    "SELECT n.*, s.name AS subject_name, s.slug AS subject_slug, s.icon AS subject_icon
     FROM study_notes n LEFT JOIN subjects s ON n.subject_id = s.id
     WHERE " . implode(' AND ', $where) . " ORDER BY n.created_at DESC",
    $params
);
?>

<section class="hero" style="padding:46px 0;">
    <div class="container">
        <div class="pill-badge">📝 Curated Revision Library</div>
        <h1 style="margin:0 0 10px;">Study Notes</h1>
        <p class="hero-lead" style="margin-bottom:0;">
            Browse all available Study Notes below. Opening any complete note sheet requires a free student login.
        </p>
    </div>
</section>

<div class="container section">
    <?php if ($openedNote): ?>
        <div class="card" style="padding:30px;margin-bottom:36px;border-color:var(--primary);" data-reveal>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
                <span class="chip chip-success">🔓 Unlocked Study Note • <?= e(($openedNote['subject_icon'] ?? '📝') . ' ' . ($openedNote['subject_name'] ?? 'General')) ?></span>
                <a href="<?= e(url_for('notes.php')) ?>" class="btn btn-outline btn-sm">← Close Reader</a>
            </div>
            <h2 style="margin-top:0;"><?= e($openedNote['title']) ?></h2>
            <div class="article-prose">
                <?= safe_post_html($openedNote['full_content']) ?>
            </div>
            <?php if (!empty($openedNote['file_path'])): ?>
                <div style="margin-top:24px;padding-top:18px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                    <div>
                        <strong>📎 Attached Study Note File:</strong>
                        <span><?= e($openedNote['file_name']) ?> (<?= e($openedNote['file_type']) ?>)</span>
                    </div>
                    <a href="<?= e(url_for('download.php?note_id=' . (int)$openedNote['id'])) ?>" class="btn btn-primary btn-sm">⬇ Download Note File</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="filter-bar">
        <a href="<?= e(url_for('notes.php?subject=all')) ?>" class="filter-pill <?= $filterSubject === 'all' ? 'active' : '' ?>">All Notes</a>
        <?php foreach ($subjects as $sub): ?>
            <a href="<?= e(url_for('notes.php?subject=' . urlencode($sub['slug']))) ?>" class="filter-pill <?= $filterSubject === $sub['slug'] ? 'active' : '' ?>">
                <?= e($sub['icon'] . ' ' . $sub['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($notes)): ?>
        <div class="alert alert-info">No study notes published for this subject yet.</div>
    <?php else: ?>
        <div class="grid grid-2">
            <?php foreach ($notes as $note): ?>
                <div class="card" data-reveal>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <span class="chip"><?= e(($note['subject_icon'] ?? '📝') . ' ' . ($note['subject_name'] ?? 'General')) ?></span>
                        <span class="chip <?= $user ? 'chip-success' : 'chip-warn' ?>">
                            <?= $user ? '🔓 Ready to Open' : '🔒 Login Required' ?>
                        </span>
                    </div>
                    <h3 style="margin:0 0 8px;"><?= e($note['title']) ?></h3>
                    <p style="color:var(--text-muted);font-size:0.93rem;flex:1;margin:0 0 16px;">
                        <?= e($note['preview_text']) ?>
                    </p>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
                        <a href="<?= e(url_for('notes.php?open=' . urlencode($note['slug']))) ?>"
                           data-requires-login
                           class="btn btn-primary btn-sm">
                            <?= $user ? 'Open Full Note →' : 'Login to Open Note 🔒' ?>
                        </a>
                        <span style="font-size:0.8rem;color:var(--text-muted);"><?= date('M j, Y', strtotime($note['created_at'])) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
