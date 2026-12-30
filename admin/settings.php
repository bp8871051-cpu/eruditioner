<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $keys = [
        'site_name', 'site_tagline', 'site_email',
        'admin_name', 'admin_title', 'admin_bio', 'admin_youtube', 'admin_linkedin',
        'adsense_pub_id', 'adsense_head_code', 'ads_txt_content',
        'payment_mode', 'razorpay_key_id', 'razorpay_key_secret', 'stripe_pub_key', 'stripe_secret_key',
        'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_from_name'
    ];
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            save_setting($k, trim((string)$_POST[$k]));
        }
    }
    save_setting('adsense_enabled', isset($_POST['adsense_enabled']) ? '1' : '0');

    if (!empty($_FILES['admin_avatar']['name'])) {
        $up = handle_file_upload($_FILES['admin_avatar'], UPLOAD_PATH . '/avatars', ['jpg', 'jpeg', 'png', 'webp']);
        if ($up['ok']) {
            save_setting('admin_avatar', $up['stored_name']);
        } else {
            set_flash('error', $up['error']);
        }
    }

    $newAdminEmail = strtolower(trim($_POST['login_admin_email'] ?? ''));
    $newAdminPass = (string)($_POST['login_admin_password'] ?? '');
    if ($newAdminEmail !== '' && filter_var($newAdminEmail, FILTER_VALIDATE_EMAIL)) {
        db_execute("UPDATE users SET email = ? WHERE id = ? AND role = 'admin'", [$newAdminEmail, (int)$_SESSION['user_id']]);
    }
    if ($newAdminPass !== '') {
        if (strlen($newAdminPass) >= 6) {
            db_execute("UPDATE users SET password_hash = ? WHERE id = ? AND role = 'admin'", [password_hash($newAdminPass, PASSWORD_BCRYPT), (int)$_SESSION['user_id']]);
        } else {
            set_flash('error', 'New admin password must be at least 6 characters.');
        }
    }

    set_flash('success', 'Settings, Admin Author Profile, AdSense & Payment Gateways saved!');
    header('Location: settings.php');
    exit;
}

admin_page_header('Profile, AdSense & Payment Settings');
?>

