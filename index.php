<?php
require_once __DIR__ . '/includes/helpers.php';
$pageTitle = 'Home — Learn Java, Python, ML & Maths';
require_once __DIR__ . '/includes/header.php';

$subjects = get_active_subjects();
$latestPosts = db_fetch_all(
    "SELECT p.*, s.name AS subject_name, s.slug AS subject_slug, s.icon AS subject_icon
     FROM posts p LEFT JOIN subjects s ON p.subject_id = s.id
     WHERE p.status = 'published' ORDER BY p.created_at DESC LIMIT 3"
);
$latestNotes = db_fetch_all(
    "SELECT n.*, s.name AS subject_name, s.icon AS subject_icon
     FROM study_notes n LEFT JOIN subjects s ON n.subject_id = s.id
     WHERE n.is_published = 1 ORDER BY n.created_at DESC LIMIT 3"
);
$latestExams = db_fetch_all(
    "SELECT e.*, s.name AS subject_name, s.icon AS subject_icon,
            (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = e.id) AS q_count
     FROM exams e INNER JOIN subjects s ON e.subject_id = s.id
     WHERE e.is_active = 1 ORDER BY e.created_at DESC LIMIT 3"
);
$featuredMaterials = db_fetch_all(
    "SELECT m.*, s.name AS subject_name
     FROM study_materials m LEFT JOIN subjects s ON m.subject_id = s.id
     WHERE m.is_active = 1 ORDER BY m.is_paid DESC, m.id DESC LIMIT 4"
);
$totalPosts = (int)(db_fetch_one("SELECT COUNT(*) c FROM posts WHERE status='published'")['c'] ?? 0);
$totalNotes = (int)(db_fetch_one("SELECT COUNT(*) c FROM study_notes WHERE is_published=1")['c'] ?? 0);
$totalExams = (int)(db_fetch_one("SELECT COUNT(*) c FROM exams WHERE is_active=1")['c'] ?? 0);
?>

<section class="hero">
    <div class="hero-orb one"></div>
    <div class="hero-orb two"></div>
    <div class="container hero-grid">
        <div data-reveal>
            <div class="pill-badge">🚀 Learn Smarter • Code, Math &amp; Exams</div>
            <h1>
                Master <span class="marker-highlight">Java, Python, ML &amp; Maths</span> the Fun Way
            </h1>
            <p class="hero-lead">
                Step-by-step topic guides, embedded YouTube video lectures, downloadable PDF/Word/PPT files, login-gated Study Notes, and auto-graded Exam Series—all in one clean place.
            </p>
            <div class="hero-cta">
                <a href="<?= e(url_for('blog.php')) ?>" class="btn btn-primary">Start Learning Free →</a>
                <a href="<?= e(url_for('exams.php')) ?>" class="btn btn-outline">Take Daily Exam ⏱</a>
            </div>
            <div class="hero-inline-stats">
                <div class="hero-inline-stat">
                    <strong data-count="<?= count($subjects) ?>"><?= count($subjects) ?></strong>
                    <span>Core Subjects</span>
                </div>
                <div class="hero-inline-stat">
                    <strong data-count="<?= $totalPosts + $totalNotes ?>"><?= $totalPosts + $totalNotes ?></strong>
                    <span>Lessons &amp; Notes</span>
                </div>
                <div class="hero-inline-stat">
                    <strong data-count="<?= $totalExams ?>"><?= $totalExams ?></strong>
                    <span>Live Exam Series</span>
                </div>
            </div>
        </div>

        <!-- Funky Interactive Study Brain Teaser Widget (No duplicate subject list!) -->
        <div class="hero-playground" data-reveal>
            <span class="edu-sticker s1" style="--r:-6deg;">☕ { public class }</span>
            <span class="edu-sticker s2" style="--r:6deg;">📐 ∑ f(x) dx</span>
            <span class="edu-sticker s3" style="--r:-4deg;">🐍 def learn():</span>

            <div class="teaser-card" id="hero-brain-teaser">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                    <span class="chip" id="teaser-badge">☕ Java Teaser</span>
                    <button type="button" id="teaser-next-btn" class="btn btn-outline btn-sm">Next Teaser ↻</button>
                </div>
                <h3 id="teaser-question" style="margin:0 0 14px;font-size:1.05rem;">Loading quick brain teaser...</h3>
                <div id="teaser-options"></div>
                <div id="teaser-feedback" style="font-size:0.86rem;font-weight:600;margin-top:8px;min-height:20px;"></div>
            </div>
        </div>
    </div>
</section>

