<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

// Admin Login Screen if not authenticated as admin
if (!is_admin()) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        $u = db_fetch_one("SELECT * FROM users WHERE email = ? AND role = 'admin' AND is_active = 1", [$email]);
        if ($u && password_verify($pass, $u['password_hash'])) {
            login_user_session($u);
            header('Location: index.php');
            exit;
        }
        $err = 'Invalid admin credentials.';
    }
    ?>
    <!DOCTYPE html>
    <html lang="en" data-theme="aurora">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
        <title>Admin Login | <?= e(setting('site_name', 'Eruditioner Academy')) ?></title>
        <link rel="icon" type="image/x-icon" href="<?= e(url_for('favicon.ico')) ?>">
        <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url_for('assets/img/favicon-32x32.png')) ?>">
        <link rel="icon" type="image/png" sizes="16x16" href="<?= e(url_for('assets/img/favicon-16x16.png')) ?>">
        <link rel="apple-touch-icon" sizes="180x180" href="<?= e(url_for('assets/img/apple-touch-icon.png')) ?>">
        <link rel="stylesheet" href="<?= e(url_for('assets/css/style.css')) ?>">
    </head>
    <body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;">
        <div class="card" style="max-width:420px;width:100%;padding:30px;">
            <div style="margin-bottom:14px;">
                <img src="<?= e(url_for('assets/img/logo.png')) ?>" alt="<?= e(setting('site_name', 'Eruditioner Academy')) ?>" style="height:44px;max-width:100%;width:auto;display:block;object-fit:contain;">
            </div>
            <div class="pill-badge">⚙ Admin Control Center</div>
            <h2 style="margin-top:0;">Admin Sign In</h2>
            <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">Admin Email</label>
                    <input type="email" name="email" class="form-control" required placeholder="admin@Eruditioner Academy.local">
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Login to Admin Panel →</button>
            </form>
            <div style="margin-top:14px;text-align:center;">
                <a href="<?= e(url_for('index.php')) ?>" style="font-size:0.88rem;">← Back to Website</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

require_once __DIR__ . '/_layout.php';
$admin = admin_page_header('Dashboard');

$stats = [
    'users' => (int)(db_fetch_one("SELECT COUNT(*) c FROM users WHERE role='student'")['c'] ?? 0),
    'subjects' => (int)(db_fetch_one("SELECT COUNT(*) c FROM subjects")['c'] ?? 0),
    'posts' => (int)(db_fetch_one("SELECT COUNT(*) c FROM posts")['c'] ?? 0),
    'notes' => (int)(db_fetch_one("SELECT COUNT(*) c FROM study_notes")['c'] ?? 0),
    'exams' => (int)(db_fetch_one("SELECT COUNT(*) c FROM exams")['c'] ?? 0),
    'attempts' => (int)(db_fetch_one("SELECT COUNT(*) c FROM exam_attempts")['c'] ?? 0),
    'revenue' => (float)(db_fetch_one("SELECT COALESCE(SUM(total_amount),0) s FROM orders WHERE payment_status='paid'")['s'] ?? 0),
    'visitors' => (int)(db_fetch_one("SELECT total_visits c FROM visitor_stats WHERE id=1")['c'] ?? 0),
];
$inquiries = db_fetch_all('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 8');
?>

<h1 style="margin-top:0;">Admin Overview</h1>
<p style="color:var(--text-muted);margin-bottom:24px;">Manage subjects, blog posts, YouTube lessons, study notes, Word-imported exams, store materials, users, and AdSense settings.</p>

<div class="grid grid-4" style="margin-bottom:28px;">
    <div class="card"><span class="chip">👥 Students</span><h2 style="margin:10px 0 0;"><?= $stats['users'] ?></h2></div>
    <div class="card"><span class="chip">📚 Subjects</span><h2 style="margin:10px 0 0;"><?= $stats['subjects'] ?></h2></div>
    <div class="card"><span class="chip">✍ Blog Posts</span><h2 style="margin:10px 0 0;"><?= $stats['posts'] ?></h2></div>
    <div class="card"><span class="chip">📝 Study Notes</span><h2 style="margin:10px 0 0;"><?= $stats['notes'] ?></h2></div>
    <div class="card"><span class="chip">⏱ Exams</span><h2 style="margin:10px 0 0;"><?= $stats['exams'] ?></h2></div>
    <div class="card"><span class="chip">📊 Exam Attempts</span><h2 style="margin:10px 0 0;"><?= $stats['attempts'] ?></h2></div>
    <div class="card"><span class="chip chip-success">💰 Store Revenue</span><h2 style="margin:10px 0 0;"><?= CURRENCY_SYMBOL . number_format($stats['revenue'], 2) ?></h2></div>
    <div class="card"><span class="chip">👁 Total Visitors</span><h2 style="margin:10px 0 0;"><?= number_format($stats['visitors']) ?></h2></div>
</div>

<div class="card">
    <h3 style="margin-top:0;">📬 Recent Contact Form Inquiries</h3>
    <?php if (empty($inquiries)): ?>
        <p style="color:var(--text-muted);">No contact messages yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Subject</th><th>Message</th><th>Date</th></tr></thead>
                <tbody>
                    <?php foreach ($inquiries as $inq): ?>
                        <tr>
                            <td><?= e($inq['name']) ?></td>
                            <td><?= e($inq['email']) ?></td>
                            <td><strong><?= e($inq['subject']) ?></strong></td>
                            <td><?= e($inq['message']) ?></td>
                            <td><?= date('M j, Y', strtotime($inq['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php admin_page_footer(); ?>
