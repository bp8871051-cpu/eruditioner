<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$nextUrl = trim($_GET['next'] ?? $_POST['next'] ?? '');
if ($nextUrl !== '' && strpos($nextUrl, '//') !== false && strpos($nextUrl, APP_BASE_URL) !== 0) {
    $nextUrl = '';
}
$activeTab = ($_GET['tab'] ?? 'login') === 'signup' ? 'signup' : 'login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security check failed. Please refresh and try again.';
    } elseif (($_POST['form_type'] ?? '') === 'signup') {
        $activeTab = 'signup';
        $firstName = trim($_POST['first_name'] ?? '');
        $surname = trim($_POST['surname'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $mobile = trim($_POST['mobile'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($firstName === '' || $surname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($mobile) < 7 || strlen($password) < 6) {
            $error = 'Please fill Name, Surname, valid Email ID, Mobile Number, and Password (min 6 characters).';
        } elseif (db_fetch_one('SELECT id FROM users WHERE email = ?', [$email])) {
            $error = 'An account with this Email ID already exists. Please log in.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $newId = db_insert(
                "INSERT INTO users (first_name, surname, email, mobile, password_hash, role) VALUES (?, ?, ?, ?, ?, 'student')",
                [$firstName, $surname, $email, $mobile, $hash]
            );
            $user = db_fetch_one('SELECT * FROM users WHERE id = ?', [$newId]);
            login_user_session($user);
            set_flash('success', 'Welcome to ' . setting('site_name', 'Eruditioner Academy') . ', ' . $firstName . '!');
            header('Location: ' . ($nextUrl !== '' ? $nextUrl : url_for('dashboard.php')));
            exit;
        }
    } elseif (($_POST['form_type'] ?? '') === 'login') {
        $activeTab = 'login';
        $loginId = trim($_POST['login_id'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $user = db_fetch_one('SELECT * FROM users WHERE (email = ? OR mobile = ?) AND is_active = 1 LIMIT 1', [strtolower($loginId), $loginId]);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid Email/Mobile or Password.';
        } else {
            login_user_session($user);
            set_flash('success', 'Welcome back, ' . $user['first_name'] . '!');
            if ($nextUrl !== '') {
                header('Location: ' . $nextUrl);
            } elseif ($user['role'] === 'admin') {
                header('Location: ' . url_for('admin/index.php'));
            } else {
                header('Location: ' . url_for('dashboard.php'));
            }
            exit;
        }
    }
}

$pageTitle = 'Student Login & Sign Up';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container section" style="max-width:560px;">
    <div class="card" style="padding:30px;" data-reveal>
        <div style="display:flex;gap:10px;margin-bottom:22px;">
            <a href="<?= e(url_for('login.php?tab=login' . ($nextUrl ? '&next=' . urlencode($nextUrl) : ''))) ?>"
               class="btn <?= $activeTab === 'login' ? 'btn-primary' : 'btn-outline' ?>" style="flex:1;">Login</a>
            <a href="<?= e(url_for('login.php?tab=signup' . ($nextUrl ? '&next=' . urlencode($nextUrl) : ''))) ?>"
               class="btn <?= $activeTab === 'signup' ? 'btn-primary' : 'btn-outline' ?>" style="flex:1;">Sign Up</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($activeTab === 'login'): ?>
            <h2 style="margin-top:0;">Student &amp; Member Login</h2>
            <p style="color:var(--text-muted);font-size:0.92rem;">Sign in to unlock Study Notes, Daily/Weekly Exams, and Purchased Materials.</p>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="form_type" value="login">
                <input type="hidden" name="next" value="<?= e($nextUrl) ?>">

                <div class="form-group">
                    <label class="form-label">Email ID or Mobile Number</label>
                    <input type="text" name="login_id" class="form-control" required placeholder="student@example.com or 9876543210">
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="Enter your password">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Login →</button>
            </form>
        <?php else: ?>
            <h2 style="margin-top:0;">Create Student Account</h2>
            <p style="color:var(--text-muted);font-size:0.92rem;">Join free to access Study Notes, take Subject Exams, and receive study updates.</p>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="form_type" value="signup">
                <input type="hidden" name="next" value="<?= e($nextUrl) ?>">

                <div class="grid grid-2" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Name</label>
                        <input type="text" name="first_name" class="form-control" required value="<?= e($_POST['first_name'] ?? '') ?>" placeholder="First name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Surname</label>
                        <input type="text" name="surname" class="form-control" required value="<?= e($_POST['surname'] ?? '') ?>" placeholder="Last name / Surname">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Email ID</label>
                    <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Mobile Number</label>
                    <input type="tel" name="mobile" class="form-control" required value="<?= e($_POST['mobile'] ?? '') ?>" placeholder="+91 98765 43210">
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required minlength="6" placeholder="Minimum 6 characters">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Create Account &amp; Continue →</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