<!-- 4-Step Fun Learning Journey Strip -->
<div class="container">
    <div class="journey-strip" data-reveal>
        <a href="<?= e(url_for('blog.php')) ?>" class="journey-step" style="color:inherit;">
            <div class="journey-emoji">📖</div>
            <div><strong style="display:block;font-size:0.93rem;">1. Read Guides</strong><small style="color:var(--text-muted);">Clean code &amp; math</small></div>
        </a>
        <a href="<?= e(url_for('blog.php')) ?>" class="journey-step" style="color:inherit;">
            <div class="journey-emoji">🎥</div>
            <div><strong style="display:block;font-size:0.93rem;">2. Watch Videos</strong><small style="color:var(--text-muted);">YouTube walkthroughs</small></div>
        </a>
        <a href="<?= e(url_for('notes.php')) ?>" class="journey-step" style="color:inherit;">
            <div class="journey-emoji">📝</div>
            <div><strong style="display:block;font-size:0.93rem;">3. Unlock Notes</strong><small style="color:var(--text-muted);">Revision sheets 🔒</small></div>
        </a>
        <a href="<?= e(url_for('exams.php')) ?>" class="journey-step" style="color:inherit;">
            <div class="journey-emoji">🏆</div>
            <div><strong style="display:block;font-size:0.93rem;">4. Crack Exams</strong><small style="color:var(--text-muted);">Instant auto-results</small></div>
        </a>
    </div>
</div>

<!-- Subjects Directory -->
<section class="section" id="subjects">
    <div class="container">
        <div class="section-head" data-reveal>
            <div>
                <h2>Explore Subjects</h2>
                <p>Pick your track—each hub brings together topic lessons, study notes, exams, and resource packs.</p>
            </div>
            <a href="<?= e(url_for('blog.php')) ?>" class="btn btn-outline btn-sm">Browse All Lessons →</a>
        </div>

        <div class="grid grid-4">
            <?php foreach ($subjects as $sub): ?>
                <a href="<?= e(url_for('subject.php?slug=' . urlencode($sub['slug']))) ?>" class="card subject-card-top" data-reveal style="color:inherit;">
                    <div class="subject-card-bar" style="background: <?= e($sub['accent_color']) ?>;"></div>
                    <div class="subject-icon-box" style="background: <?= e($sub['accent_color']) ?>18; color: <?= e($sub['accent_color']) ?>;">
                        <?= e($sub['icon']) ?>
                    </div>
                    <h3 style="margin:0 0 8px;"><?= e($sub['name']) ?></h3>
                    <p style="color:var(--text-muted);font-size:0.9rem;flex:1;margin:0 0 14px;">
                        <?= e($sub['description']) ?>
                    </p>
                    <span style="color:var(--primary);font-weight:600;font-size:0.88rem;">Open Subject Hub →</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Latest Blog & Subject Lessons (Clean 3-card row on alt surface) -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head" data-reveal>
            <div>
                <h2>Latest Tutorials &amp; Blog Updates</h2>
                <p>Topic explanations paired with YouTube lectures and downloadable PDF/Word/PPT files.</p>
            </div>
            <a href="<?= e(url_for('blog.php')) ?>" class="btn btn-primary btn-sm">All Blog Articles →</a>
        </div>

        <div class="grid grid-3">
            <?php foreach ($latestPosts as $post): ?>
                <article class="card" data-reveal>
                    <?php if (!empty($post['youtube_id'])): ?>
                        <div style="border-radius:11px;overflow:hidden;margin-bottom:14px;aspect-ratio:16/9;position:relative;background:#e2e8f0;">
                            <img src="https://img.youtube.com/vi/<?= e($post['youtube_id']) ?>/hqdefault.jpg" alt="<?= e($post['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
                            <span style="position:absolute;bottom:8px;right:8px;background:rgba(15,23,42,0.82);color:#fff;font-size:0.74rem;padding:3px 9px;border-radius:6px;font-weight:600;">▶ Video Lesson</span>
                        </div>
                    <?php endif; ?>
                    <div style="margin-bottom:8px;display:flex;gap:8px;align-items:center;justify-content:space-between;">
                        <span class="chip"><?= e(($post['subject_icon'] ?? '📰') . ' ' . ($post['subject_name'] ?? $post['category_label'])) ?></span>
                        <span style="font-size:0.8rem;color:var(--text-muted);"><?= date('M j, Y', strtotime($post['created_at'])) ?></span>
                    </div>
                    <h3 style="margin:0 0 8px;font-size:1.08rem;">
                        <a href="<?= e(url_for('post.php?slug=' . urlencode($post['slug']))) ?>" style="color:inherit;">
                            <?= e($post['title']) ?>
                        </a>
                    </h3>
                    <p style="color:var(--text-muted);font-size:0.9rem;flex:1;margin:0 0 14px;"><?= e($post['excerpt']) ?></p>
                    <a href="<?= e(url_for('post.php?slug=' . urlencode($post['slug']))) ?>" class="btn btn-outline btn-sm">Read Lesson →</a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Compact 2-Column Split: Study Notes + Exam Series -->
