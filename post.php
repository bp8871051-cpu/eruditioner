<?php
require_once __DIR__ . '/includes/helpers.php';

$slug = trim($_GET['slug'] ?? '');
$post = db_fetch_one(
    "SELECT p.*, s.name AS subject_name, s.slug AS subject_slug, s.icon AS subject_icon
     FROM posts p LEFT JOIN subjects s ON p.subject_id = s.id
     WHERE p.slug = ? AND p.status = 'published'",
    [$slug]
);

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Post Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container section"><div class="card"><h2>Article Not Found</h2><a class="btn btn-primary" href="' . e(url_for('blog.php')) . '">Back to Blog</a></div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

db_execute('UPDATE posts SET views = views + 1 WHERE id = ?', [$post['id']]);
$attachments = db_fetch_all('SELECT * FROM post_attachments WHERE post_id = ? ORDER BY id ASC', [$post['id']]);

// Fetch sibling posts for Programiz-style Left Sidebar & Previous/Next Lesson Navigation
if (!empty($post['subject_id'])) {
    $sidebarPosts = db_fetch_all(
        "SELECT id, title, slug FROM posts WHERE subject_id = ? AND status = 'published' ORDER BY id ASC",
        [$post['subject_id']]
    );
} else {
    $sidebarPosts = db_fetch_all(
        "SELECT id, title, slug FROM posts WHERE subject_id IS NULL AND status = 'published' ORDER BY id ASC"
    );
}

$prevPost = null;
$nextPost = null;
foreach ($sidebarPosts as $idx => $sp) {
    if ((int)$sp['id'] === (int)$post['id']) {
        $prevPost = $sidebarPosts[$idx - 1] ?? null;
        $nextPost = $sidebarPosts[$idx + 1] ?? null;
        break;
    }
}

$pageTitle = $post['title'];
$metaDescription = $post['excerpt'] ?: substr(strip_tags($post['content']), 0, 155);
require_once __DIR__ . '/includes/header.php';

$adminAvatar = trim(setting('admin_avatar', ''));
$avatarUrl = $adminAvatar !== '' ? url_for('storage/uploads/avatars/' . $adminAvatar) : url_for('assets/img/default-avatar.svg');
?>

<div class="reading-progress" id="reading-progress"></div>

