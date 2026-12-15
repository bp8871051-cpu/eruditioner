<?php
require_once __DIR__ . '/includes/helpers.php';
$pageTitle = 'Blog — All Subject Tutorials & Information Updates';
require_once __DIR__ . '/includes/header.php';

$subjects = get_active_subjects();
$filterSubject = trim($_GET['subject'] ?? 'all');
$search = trim($_GET['q'] ?? '');

$where = ["p.status = 'published'"];
$params = [];

if ($filterSubject === 'general') {
    $where[] = 'p.subject_id IS NULL';
} elseif ($filterSubject !== 'all' && $filterSubject !== '') {
    $where[] = 's.slug = ?';
    $params[] = $filterSubject;
}

if ($search !== '') {
    $where[] = '(p.title LIKE ? OR p.excerpt LIKE ? OR p.content LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT p.*, s.name AS subject_name, s.slug AS subject_slug, s.icon AS subject_icon
        FROM posts p LEFT JOIN subjects s ON p.subject_id = s.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.created_at DESC";
$posts = db_fetch_all($sql, $params);
?>

<section class="hero" style="padding:46px 0;">
    <div class="container">
        <div class="pill-badge">📰 Unified Educational Blog</div>
        <h1 style="margin:0 0 10px;">All Tutorials, Insights &amp; Announcements</h1>
        <p class="hero-lead" style="margin-bottom:20px;">
            Every subject post is automatically published here alongside general tech guides, exam strategies, and platform updates.
        </p>

        <form method="get" style="display:flex;gap:10px;max-width:540px;">
            <input type="hidden" name="subject" value="<?= e($filterSubject) ?>">
            <input type="text" name="q" class="form-control" placeholder="Search Java, Python, ML, Maths, or general posts..." value="<?= e($search) ?>">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>
</section>

<div class="container section">
    <div class="filter-bar">
        <a href="<?= e(url_for('blog.php?subject=all')) ?>" class="filter-pill <?= $filterSubject === 'all' ? 'active' : '' ?>">All Posts</a>
        <?php foreach ($subjects as $sub): ?>
            <a href="<?= e(url_for('blog.php?subject=' . urlencode($sub['slug']))) ?>" class="filter-pill <?= $filterSubject === $sub['slug'] ? 'active' : '' ?>">
                <?= e($sub['icon'] . ' ' . $sub['name']) ?>
            </a>
        <?php endforeach; ?>
        <a href="<?= e(url_for('blog.php?subject=general')) ?>" class="filter-pill <?= $filterSubject === 'general' ? 'active' : '' ?>">📰 General Info</a>
    </div>

    <?php if (empty($posts)): ?>
        <div class="card">
            <h3>No posts matched your filter</h3>
            <p style="color:var(--text-muted);">Try clearing your search or selecting "All Posts".</p>
        </div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php foreach ($posts as $post): ?>
                <article class="card" data-reveal>
                    <?php if (!empty($post['youtube_id'])): ?>
                        <div style="border-radius:12px;overflow:hidden;margin-bottom:14px;aspect-ratio:16/9;position:relative;background:#020617;">
                            <img src="https://img.youtube.com/vi/<?= e($post['youtube_id']) ?>/hqdefault.jpg" alt="<?= e($post['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
                            <span style="position:absolute;bottom:8px;right:8px;background:rgba(0,0,0,0.75);color:#fff;font-size:0.75rem;padding:3px 8px;border-radius:6px;">▶ Video + Notes</span>
                        </div>
                    <?php elseif (!empty($post['cover_image'])): ?>
                        <img src="<?= e(url_for('storage/uploads/posts/' . $post['cover_image'])) ?>" alt="<?= e($post['title']) ?>" style="border-radius:12px;margin-bottom:14px;aspect-ratio:16/9;object-fit:cover;">
                    <?php endif; ?>

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <span class="chip"><?= e(($post['subject_icon'] ?? '📰') . ' ' . ($post['subject_name'] ?? $post['category_label'])) ?></span>
                        <span style="font-size:0.8rem;color:var(--text-muted);"><?= (int)$post['views'] ?> views</span>
                    </div>

                    <h3 style="margin:0 0 8px;font-size:1.12rem;">
                        <a href="<?= e(url_for('post.php?slug=' . urlencode($post['slug']))) ?>" style="color:inherit;"><?= e($post['title']) ?></a>
                    </h3>
                    <p style="color:var(--text-muted);font-size:0.92rem;flex:1;margin:0 0 14px;"><?= e($post['excerpt']) ?></p>

                    <a href="<?= e(url_for('post.php?slug=' . urlencode($post['slug']))) ?>" class="btn btn-primary btn-sm">Read Full Article →</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