<section class="section">
    <div class="container">
        <div class="grid grid-2" style="align-items:stretch;">
            <div class="card" data-reveal>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                    <div>
                        <span class="chip chip-warn">🔒 Login to Open</span>
                        <h2 style="margin:8px 0 2px;font-size:1.4rem;">📝 Study Notes Library</h2>
                    </div>
                    <a href="<?= e(url_for('notes.php')) ?>" class="btn btn-outline btn-sm">View All</a>
                </div>
                <div style="display:flex;flex-direction:column;gap:10px;flex:1;">
                    <?php foreach ($latestNotes as $note): ?>
                        <a href="<?= e(url_for('notes.php?open=' . urlencode($note['slug']))) ?>" data-requires-login class="hero-subject-pill" style="margin:0;color:inherit;">
                            <div>
                                <strong style="font-size:0.94rem;display:block;"><?= e($note['title']) ?></strong>
                                <small style="color:var(--text-muted);"><?= e(($note['subject_icon'] ?? '📝') . ' ' . ($note['subject_name'] ?? 'General')) ?></small>
                            </div>
                            <span class="chip <?= is_logged_in() ? 'chip-success' : 'chip-warn' ?>"><?= is_logged_in() ? 'Open' : '🔒' ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card" data-reveal>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                    <div>
                        <span class="chip chip-success">⚡ Instant Auto-Result</span>
                        <h2 style="margin:8px 0 2px;font-size:1.4rem;">⏱ Daily &amp; Weekly Exams</h2>
                    </div>
                    <a href="<?= e(url_for('exams.php')) ?>" class="btn btn-outline btn-sm">All Exams</a>
                </div>
                <div style="display:flex;flex-direction:column;gap:10px;flex:1;">
                    <?php foreach ($latestExams as $ex): ?>
                        <a href="<?= e(url_for('take-exam.php?exam_id=' . (int)$ex['id'])) ?>" data-requires-login class="hero-subject-pill" style="margin:0;color:inherit;">
                            <div>
                                <strong style="font-size:0.94rem;display:block;"><?= e($ex['title']) ?></strong>
                                <small style="color:var(--text-muted);"><?= e($ex['subject_icon'] . ' ' . $ex['subject_name']) ?> • <?= (int)$ex['q_count'] ?> Questions • <?= (int)$ex['duration_minutes'] ?>m</small>
                            </div>
                            <span class="chip"><?= strtoupper(e($ex['series_type'])) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Study Materials Store Highlight -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head" data-reveal>
            <div>
                <h2>Study Materials &amp; Resource Packs</h2>
                <p>Download free revision workbooks or grab complete interview packs via cart checkout.</p>
            </div>
            <a href="<?= e(url_for('store.php')) ?>" class="btn btn-outline btn-sm">Visit Store →</a>
        </div>

        <div class="grid grid-4">
            <?php foreach ($featuredMaterials as $mat): ?>
                <div class="card" data-reveal>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <span class="chip"><?= e($mat['subject_name'] ?? 'General') ?></span>
                        <span class="chip <?= $mat['is_paid'] ? 'chip-warn' : 'chip-success' ?>">
                            <?= $mat['is_paid'] ? CURRENCY_SYMBOL . number_format((float)$mat['price'], 0) : 'FREE' ?>
                        </span>
                    </div>
                    <h3 style="margin:0 0 8px;font-size:1.02rem;"><?= e($mat['title']) ?></h3>
                    <p style="color:var(--text-muted);font-size:0.87rem;flex:1;margin:0 0 14px;"><?= e($mat['description']) ?></p>
                    <?php if ($mat['is_paid']): ?>
                        <button type="button" class="btn btn-primary btn-sm" onclick="eruditionerAddToCart(<?= (int)$mat['id'] ?>, this)">
                            🛒 Add to Cart
                        </button>
                    <?php else: ?>
                        <a href="<?= e(url_for('download.php?material_id=' . (int)$mat['id'])) ?>" class="btn btn-success btn-sm">
                            ⬇ Download Free
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
