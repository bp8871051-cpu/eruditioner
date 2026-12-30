<?php
require_once __DIR__ . '/includes/helpers.php';

$slug = trim($_GET['slug'] ?? '');
$subject = db_fetch_one('SELECT * FROM subjects WHERE slug = ? AND is_active = 1', [$slug]);
if (!$subject) {
    http_response_code(404);
    $pageTitle = 'Subject Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container section"><div class="card"><h2>Subject Not Found</h2><p>The requested subject does not exist.</p><a class="btn btn-primary" href="' . e(url_for('index.php')) . '">Go Home</a></div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $subject['name'] . ' — Tutorials, Notes, Exams & Study Materials';
$metaDescription = $subject['description'];
require_once __DIR__ . '/includes/header.php';

$posts = db_fetch_all("SELECT * FROM posts WHERE subject_id = ? AND status = 'published' ORDER BY created_at DESC", [$subject['id']]);
$notes = db_fetch_all("SELECT * FROM study_notes WHERE subject_id = ? AND is_published = 1 ORDER BY created_at DESC", [$subject['id']]);
$exams = db_fetch_all("SELECT e.*, (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = e.id) AS q_count FROM exams e WHERE e.subject_id = ? AND e.is_active = 1 ORDER BY e.created_at DESC", [$subject['id']]);
$materials = db_fetch_all("SELECT * FROM study_materials WHERE subject_id = ? AND is_active = 1 ORDER BY is_paid ASC, id DESC", [$subject['id']]);
?>

<section class="hero" style="padding:48px 0;">
    <div class="container">
        <div class="pill-badge"><?= e($subject['icon']) ?> Subject Hub</div>
        <h1 style="margin:0 0 10px;"><?= e($subject['name']) ?></h1>
        <p class="hero-lead" style="margin-bottom:0;"><?= e($subject['description']) ?></p>
    </div>
</section>

<div class="container section">
    <!-- 1. Topic Posts -->
    <div class="section-head" data-reveal>
        <div>
            <h2>📖 Topic Tutorials &amp; Video Lessons</h2>
            <p>Full explanations, YouTube videos, and downloadable PDF/Word/PPT files.</p>
        </div>
    </div>
    <?php if (empty($posts)): ?>
        <div class="alert alert-info">No topic posts published in <?= e($subject['name']) ?> yet.</div>
    <?php else: ?>
        <div class="grid grid-3" style="margin-bottom:48px;">
            <?php foreach ($posts as $p): ?>
                <article class="card" data-reveal>
                    <?php if (!empty($p['youtube_id'])): ?>
                        <img src="https://img.youtube.com/vi/<?= e($p['youtube_id']) ?>/hqdefault.jpg" alt="<?= e($p['title']) ?>" style="border-radius:12px;margin-bottom:12px;aspect-ratio:16/9;object-fit:cover;">
                    <?php endif; ?>
                    <h3 style="margin:0 0 8px;font-size:1.1rem;">
                        <a href="<?= e(url_for('post.php?slug=' . urlencode($p['slug']))) ?>" style="color:inherit;"><?= e($p['title']) ?></a>
                    </h3>
                    <p style="color:var(--text-muted);font-size:0.9rem;flex:1;margin:0 0 14px;"><?= e($p['excerpt']) ?></p>
                    <a href="<?= e(url_for('post.php?slug=' . urlencode($p['slug']))) ?>" class="btn btn-outline btn-sm">Open Lesson →</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- 2. Subject Study Notes -->
    <div class="section-head" data-reveal>
        <div>
            <h2>📝 <?= e($subject['name']) ?> Study Notes</h2>
            <p>Login required to open complete study notes.</p>
        </div>
    </div>
    <?php if (empty($notes)): ?>
        <div class="alert alert-info">No study notes uploaded for <?= e($subject['name']) ?> yet.</div>
    <?php else: ?>
        <div class="grid grid-2" style="margin-bottom:48px;">
            <?php foreach ($notes as $n): ?>
                <div class="card" data-reveal>
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                        <span class="chip"><?= e($subject['icon'] . ' ' . $subject['name']) ?></span>
                        <span class="chip <?= is_logged_in() ? 'chip-success' : 'chip-warn' ?>"><?= is_logged_in() ? '🔓 Unlocked' : '🔒 Login Required' ?></span>
                    </div>
                    <h3 style="margin:0 0 8px;"><?= e($n['title']) ?></h3>
                    <p style="color:var(--text-muted);font-size:0.92rem;flex:1;margin:0 0 14px;"><?= e($n['preview_text']) ?></p>
                    <a href="<?= e(url_for('notes.php?open=' . urlencode($n['slug']))) ?>" data-requires-login class="btn btn-primary btn-sm" style="align-self:flex-start;">
                        <?= is_logged_in() ? 'Open Note →' : 'Login to Open 🔒' ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- 3. Subject Daily / Weekly Exams -->
    <div class="section-head" data-reveal>
        <div>
            <h2>⏱ <?= e($subject['name']) ?> Daily &amp; Weekly Exam Series</h2>
            <p>Auto-checked MCQ, Logical, Long, and Image-based questions with instant results.</p>
        </div>
    </div>
    <?php if (empty($exams)): ?>
        <div class="alert alert-info">No exams active for <?= e($subject['name']) ?> yet.</div>
    <?php else: ?>
        <div class="grid grid-2" style="margin-bottom:48px;">
            <?php foreach ($exams as $ex): ?>
                <div class="card" data-reveal>
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                        <span class="chip"><?= strtoupper(e($ex['series_type'])) ?> EXAM</span>
                        <span class="chip"><?= (int)$ex['q_count'] ?> Qs • <?= (int)$ex['duration_minutes'] ?> min</span>
                    </div>
                    <h3 style="margin:0 0 8px;"><?= e($ex['title']) ?></h3>
                    <p style="color:var(--text-muted);font-size:0.9rem;flex:1;margin:0 0 14px;"><?= e($ex['description']) ?></p>
                    <a href="<?= e(url_for('take-exam.php?exam_id=' . (int)$ex['id'])) ?>" data-requires-login class="btn btn-primary btn-sm" style="align-self:flex-start;">
                        <?= is_logged_in() ? 'Start Exam Now →' : 'Login to Take Exam 🔒' ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- 4. Subject Study Materials (Free & Paid) -->
    <div class="section-head" data-reveal>
        <div>
            <h2>📦 <?= e($subject['name']) ?> Study Materials &amp; Packs</h2>
            <p>Download free resources or add premium material packs to your cart.</p>
        </div>
    </div>
    <?php if (empty($materials)): ?>
        <div class="alert alert-info">No study materials listed for <?= e($subject['name']) ?> yet.</div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php foreach ($materials as $mat): ?>
                <div class="card" data-reveal>
                    <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
                        <span class="chip"><?= e($mat['file_type']) ?></span>
                        <span class="chip <?= $mat['is_paid'] ? 'chip-warn' : 'chip-success' ?>">
                            <?= $mat['is_paid'] ? CURRENCY_SYMBOL . number_format((float)$mat['price'], 2) : 'FREE' ?>
                        </span>
                    </div>
                    <h3 style="margin:0 0 8px;"><?= e($mat['title']) ?></h3>
                    <p style="color:var(--text-muted);font-size:0.9rem;flex:1;margin:0 0 14px;"><?= e($mat['description']) ?></p>
                    <?php if ($mat['is_paid']): ?>
                        <?php if (is_logged_in() && has_purchased_material((int)current_user()['id'], (int)$mat['id'])): ?>
                            <a href="<?= e(url_for('download.php?material_id=' . (int)$mat['id'])) ?>" class="btn btn-success btn-sm">⬇ Download Purchased File</a>
                        <?php else: ?>
                            <button type="button" class="btn btn-primary btn-sm" onclick="eruditionerAddToCart(<?= (int)$mat['id'] ?>, this)">🛒 Add to Cart</button>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?= e(url_for('download.php?material_id=' . (int)$mat['id'])) ?>" class="btn btn-success btn-sm">⬇ Free Download</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
