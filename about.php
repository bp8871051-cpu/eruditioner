<?php
require_once __DIR__ . '/includes/helpers.php';
$pageTitle = 'About Us';
require_once __DIR__ . '/includes/header.php';
$adminAvatar = trim(setting('admin_avatar', ''));
$avatarUrl = $adminAvatar !== '' ? url_for('storage/uploads/avatars/' . $adminAvatar) : url_for('assets/img/default-avatar.svg');
?>
<div class="container section" style="max-width:900px;">
    <div class="card" style="padding:32px;" data-reveal>
        <div class="pill-badge">🏫 About <?= e(setting('site_name', 'Eruditioner Academy')) ?></div>
        <h1 style="margin-top:0;">Empowering Students with Practical Programming, Machine Learning &amp; Math</h1>
        <p>
            <strong><?= e(setting('site_name', 'Eruditioner Academy')) ?></strong> is an independent educational portal and technical blog dedicated to making complex subjects—including <strong>Java, Python, Machine Learning, and Applied Mathematics</strong>—clear, structured, and accessible to learners worldwide.
        </p>
        <h3>Our Teaching Methodology</h3>
        <ul>
            <li><strong>Step-by-Step Topic Explanations:</strong> Every tutorial breaks down concepts from first principles with clean code snippets and real examples.</li>
            <li><strong>Integrated Video Lectures:</strong> Visual walkthroughs embedded alongside written tutorials for multi-modal learning.</li>
            <li><strong>Downloadable Resources &amp; Study Notes:</strong> Printable PDF, Word, and PowerPoint summaries plus curated revision sheets.</li>
            <li><strong>Daily &amp; Weekly Exam Series:</strong> Practice MCQs, logical puzzles, conceptual long answers, and diagram-based questions with instant automated feedback.</li>
        </ul>

        <div class="author-box" style="margin-top:24px;">
            <img src="<?= e($avatarUrl) ?>" alt="<?= e(setting('admin_name')) ?>" class="author-avatar">
            <div>
                <h3 style="margin:0 0 4px;"><?= e(setting('admin_name')) ?></h3>
                <div style="color:var(--primary);font-weight:600;margin-bottom:8px;"><?= e(setting('admin_title')) ?></div>
                <p style="margin:0;color:var(--text-muted);"><?= e(setting('admin_bio')) ?></p>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
