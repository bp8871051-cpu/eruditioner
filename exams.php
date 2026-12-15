<?php
require_once __DIR__ . '/includes/helpers.php';
$pageTitle = 'Daily & Weekly Exam Series';
require_once __DIR__ . '/includes/header.php';

$user = current_user();
$subjects = get_active_subjects();
$selectedSubjectSlug = trim($_GET['subject'] ?? 'all');
$seriesFilter = trim($_GET['series'] ?? 'all');

$where = ['e.is_active = 1'];
$params = [];
if ($selectedSubjectSlug !== 'all' && $selectedSubjectSlug !== '') {
    $where[] = 's.slug = ?';
    $params[] = $selectedSubjectSlug;
}
if (in_array($seriesFilter, ['daily', 'weekly'], true)) {
    $where[] = 'e.series_type = ?';
    $params[] = $seriesFilter;
}

$exams = db_fetch_all(
    "SELECT e.*, s.name AS subject_name, s.slug AS subject_slug, s.icon AS subject_icon,
            (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = e.id) AS q_count,
            (SELECT COALESCE(SUM(q.marks),0) FROM exam_questions q WHERE q.exam_id = e.id) AS total_marks
     FROM exams e
     INNER JOIN subjects s ON e.subject_id = s.id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY s.sort_order ASC, e.created_at DESC",
    $params
);

$recentAttempts = [];
if ($user) {
    $recentAttempts = db_fetch_all(
        "SELECT a.*, e.title AS exam_title, e.series_type, s.name AS subject_name
         FROM exam_attempts a
         INNER JOIN exams e ON a.exam_id = e.id
         INNER JOIN subjects s ON e.subject_id = s.id
         WHERE a.user_id = ? ORDER BY a.submitted_at DESC LIMIT 6",
        [$user['id']]
    );
}
?>

<section class="hero" style="padding:46px 0;">
    <div class="container">
        <div class="pill-badge">⏱ Automated Testing &amp; Instant Results</div>
        <h1 style="margin:0 0 10px;">Daily &amp; Weekly Exam Series</h1>
        <p class="hero-lead" style="margin-bottom:0;">
            Practice MCQ, Logical Puzzles, Long Conceptual Answers, and Image-Based Questions across all subjects with instant automated evaluation.
        </p>
    </div>
</section>

<div class="container section">
    <?php if (!$user): ?>
        <div class="card" style="text-align:center;padding:40px;margin-bottom:32px;" data-reveal>
            <div class="pill-badge" style="margin:0 auto 14px;">🔒 Student Login Required for Exams</div>
            <h2 style="margin-top:0;">Sign In to Choose Your Subject &amp; Start Exams</h2>
            <p style="color:var(--text-muted);max-width:560px;margin:0 auto 22px;">
                Once logged in, you get full access to Java, Python, Machine Learning, Maths (and all newly added subjects) Daily &amp; Weekly exams with saved scorecards.
            </p>
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="<?= e(url_for('login.php?next=' . urlencode(url_for('exams.php')))) ?>" class="btn btn-primary">Login to Start Exams</a>
                <a href="<?= e(url_for('login.php?tab=signup&next=' . urlencode(url_for('exams.php')))) ?>" class="btn btn-outline">Create Student Account</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Subject Selector Cards -->
    <div class="section-head" data-reveal>
        <div>
            <h2>Select Subject</h2>
            <p>Filter exams by subject or series frequency.</p>
        </div>
    </div>

    <div class="filter-bar">
        <a href="<?= e(url_for('exams.php?subject=all&series=' . urlencode($seriesFilter))) ?>" class="filter-pill <?= $selectedSubjectSlug === 'all' ? 'active' : '' ?>">All Subjects</a>
        <?php foreach ($subjects as $sub): ?>
            <a href="<?= e(url_for('exams.php?subject=' . urlencode($sub['slug']) . '&series=' . urlencode($seriesFilter))) ?>" class="filter-pill <?= $selectedSubjectSlug === $sub['slug'] ? 'active' : '' ?>">
                <?= e($sub['icon'] . ' ' . $sub['name']) ?>
            </a>
        <?php endforeach; ?>
        <span style="margin-left:auto;display:flex;gap:8px;">
            <a href="<?= e(url_for('exams.php?subject=' . urlencode($selectedSubjectSlug) . '&series=all')) ?>" class="filter-pill <?= $seriesFilter === 'all' ? 'active' : '' ?>">Daily &amp; Weekly</a>
            <a href="<?= e(url_for('exams.php?subject=' . urlencode($selectedSubjectSlug) . '&series=daily')) ?>" class="filter-pill <?= $seriesFilter === 'daily' ? 'active' : '' ?>">Daily</a>
            <a href="<?= e(url_for('exams.php?subject=' . urlencode($selectedSubjectSlug) . '&series=weekly')) ?>" class="filter-pill <?= $seriesFilter === 'weekly' ? 'active' : '' ?>">Weekly</a>
        </span>
    </div>

    <?php if (empty($exams)): ?>
        <div class="alert alert-info">No exams available for this filter right now.</div>
    <?php else: ?>
        <div class="grid grid-2" style="margin-bottom:44px;">
            <?php foreach ($exams as $ex): ?>
                <div class="card" data-reveal>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <span class="chip"><?= e($ex['subject_icon'] . ' ' . $ex['subject_name']) ?></span>
                        <span class="chip <?= $ex['series_type'] === 'weekly' ? 'chip-warn' : 'chip-success' ?>"><?= strtoupper(e($ex['series_type'])) ?> SERIES</span>
                    </div>
                    <h3 style="margin:0 0 8px;"><?= e($ex['title']) ?></h3>
                    <p style="color:var(--text-muted);font-size:0.92rem;flex:1;margin:0 0 14px;"><?= e($ex['description']) ?></p>
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding-top:12px;border-top:1px solid var(--border);">
                        <span style="font-size:0.85rem;color:var(--text-muted);">
                            <strong><?= (int)$ex['q_count'] ?></strong> Questions • <strong><?= (int)$ex['total_marks'] ?></strong> Marks • <strong><?= (int)$ex['duration_minutes'] ?></strong> mins
                        </span>
                        <a href="<?= e(url_for('take-exam.php?exam_id=' . (int)$ex['id'])) ?>" data-requires-login class="btn btn-primary btn-sm">
                            <?= $user ? 'Start Exam →' : 'Login to Take Exam 🔒' ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($user && !empty($recentAttempts)): ?>
        <div class="section-head">
            <div>
                <h2>Your Recent Exam Results</h2>
                <p>Instant scorecards from your latest submissions.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Exam</th>
                        <th>Subject</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Review</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentAttempts as $att): ?>
                        <tr>
                            <td><strong><?= e($att['exam_title']) ?></strong></td>
                            <td><?= e($att['subject_name']) ?> (<?= strtoupper(e($att['series_type'])) ?>)</td>
                            <td><?= e($att['obtained_marks']) ?> / <?= (int)$att['total_marks'] ?></td>
                            <td><strong><?= e($att['percentage']) ?>%</strong></td>
                            <td><span class="chip <?= $att['passed'] ? 'chip-success' : 'chip-danger' ?>"><?= $att['passed'] ? 'PASSED' : 'NEEDS PRACTICE' ?></span></td>
                            <td><?= date('M j, Y H:i', strtotime($att['submitted_at'])) ?></td>
                            <td><a class="btn btn-outline btn-sm" href="<?= e(url_for('take-exam.php?exam_id=' . (int)$att['exam_id'] . '&attempt_id=' . (int)$att['id'])) ?>">View Result</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
