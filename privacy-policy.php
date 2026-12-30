<?php
require_once __DIR__ . '/includes/helpers.php';
$pageTitle = 'Privacy Policy';
require_once __DIR__ . '/includes/header.php';
$siteName = setting('site_name', 'Eruditioner Academy');
$siteEmail = setting('site_email', 'admin@Eruditioner Academy-academy.com');
?>
<div class="container section" style="max-width:900px;">
    <div class="card" style="padding:32px;" data-reveal>
        <h1 style="margin-top:0;">Privacy Policy</h1>
        <p><strong>Last Updated:</strong> <?= date('F j, Y') ?></p>
        <p>At <strong><?= e($siteName) ?></strong>, accessible from <?= e(APP_BASE_URL) ?>, protecting visitor and student privacy is a top priority. This Privacy Policy explains what information we collect and how we use it.</p>

        <h3>1. Information We Collect</h3>
        <p>When you register for a student account, take exams, or purchase study materials, we collect your Name, Surname, Email Address, Mobile Number, and encrypted password. When you contact us, we store your submitted inquiry to respond to you.</p>

        <h3>2. Log Files &amp; Visitor Statistics</h3>
        <p>We record aggregate page visit counts and standard server log data (browser type, timestamps, referring pages) to monitor performance, prevent abuse, and improve educational content.</p>

        <h3>3. Cookies &amp; Google AdSense Advertising</h3>
        <p>We use cookies to keep you signed in and remember your preferred UI theme and shopping cart. Additionally, third-party vendors, including <strong>Google</strong>, use cookies to serve ads based on a user's prior visits to this website or other websites.</p>
        <ul>
            <li>Google's use of advertising cookies enables it and its partners to serve ads to users based on their visit to our site and/or other sites on the Internet.</li>
            <li>Users may opt out of personalized advertising by visiting <a href="https://www.google.com/settings/ads" target="_blank" rel="noopener">Google Ads Settings</a>.</li>
        </ul>

        <h3>4. Embedded YouTube Videos &amp; Payment Processors</h3>
        <p>Tutorial pages include embedded YouTube videos, and checkout pages may connect to third-party payment gateways (such as Razorpay or Stripe). Those services operate under their own privacy policies.</p>

        <h3>5. Your Rights &amp; Contact</h3>
        <p>You may request access, correction, or deletion of your personal account data at any time by contacting us at <a href="mailto:<?= e($siteEmail) ?>"><?= e($siteEmail) ?></a>.</p>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
