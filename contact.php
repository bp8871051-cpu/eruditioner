<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/mailer.php';

$sent = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $msg = trim($_POST['message'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $msg === '') {
            $error = 'Please fill out all fields with a valid email address.';
        } else {
            db_execute(
                'INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)',
                [$name, $email, $subject, $msg]
            );
            $adminEmail = setting('site_email', '');
            if ($adminEmail !== '') {
                @send_platform_email($adminEmail, 'Site Admin', 'Contact Form: ' . $subject, "From: $name ($email)\n\n$msg");
            }
            $sent = true;
        }
    }
}

$pageTitle = 'Contact Us';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container section" style="max-width:760px;">
    <div class="card" style="padding:32px;" data-reveal>
        <div class="pill-badge">📬 Contact Us</div>
        <h1 style="margin-top:0;">Get in Touch</h1>
        <p style="color:var(--text-muted);">
            Have a question about a Java/Python/ML/Maths lesson, study material order, or feedback? Reach us directly using the form below or email
            <strong><?= e(setting('site_email', 'admin@Eruditioner Academy-academy.com')) ?></strong>.
        </p>

        <?php if ($sent): ?>
            <div class="alert alert-success">Thank you! Your message has been received. We will reply shortly.</div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">Your Full Name</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Subject</label>
                <input type="text" name="subject" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Message</label>
                <textarea name="message" rows="5" class="form-control" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Send Message →</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