<h1 style="margin-top:0;">Site Settings, Author Profile, AdSense &amp; Payments</h1>
<form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="grid grid-2" style="align-items:start;margin-bottom:24px;">
        <div class="card">
            <h3 style="margin-top:0;">👤 Admin Details (Shown Below Every Blog Post)</h3>
            <div class="form-group">
                <label class="form-label">Author / Admin Display Name</label>
                <input type="text" name="admin_name" class="form-control" value="<?= e(setting('admin_name')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Title / Qualifications</label>
                <input type="text" name="admin_title" class="form-control" value="<?= e(setting('admin_title')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Author Bio (Boosts AdSense E-E-A-T Trust)</label>
                <textarea name="admin_bio" rows="4" class="form-control"><?= e(setting('admin_bio')) ?></textarea>
            </div>
            <div class="grid grid-2" style="gap:10px;">
                <div class="form-group">
                    <label class="form-label">YouTube Channel URL</label>
                    <input type="url" name="admin_youtube" class="form-control" value="<?= e(setting('admin_youtube')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">LinkedIn Profile URL</label>
                    <input type="url" name="admin_linkedin" class="form-control" value="<?= e(setting('admin_linkedin')) ?>">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Author Photo / Avatar</label>
                <input type="file" name="admin_avatar" class="form-control" accept="image/*">
            </div>
        </div>

        <div class="card">
            <h3 style="margin-top:0;">🌐 Website &amp; Google AdSense Integration</h3>
            <div class="form-group">
                <label class="form-label">Website Name</label>
                <input type="text" name="site_name" class="form-control" value="<?= e(setting('site_name')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Website Tagline</label>
                <input type="text" name="site_tagline" class="form-control" value="<?= e(setting('site_tagline')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Contact / Admin Email</label>
                <input type="email" name="site_email" class="form-control" value="<?= e(setting('site_email')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Google AdSense Publisher ID (e.g. ca-pub-1234567890123456)</label>
                <input type="text" name="adsense_pub_id" class="form-control" value="<?= e(setting('adsense_pub_id')) ?>" placeholder="ca-pub-...">
            </div>
            <div class="form-group">
                <label class="form-label">Custom AdSense Verification &lt;head&gt; Script (optional)</label>
                <textarea name="adsense_head_code" rows="2" class="form-control"><?= e(setting('adsense_head_code')) ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">ads.txt Content (served automatically at /ads.txt)</label>
                <textarea name="ads_txt_content" rows="2" class="form-control"><?= e(setting('ads_txt_content')) ?></textarea>
            </div>
            <div class="form-group" style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="adsense_enabled" id="ads-on" <?= setting('adsense_enabled') === '1' ? 'checked' : '' ?>>
                <label for="ads-on">Show Ad Placement Slots on Blog Posts</label>
            </div>
        </div>
    </div>

    <div class="grid grid-2" style="align-items:start;margin-bottom:24px;">
        <div class="card">
            <h3 style="margin-top:0;">💳 Payment Gateway (Study Materials Store)</h3>
            <div class="form-group">
                <label class="form-label">Active Payment Mode</label>
                <select name="payment_mode" class="form-control">
                    <option value="demo" <?= setting('payment_mode') === 'demo' ? 'selected' : '' ?>>Demo / Sandbox Checkout (Works Immediately)</option>
                    <option value="razorpay" <?= setting('payment_mode') === 'razorpay' ? 'selected' : '' ?>>Razorpay (Live / Test Keys)</option>
                    <option value="stripe" <?= setting('payment_mode') === 'stripe' ? 'selected' : '' ?>>Stripe Checkout (Live / Test Keys)</option>
                </select>
            </div>
            <div class="grid grid-2" style="gap:10px;">
                <div class="form-group"><label class="form-label">Razorpay Key ID</label><input type="text" name="razorpay_key_id" class="form-control" value="<?= e(setting('razorpay_key_id')) ?>"></div>
                <div class="form-group"><label class="form-label">Razorpay Key Secret</label><input type="password" name="razorpay_key_secret" class="form-control" value="<?= e(setting('razorpay_key_secret')) ?>"></div>
            </div>
            <div class="grid grid-2" style="gap:10px;">
                <div class="form-group"><label class="form-label">Stripe Publishable Key</label><input type="text" name="stripe_pub_key" class="form-control" value="<?= e(setting('stripe_pub_key')) ?>"></div>
                <div class="form-group"><label class="form-label">Stripe Secret Key</label><input type="password" name="stripe_secret_key" class="form-control" value="<?= e(setting('stripe_secret_key')) ?>"></div>
            </div>
        </div>

        <div class="card">
            <h3 style="margin-top:0;">📧 Hostinger SMTP Email Settings</h3>
            <p style="font-size:0.86rem;color:var(--text-muted);margin-top:0;">Optional: On Hostinger, use <code>smtp.hostinger.com</code>, port <code>465</code> or <code>587</code>, or leave blank to use PHP mail().</p>
            <div class="grid grid-2" style="gap:10px;">
                <div class="form-group"><label class="form-label">SMTP Host</label><input type="text" name="smtp_host" class="form-control" value="<?= e(setting('smtp_host')) ?>" placeholder="smtp.hostinger.com"></div>
                <div class="form-group"><label class="form-label">SMTP Port</label><input type="text" name="smtp_port" class="form-control" value="<?= e(setting('smtp_port', '587')) ?>"></div>
            </div>
            <div class="grid grid-2" style="gap:10px;">
                <div class="form-group"><label class="form-label">SMTP Username (Email)</label><input type="text" name="smtp_user" class="form-control" value="<?= e(setting('smtp_user')) ?>"></div>
                <div class="form-group"><label class="form-label">SMTP Password</label><input type="password" name="smtp_pass" class="form-control" value="<?= e(setting('smtp_pass')) ?>"></div>
            </div>
            <div class="form-group"><label class="form-label">Sender Display Name</label><input type="text" name="smtp_from_name" class="form-control" value="<?= e(setting('smtp_from_name')) ?>"></div>
        </div>
    </div>

    <div class="card" style="margin-bottom:24px;">
        <h3 style="margin-top:0;">🔐 Admin Login Credentials</h3>
        <div class="grid grid-2" style="gap:12px;">
            <div class="form-group">
                <label class="form-label">Admin Login Email</label>
                <input type="email" name="login_admin_email" class="form-control" value="<?= e(current_user()['email'] ?? 'admin@Eruditioner Academy.local') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">New Admin Password (leave blank to keep current)</label>
                <input type="password" name="login_admin_password" class="form-control" placeholder="Enter new strong password (min 6 chars)">
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary" style="padding:13px 28px;">💾 Save All Settings</button>
</form>

<?php admin_page_footer(); ?>
