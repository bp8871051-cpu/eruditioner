<?php
require_once __DIR__ . '/includes/helpers.php';
$pageTitle = 'Terms & Conditions and Disclaimer';
require_once __DIR__ . '/includes/header.php';
$siteName = setting('site_name', 'Eruditioner Academy');
?>
<div class="container section" style="max-width:900px;">
    <div class="card" style="padding:32px;" data-reveal>
        <h1 style="margin-top:0;">Terms &amp; Conditions and Educational Disclaimer</h1>
        <p>By accessing <strong><?= e($siteName) ?></strong>, you agree to comply with the following terms and conditions:</p>

        <h3>1. Educational Content &amp; Intellectual Property</h3>
        <p>All articles, study notes, downloadable PDFs/Word/PPT files, and exam questions published on this website are for personal educational use only. Redistribution, resale, or automated scraping of paid or login-gated materials without written permission is strictly prohibited.</p>

        <h3>2. Student Accounts</h3>
        <p>Students must provide accurate registration details and keep their login credentials confidential. Accounts may be suspended if found sharing paid study materials publicly or attempting to disrupt exam scoring.</p>

        <h3>3. Digital Study Material Purchases</h3>
        <p>Paid study materials are digital downloads delivered instantly to your Student Dashboard upon payment confirmation. Because digital files cannot be returned once downloaded, refunds are handled solely for duplicate payments or corrupted files reported within 7 days.</p>

        <h3>4. Disclaimer</h3>
        <p>While we strive to verify all code snippets, mathematical proofs, and exam explanations, content is provided "as is" for learning purposes without warranty of specific exam or employment outcomes.</p>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
