<?php
/**
 * Eruditioner Academy 1-Click Hostinger Web Setup Wizard
 * Creates config.local.php, imports database.sql, and sets up your Admin credentials.
 */

if (file_exists(__DIR__ . '/config.local.php') && file_exists(__DIR__ . '/.installed.lock')) {
    exit('Website is already installed! Delete .installed.lock only if you intentionally want to re-run setup.');
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dbHost = trim($_POST['db_host'] ?? 'localhost');
    $dbName = trim($_POST['db_name'] ?? '');
    $dbUser = trim($_POST['db_user'] ?? '');
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $adminEmail = strtolower(trim($_POST['admin_email'] ?? ''));
    $adminPass = (string)($_POST['admin_pass'] ?? '');
    $siteName = trim($_POST['site_name'] ?? 'Eruditioner Academy');

    if ($dbName === '' || $dbUser === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 6) {
        $error = 'Please enter valid MySQL credentials, Admin Email, and Password (min 6 chars).';
    } else {
        try {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbName);
            $pdo = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            $sql = file_get_contents(__DIR__ . '/database.sql');
            if ($sql === false) {
                throw new RuntimeException('database.sql not found.');
            }
            // Strip SQL comments and run statements safely
            $pdo->exec('SET NAMES utf8mb4');
            $statements = preg_split('/;\s*[\r\n]+/', $sql);
            foreach ($statements as $stmt) {
                $stmt = trim($stmt);
                if ($stmt !== '' && strpos($stmt, '--') !== 0) {
                    $pdo->exec($stmt);
                }
            }

            // Update default admin account & site name
            $hash = password_hash($adminPass, PASSWORD_BCRYPT);
            $upd = $pdo->prepare("UPDATE users SET email = ?, password_hash = ? WHERE id = 1");
            $upd->execute([$adminEmail, $hash]);

            $updSite = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES ('site_name', ?), ('site_email', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $updSite->execute([$siteName, $adminEmail]);

            $configPhp = "<?php\n"
                . "define('DB_HOST', " . var_export($dbHost, true) . ");\n"
                . "define('DB_NAME', " . var_export($dbName, true) . ");\n"
                . "define('DB_USER', " . var_export($dbUser, true) . ");\n"
                . "define('DB_PASS', " . var_export($dbPass, true) . ");\n";
            file_put_contents(__DIR__ . '/config.local.php', $configPhp);
            file_put_contents(__DIR__ . '/.installed.lock', date('c'));

            $success = true;
        } catch (Throwable $e) {
            $error = 'Setup failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="aurora">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Eruditioner Academy Setup Wizard (Hostinger Installer)</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="padding:36px 20px;">
<div class="container" style="max-width:620px;">
    <div class="card" style="padding:32px;">
        <div class="pill-badge">🚀 Hostinger Setup Wizard</div>
        <h1 style="margin-top:0;">Install Your Educational Blog &amp; Platform</h1>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <strong>Installation Complete!</strong> All tables, the 4 core subjects (Java, Python, Machine Learning, Maths), starter blog posts, study notes, and sample exams are ready.
            </div>
            <p><strong>Important Security Step:</strong> Delete <code>install.php</code> from Hostinger File Manager once you verify your site works.</p>
            <div style="display:flex;gap:12px;margin-top:16px;">
                <a href="index.php" class="btn btn-primary">Open Live Website →</a>
                <a href="admin/index.php" class="btn btn-outline">Open Admin Panel</a>
            </div>
        <?php else: ?>
            <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <p style="color:var(--text-muted);font-size:0.92rem;">
                Create a MySQL Database in <strong>Hostinger hPanel → Databases → Management</strong> and enter those details below.
            </p>
            <form method="post">
                <div class="form-group">
                    <label class="form-label">Website Name</label>
                    <input type="text" name="site_name" class="form-control" value="Eruditioner Academy" required>
                </div>
                <div class="grid grid-2" style="gap:12px;">
                    <div class="form-group"><label class="form-label">MySQL Host (usually localhost)</label><input type="text" name="db_host" class="form-control" value="localhost" required></div>
                    <div class="form-group"><label class="form-label">MySQL Database Name</label><input type="text" name="db_name" class="form-control" required placeholder="u123456_Eruditioner Academy"></div>
                </div>
                <div class="grid grid-2" style="gap:12px;">
                    <div class="form-group"><label class="form-label">MySQL Username</label><input type="text" name="db_user" class="form-control" required placeholder="u123456_admin"></div>
                    <div class="form-group"><label class="form-label">MySQL Password</label><input type="password" name="db_pass" class="form-control"></div>
                </div>
                <hr style="border:none;border-top:1px solid var(--border);margin:18px 0;">
                <div class="grid grid-2" style="gap:12px;">
                    <div class="form-group"><label class="form-label">Your Admin Login Email</label><input type="email" name="admin_email" class="form-control" required placeholder="you@yourdomain.com"></div>
                    <div class="form-group"><label class="form-label">Your Admin Password</label><input type="password" name="admin_pass" class="form-control" required minlength="6"></div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Install Database &amp; Launch Website →</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