<div class="container section" style="padding-top:34px;">
    <div class="lesson-layout">
        <!-- Programiz-Style Sticky Left Sidebar -->
        <aside class="lesson-sidebar">
            <div class="lesson-sidebar-title">
                <?= !empty($post['subject_name']) ? e($post['subject_icon'] . ' ' . $post['subject_name'] . ' Topics') : '📰 Blog Tutorials' ?>
            </div>
            <ul class="lesson-nav-list">
                <?php foreach ($sidebarPosts as $sp): ?>
                    <li>
                        <a href="<?= e(url_for('post.php?slug=' . urlencode($sp['slug']))) ?>"
                           class="lesson-nav-link <?= ((int)$sp['id'] === (int)$post['id']) ? 'active' : '' ?>">
                            <?= e($sp['title']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="lesson-sidebar-title">Lesson Sections</div>
            <ul class="lesson-nav-list" style="margin-bottom:14px;">
                <li><a href="#section-explanation" class="lesson-nav-link">1. Topic Explanation</a></li>
                <?php if (!empty($post['youtube_id'])): ?>
                    <li><a href="#section-video" class="lesson-nav-link">2. Video Lecture</a></li>
                <?php endif; ?>
                <?php if (!empty($attachments)): ?>
                    <li><a href="#section-files" class="lesson-nav-link">3. PDF / Word / PPT Files</a></li>
                <?php endif; ?>
                <li><a href="#section-author" class="lesson-nav-link">4. Author Details</a></li>
            </ul>

            <?php if (!empty($post['subject_slug'])): ?>
                <div style="display:flex;flex-direction:column;gap:8px;padding-top:12px;border-top:1px solid var(--border);">
                    <a href="<?= e(url_for('exams.php?subject=' . urlencode($post['subject_slug']))) ?>" class="btn btn-primary btn-sm">Take <?= e($post['subject_name']) ?> Exam →</a>
                    <a href="<?= e(url_for('notes.php?subject=' . urlencode($post['subject_slug']))) ?>" class="btn btn-outline btn-sm">Study Notes 🔒</a>
                </div>
            <?php endif; ?>
        </aside>

        <!-- Main Clean White Paper Lesson Column -->
        <article style="min-width:0;">
            <div class="lesson-breadcrumb">
                <a href="<?= e(url_for('index.php')) ?>">Home</a>
                <span>›</span>
                <?php if (!empty($post['subject_slug'])): ?>
                    <a href="<?= e(url_for('subject.php?slug=' . urlencode($post['subject_slug']))) ?>"><?= e($post['subject_name']) ?></a>
                <?php else: ?>
                    <a href="<?= e(url_for('blog.php')) ?>">Blog</a>
                <?php endif; ?>
                <span>›</span>
                <span><?= e($post['title']) ?></span>
            </div>

            <div class="card" style="padding:32px;" data-reveal>
                <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:12px;">
                    <?php if (!empty($post['subject_slug'])): ?>
                        <span class="chip"><?= e($post['subject_icon'] . ' ' . $post['subject_name']) ?></span>
                    <?php else: ?>
                        <span class="chip">📰 <?= e($post['category_label']) ?></span>
                    <?php endif; ?>
                    <span style="font-size:0.86rem;color:var(--text-muted);">
                        Updated <?= date('F j, Y', strtotime($post['updated_at'])) ?> • <?= (int)$post['views'] + 1 ?> views
                    </span>
                </div>

                <h1 style="font-size:clamp(1.75rem, 3vw, 2.35rem);margin:0 0 12px;"><?= e($post['title']) ?></h1>
                <?php if (!empty($post['excerpt'])): ?>
                    <p style="font-size:1.06rem;color:var(--text-muted);margin:0 0 22px;padding:14px 16px;background:var(--bg);border-left:4px solid var(--primary);border-radius:8px;">
                        <?= e($post['excerpt']) ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($post['cover_image'])): ?>
                    <img src="<?= e(url_for('storage/uploads/posts/' . $post['cover_image'])) ?>" alt="<?= e($post['title']) ?>" style="width:100%;border-radius:14px;margin-bottom:24px;max-height:400px;object-fit:cover;">
                <?php endif; ?>

                <!-- 1. Topic Explanation -->
                <section id="section-explanation" class="article-prose">
                    <?= safe_post_html($post['content']) ?>
                </section>

                <!-- 2. YouTube Video with Thumbnail -> Full Embedded Player -->
                <?php if (!empty($post['youtube_id'])): ?>
                    <section id="section-video" class="lesson-section-box">
                        <h2 style="margin-top:0;margin-bottom:6px;">🎥 Video Explanation</h2>
                        <p style="color:var(--text-muted);font-size:0.92rem;margin-top:0;">Click the thumbnail below to watch the full video lesson directly inside this page.</p>
                        <div class="yt-box" data-youtube-id="<?= e($post['youtube_id']) ?>">
                            <img class="yt-thumb"
                                 src="https://img.youtube.com/vi/<?= e($post['youtube_id']) ?>/maxresdefault.jpg"
                                 onerror="this.onerror=null;this.src='https://img.youtube.com/vi/<?= e($post['youtube_id']) ?>/hqdefault.jpg';"
                                 alt="YouTube Video Thumbnail">
                            <div class="yt-play-overlay">
                                <div class="yt-play-btn">▶</div>
                                <strong>Play Full Video Lesson</strong>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- 3. Downloadable PDF / Word / PPT Files -->
                <?php if (!empty($attachments)): ?>
                    <section id="section-files" class="lesson-section-box">
                        <h2 style="margin-top:0;">📎 Download Topic Resources (PDF / Word / PPT)</h2>
                        <div class="grid grid-2">
                            <?php foreach ($attachments as $att): ?>
                                <a href="<?= e(url_for('storage/uploads/posts/' . $att['file_path'])) ?>" download="<?= e($att['original_name']) ?>" class="hero-subject-pill" style="margin-bottom:0;">
                                    <div>
                                        <span class="chip" style="margin-right:8px;"><?= e($att['file_type']) ?></span>
                                        <strong style="color:var(--text);"><?= e($att['original_name']) ?></strong>
                                        <div style="font-size:0.8rem;color:var(--text-muted);margin-top:3px;"><?= format_bytes((int)$att['file_size']) ?></div>
                                    </div>
                                    <span class="btn btn-primary btn-sm">⬇ Download</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </div>

            <!-- Programiz-Style Previous / Next Lesson Navigation -->
            <?php if ($prevPost || $nextPost): ?>
                <div class="lesson-pager">
                    <?php if ($prevPost): ?>
                        <a href="<?= e(url_for('post.php?slug=' . urlencode($prevPost['slug']))) ?>" class="lesson-pager-btn">
                            <small style="color:var(--text-muted);">← Previous Lesson</small>
                            <strong><?= e($prevPost['title']) ?></strong>
                        </a>
                    <?php endif; ?>
                    <?php if ($nextPost): ?>
                        <a href="<?= e(url_for('post.php?slug=' . urlencode($nextPost['slug']))) ?>" class="lesson-pager-btn" style="text-align:right;">
                            <small style="color:var(--text-muted);">Next Lesson →</small>
                            <strong><?= e($nextPost['title']) ?></strong>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (setting('adsense_enabled', '0') === '1'): ?>
                <div class="adsense-slot">Sponsored Ad Placement (Google AdSense Active)</div>
            <?php endif; ?>

            <!-- 4. Admin / Author Details Below Every Blog Post -->
            <section id="section-author" class="author-box" data-reveal>
                <img src="<?= e($avatarUrl) ?>" alt="<?= e(setting('admin_name')) ?>" class="author-avatar">
                <div style="flex:1;">
                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:6px;">
                        <h3 style="margin:0;"><?= e(setting('admin_name', 'Admin Educator')) ?></h3>
                        <span class="chip">Author &amp; Admin</span>
                    </div>
                    <div style="color:var(--primary);font-weight:600;font-size:0.92rem;margin-bottom:8px;">
                        <?= e(setting('admin_title', 'Educator & Course Creator')) ?>
                    </div>
                    <p style="margin:0 0 12px;color:var(--text-muted);font-size:0.94rem;">
                        <?= e(setting('admin_bio', '')) ?>
                    </p>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;font-size:0.86rem;">
                        <a href="mailto:<?= e(setting('site_email')) ?>" class="btn btn-outline btn-sm">✉ Email Author</a>
                        <?php if (setting('admin_youtube') !== ''): ?>
                            <a href="<?= e(setting('admin_youtube')) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">▶ YouTube</a>
                        <?php endif; ?>
                        <?php if (setting('admin_linkedin') !== ''): ?>
                            <a href="<?= e(setting('admin_linkedin')) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">in LinkedIn</a>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </article>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
