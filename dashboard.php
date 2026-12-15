<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_login();

if (isset($_GET['mark_read']) && (int)$_GET['mark_read'] > 0) {
    db_execute('UPDATE user_messages SET is_read = 1 WHERE id = ? AND user_id = ?', [(int)$_GET['mark_read'], $user['id']]);
    header('Location: ' . url_for('dashboard.php#inbox'));
    exit;
}

$pageTitle = 'Student Dashboard';
require_once __DIR__ . '/includes/header.php';

$subjects = get_active_subjects();
$attempts = db_fetch_all(
    "SELECT a.*, e.title AS exam_title, e.series_type, s.name AS subject_name
     FROM exam_attempts a
     INNER JOIN exams e ON a.exam_id = e.id
     INNER JOIN subjects s ON e.subject_id = s.id
     WHERE a.user_id = ? ORDER BY a.submitted_at DESC",
    [$user['id']]
);

$purchases = db_fetch_all(
    "SELECT m.*, o.order_number, o.created_at AS purchased_at
     FROM order_items oi
     INNER JOIN orders o ON oi.order_id = o.id
     INNER JOIN study_materials m ON oi.material_id = m.id
     WHERE o.user_id = ? AND o.payment_status = 'paid'
     ORDER BY o.created_at DESC",
    [$user['id']]
);

$messages = db_fetch_all('SELECT * FROM user_messages WHERE user_id = ? ORDER BY created_at DESC', [$user['id']]);
?>

<div class="container section">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-bottom:26px;">
        <div>
            <div class="pill-badge">👋 Student Dashboard</div>
            <h1 style="margin:0 0 4px;">Welcome, <?= e($user['first_name'] . ' ' . $user['surname']) ?></h1>
            <p style="margin:0;color:var(--text-muted);"><?= e($user['email']) ?> • <?= e($user['mobile']) ?></p>
        </div>
        <div style="display:flex;gap:10px;">
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= e(url_for('admin/index.php')) ?>" class="btn btn-primary btn-sm">Open Admin Panel</a>
            <?php endif; ?>
            <a href="<?= e(url_for('logout.php')) ?>" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>

    <!-- Quick Subject Access after Login -->
    <div class="card" style="margin-bottom:28px;" data-reveal>
        <h3 style="margin-top:0;">🚀 Take Subject Exam or Open Study Notes</h3>
        <div class="grid grid-4">
            <?php foreach ($subjects as $sub): ?>
                <div style="padding:14px;border-radius:14px;border:1px solid var(--border);background:var(--bg);">
                    <div style="font-size:1.5rem;margin-bottom:6px;"><?= e($sub['icon']) ?></div>
                    <strong><?= e($sub['name']) ?></strong>
                    <div style="display:flex;gap:6px;margin-top:10px;flex-wrap:wrap;">
                        <a href="<?= e(url_for('exams.php?subject=' . urlencode($sub['slug']))) ?>" class="btn btn-primary btn-sm">Exams</a>
                        <a href="<?= e(url_for('notes.php?subject=' . urlencode($sub['slug']))) ?>" class="btn btn-outline btn-sm">Notes</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="grid grid-2" style="align-items:start;">
        <!-- Purchased Downloads -->
        <div class="card" data-reveal>
            <h3 style="margin-top:0;">📦 Purchased Study Materials</h3>
            <?php if (empty($purchases)): ?>
                <p style="color:var(--text-muted);">You haven't purchased any paid materials yet.</p>
                <a href="<?= e(url_for('store.php')) ?>" class="btn btn-outline btn-sm" style="align-self:flex-start;">Browse Study Materials</a>
            <?php else: ?>
                <?php foreach ($purchases as $p): ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid var(--border);">
                        <div>
                            <strong><?= e($p['title']) ?></strong>
                            <div style="font-size:0.8rem;color:var(--text-muted);">Order <?= e($p['order_number']) ?> • <?= date('M j, Y', strtotime($p['purchased_at'])) ?></div>
                        </div>
                        <a href="<?= e(url_for('download.php?material_id=' . (int)$p['id'])) ?>" class="btn btn-success btn-sm">⬇ Download</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Admin Inbox Messages -->
        <div class="card" id="inbox" data-reveal>
            <h3 style="margin-top:0;">✉ Messages &amp; Announcements from Admin</h3>
            <?php if (empty($messages)): ?>
                <p style="color:var(--text-muted);">No announcements or messages in your inbox yet.</p>
            <?php else: ?>
                <?php foreach ($messages as $m): ?>
                    <div style="padding:12px;border-radius:12px;border:1px solid var(--border);margin-bottom:10px;background:<?= $m['is_read'] ? 'transparent' : 'var(--surface-hover)' ?>;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                            <strong><?= e($m['subject']) ?></strong>
                            <?php if (!$m['is_read']): ?>
                                <a href="<?= e(url_for('dashboard.php?mark_read=' . (int)$m['id'])) ?>" class="chip chip-warn">Mark Read</a>
                            <?php else: ?>
                                <span class="chip">Read</span>
                            <?php endif; ?>
                        </div>
                        <p style="margin:8px 0 4px;font-size:0.92rem;color:var(--text-muted);"><?= nl2br(e($m['body'])) ?></p>
                        <small style="color:var(--text-muted);"><?= date('M j, Y H:i', strtotime($m['created_at'])) ?></small>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Exam Attempts Table -->
    <div class="card" style="margin-top:28px;" data-reveal>
        <h3 style="margin-top:0;">📊 Your Exam Series History</h3>
        <?php if (empty($attempts)): ?>
            <p style="color:var(--text-muted);">No exams attempted yet. Start a Daily or Weekly exam to track your progress!</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Exam</th><th>Subject</th><th>Score</th><th>Percentage</th><th>Status</th><th>Date</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attempts as $a): ?>
                            <tr>
                                <td><strong><?= e($a['exam_title']) ?></strong></td>
                                <td><?= e($a['subject_name']) ?> (<?= strtoupper(e($a['series_type'])) ?>)</td>
                                <td><?= e($a['obtained_marks']) ?> / <?= (int)$a['total_marks'] ?></td>
                                <td><?= e($a['percentage']) ?>%</td>
                                <td><span class="chip <?= $a['passed'] ? 'chip-success' : 'chip-danger' ?>"><?= $a['passed'] ? 'PASSED' : 'PRACTICE' ?></span></td>
                                <td><?= date('M j, Y H:i', strtotime($a['submitted_at'])) ?></td>
                                <td><a href="<?= e(url_for('take-exam.php?exam_id=' . (int)$a['exam_id'] . '&attempt_id=' . (int)$a['id'])) ?>" class="btn btn-outline btn-sm">Review</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
