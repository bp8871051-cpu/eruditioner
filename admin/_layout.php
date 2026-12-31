<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

function admin_page_header(string $title): array
{
    $admin = require_admin();
    $siteName = setting('site_name', 'Eruditioner Academy');
    $cur = basename($_SERVER['PHP_SELF'] ?? 'index.php');
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="aurora">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | Admin - <?= e($siteName) ?></title>
    <link rel="icon" type="image/x-icon" href="<?= e(url_for('favicon.ico')) ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url_for('assets/img/favicon-32x32.png')) ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= e(url_for('assets/img/favicon-16x16.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(url_for('assets/img/apple-touch-icon.png')) ?>">
    <link rel="stylesheet" href="<?= e(url_for('assets/css/style.css')) ?>">
    <style>
        .admin-shell { display: grid; grid-template-columns: 250px 1fr; min-height: 100vh; }
        .admin-sidebar {
            background: var(--surface-solid);
            border-right: 1px solid var(--border);
            padding: 22px 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .admin-nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 13px;
            border-radius: 11px;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.92rem;
        }
        .admin-nav-link:hover, .admin-nav-link.active {
            background: linear-gradient(135deg, var(--primary), var(--primary-2));
            color: #fff;
        }
        .admin-main { padding: 28px 32px; max-width: 1240px; width: 100%; min-width: 0; }
        @media (max-width: 900px) {
            .admin-shell { grid-template-columns: 1fr; }
            .admin-sidebar { flex-direction: row; flex-wrap: wrap; border-right: none; border-bottom: 1px solid var(--border); }
            .admin-main { padding: 20px; }
        }
    </style>
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a href="<?= e(url_for('index.php')) ?>" class="brand" style="margin-bottom:14px;">
            <img src="<?= e(url_for('assets/img/logo-icon.png')) ?>" alt="<?= e($siteName) ?>" style="height:34px;width:auto;display:block;object-fit:contain;">
            <span>Admin Panel</span>
        </a>
        <a class="admin-nav-link <?= $cur === 'index.php' ? 'active' : '' ?>" href="index.php">📊 Dashboard</a>
        <a class="admin-nav-link <?= $cur === 'subjects.php' ? 'active' : '' ?>" href="subjects.php">📚 Subjects</a>
        <a class="admin-nav-link <?= $cur === 'posts.php' ? 'active' : '' ?>" href="posts.php">✍ Blog &amp; Topic Posts</a>
        <a class="admin-nav-link <?= $cur === 'notes.php' ? 'active' : '' ?>" href="notes.php">📝 Study Notes</a>
        <a class="admin-nav-link <?= $cur === 'exams.php' ? 'active' : '' ?>" href="exams.php">⏱ Exams &amp; Word Import</a>
        <a class="admin-nav-link <?= $cur === 'materials.php' ? 'active' : '' ?>" href="materials.php">🛍 Materials &amp; Orders</a>
        <a class="admin-nav-link <?= $cur === 'users.php' ? 'active' : '' ?>" href="users.php">👥 Users, Excel &amp; Mail</a>
        <a class="admin-nav-link <?= $cur === 'settings.php' ? 'active' : '' ?>" href="settings.php">🔧 Profile, AdSense &amp; Pay</a>

        <div style="margin-top:auto;padding-top:16px;border-top:1px solid var(--border);display:flex;flex-direction:column;gap:8px;">
            <select id="theme-switcher" class="theme-select">
                <option value="aurora">✨ Aurora Light</option>
                <option value="programiz">📘 Study Blue</option>
                <option value="emerald">🌿 Warm Scholar</option>
            </select>
            <a href="<?= e(url_for('index.php')) ?>" class="btn btn-outline btn-sm">🌐 View Live Website</a>
            <a href="<?= e(url_for('logout.php')) ?>" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </aside>
    <main class="admin-main">
        <?php foreach (get_flashes() as $flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success') ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>
    <?php
    return $admin;
}

function admin_page_footer(): void
{
    ?>
    </main>
</div>
<script src="<?= e(url_for('assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
}
