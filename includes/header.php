<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

$siteName = setting('site_name', 'Eruditioner Academy');
$pageTitle = isset($pageTitle) ? $pageTitle . ' | ' . $siteName : $siteName;
$metaDescription = $metaDescription ?? setting('site_tagline', 'Learn Java, Python, Machine Learning & Maths.');
$subjectsList = get_active_subjects();
$user = current_user();
$cartItems = get_cart_items();
$cartCount = count($cartItems);
$unreadCount = 0;
if ($user) {
    $rowUnread = db_fetch_one('SELECT COUNT(*) AS cnt FROM user_messages WHERE user_id = ? AND is_read = 0', [$user['id']]);
    $unreadCount = (int)($rowUnread['cnt'] ?? 0);
}
$currentScript = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$adsensePubId = trim(setting('adsense_pub_id', ''));
$adsenseHeadCode = trim(setting('adsense_head_code', ''));
?>
<!DOCTYPE html>
<html lang="en" data-theme="aurora">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <link rel="canonical" href="<?= e(APP_BASE_URL . ($_SERVER['REQUEST_URI'] ?? '/')) ?>">
    <link rel="icon" type="image/x-icon" href="<?= e(url_for('favicon.ico')) ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url_for('assets/img/favicon-32x32.png')) ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= e(url_for('assets/img/favicon-16x16.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(url_for('assets/img/apple-touch-icon.png')) ?>">
    <link rel="stylesheet" href="<?= e(url_for('assets/css/style.css')) ?>">
    <?php if ($adsensePubId !== ''): ?>
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= e($adsensePubId) ?>" crossorigin="anonymous"></script>
    <?php endif; ?>
    <?php if ($adsenseHeadCode !== ''): ?>
        <?= $adsenseHeadCode . "\n" ?>
    <?php endif; ?>
    <script>
        window.ERUDITIONER_LOGGED_IN = <?= $user ? 'true' : 'false' ?>;
        window.ERUDITIONER_BASE_URL = <?= json_encode(APP_BASE_URL) ?>;
        window.ERUDITIONER_CSRF = <?= json_encode(csrf_token()) ?>;
    </script>
</head>
<body>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="<?= e(url_for('index.php')) ?>" class="brand">
            <img src="<?= e(url_for('assets/img/logo.png')) ?>" alt="<?= e($siteName) ?>" class="brand-logo-img" style="height:clamp(34px, 3.8vw, 46px);max-width:220px;width:auto;display:block;object-fit:contain;">
        </a>

        <button class="mobile-toggle" id="mobile-nav-toggle" aria-label="Menu">☰</button>

        <ul class="nav-links" id="main-nav-links">
            <li><a class="nav-link <?= $currentScript === 'index.php' ? 'active' : '' ?>" href="<?= e(url_for('index.php')) ?>">Home</a></li>
            <li class="nav-dropdown">
                <a class="nav-link <?= $currentScript === 'subject.php' ? 'active' : '' ?>" href="#subjects">Subjects ▾</a>
                <div class="dropdown-menu">
                    <?php foreach ($subjectsList as $sub): ?>
                        <a class="dropdown-item" href="<?= e(url_for('subject.php?slug=' . urlencode($sub['slug']))) ?>">
                            <span><?= e($sub['icon']) ?></span>
                            <span><?= e($sub['name']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </li>
            <li><a class="nav-link <?= in_array($currentScript, ['blog.php', 'post.php'], true) ? 'active' : '' ?>" href="<?= e(url_for('blog.php')) ?>">Blog</a></li>
            <li><a class="nav-link <?= $currentScript === 'notes.php' ? 'active' : '' ?>" href="<?= e(url_for('notes.php')) ?>">Study Notes</a></li>
            <li><a class="nav-link <?= in_array($currentScript, ['exams.php', 'take-exam.php'], true) ? 'active' : '' ?>" href="<?= e(url_for('exams.php')) ?>">Exam Series</a></li>
            <li><a class="nav-link <?= in_array($currentScript, ['store.php', 'cart.php'], true) ? 'active' : '' ?>" href="<?= e(url_for('store.php')) ?>">Materials</a></li>
        </ul>

        <div class="nav-actions">
            <select id="theme-switcher" class="theme-select" title="Switch Light Study Theme">
                <option value="aurora">✨ Aurora Light</option>
                <option value="programiz">📘 Study Blue</option>
                <option value="emerald">🌿 Warm Scholar</option>
            </select>

            <button type="button" class="icon-btn" data-open-cart title="Open Cart">
                🛒 <span class="badge-count js-cart-count"><?= $cartCount ?></span>
            </button>

            <?php if ($user): ?>
                <?php if ($user['role'] === 'admin'): ?>
                    <a class="btn btn-outline btn-sm" href="<?= e(url_for('admin/index.php')) ?>">Admin</a>
                <?php endif; ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url_for('dashboard.php')) ?>">
                    <?= e($user['first_name']) ?>
                    <?php if ($unreadCount > 0): ?><span class="badge-count" style="background:#ef4444;"><?= $unreadCount ?></span><?php endif; ?>
                </a>
            <?php else: ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url_for('login.php')) ?>">Login / Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php foreach (get_flashes() as $flash): ?>
    <div class="container" style="margin-top:16px;">
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success') ?>">
            <?= e($flash['message']) ?>
        </div>
    </div>
<?php endforeach; ?>
