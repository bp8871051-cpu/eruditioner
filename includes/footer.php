<?php
$visitors = track_and_get_visitors();
$subjectsFooter = get_active_subjects();
$cartDrawerItems = get_cart_items();
$cartSubtotal = 0;
foreach ($cartDrawerItems as $ci) {
    $cartSubtotal += (float)$ci['price'];
}
?>

<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="brand" style="margin-bottom:12px;">
                    <img src="<?= e(url_for('assets/img/logo.png')) ?>" alt="<?= e(setting('site_name', 'Eruditioner Academy')) ?>" class="brand-logo-img" style="height:clamp(38px, 4.4vw, 52px);max-width:250px;width:auto;display:block;object-fit:contain;">
                </div>
                <p style="color:var(--text-muted);font-size:0.93rem;max-width:340px;">
                    <?= e(setting('site_tagline', 'Structured tutorials, YouTube video lessons, study notes, weekly exam series, and downloadable study materials.')) ?>
                </p>
            </div>

            <div>
                <h4 style="margin-top:0;">Subjects</h4>
                <ul class="footer-links">
                    <?php foreach ($subjectsFooter as $sf): ?>
                        <li><a href="<?= e(url_for('subject.php?slug=' . urlencode($sf['slug']))) ?>"><?= e($sf['icon'] . ' ' . $sf['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div>
                <h4 style="margin-top:0;">Learning Hub</h4>
                <ul class="footer-links">
                    <li><a href="<?= e(url_for('blog.php')) ?>">All Blog Articles</a></li>
                    <li><a href="<?= e(url_for('notes.php')) ?>">Study Notes</a></li>
                    <li><a href="<?= e(url_for('exams.php')) ?>">Daily &amp; Weekly Exams</a></li>
                    <li><a href="<?= e(url_for('store.php')) ?>">Study Materials Store</a></li>
                </ul>
            </div>

            <div>
                <h4 style="margin-top:0;">Trust &amp; Legal</h4>
                <ul class="footer-links">
                    <li><a href="<?= e(url_for('about.php')) ?>">About Us</a></li>
                    <li><a href="<?= e(url_for('contact.php')) ?>">Contact Us</a></li>
                    <li><a href="<?= e(url_for('privacy-policy.php')) ?>">Privacy Policy</a></li>
                    <li><a href="<?= e(url_for('terms.php')) ?>">Terms &amp; Disclaimer</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <div>&copy; <?= date('Y') ?> <?= e(setting('site_name', 'Eruditioner Academy')) ?>. All rights reserved.</div>
            <div class="visitor-counter" title="Live Website Visitor Counter">
                <span class="pulse-dot"></span>
                <span>Total Visitors: <strong data-count="<?= (int)$visitors['total'] ?>"><?= number_format($visitors['total']) ?></strong></span>
                <span style="opacity:0.45;">|</span>
                <span>Today: <strong><?= number_format($visitors['today']) ?></strong></span>
            </div>
        </div>
    </div>
</footer>

<!-- Login Gate Modal (Triggered when Guest clicks Study Notes or Exams) -->
<div class="modal-backdrop" id="login-gate-modal">
    <div class="modal-card">
        <button type="button" data-close-modal style="position:absolute;top:14px;right:14px;background:none;border:none;font-size:1.3rem;cursor:pointer;color:var(--text-muted);">✕</button>
        <div class="pill-badge">🔒 Student Login Required</div>
        <h3 style="margin-top:0;">Sign In to Unlock This Resource</h3>
        <p style="color:var(--text-muted);">
            Create a free student account or sign in to open full Study Notes, take Daily &amp; Weekly Exams with instant results, and access your downloads.
        </p>
        <div style="display:flex;gap:12px;margin-top:20px;flex-wrap:wrap;">
            <a id="login-gate-next-link" href="<?= e(url_for('login.php')) ?>" class="btn btn-primary" style="flex:1;">Login Now</a>
            <a id="signup-gate-next-link" href="<?= e(url_for('login.php?tab=signup')) ?>" class="btn btn-outline" style="flex:1;">Free Sign Up</a>
        </div>
    </div>
</div>

<!-- Slide-Over Shopping Cart Drawer -->
<aside class="cart-drawer" id="cart-drawer">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h3 style="margin:0;">🛒 Your Study Cart</h3>
        <button type="button" data-close-cart class="btn btn-outline btn-sm">✕</button>
    </div>
    <div id="cart-drawer-items" style="flex:1;overflow-y:auto;">
        <?php if (empty($cartDrawerItems)): ?>
            <p style="color:var(--text-muted);">Your cart is empty. Browse Study Materials to add premium packs.</p>
        <?php else: ?>
            <?php foreach ($cartDrawerItems as $ci): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid var(--border);">
                    <div>
                        <strong style="font-size:0.93rem;"><?= e($ci['title']) ?></strong>
                        <div style="font-size:0.84rem;color:var(--primary);font-weight:700;"><?= CURRENCY_SYMBOL . number_format((float)$ci['price'], 2) ?></div>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm" onclick="eruditionerRemoveFromCart(<?= (int)$ci['id'] ?>)">Remove</button>
                </div>
            <?php endforeach; ?>
            <div style="margin-top:16px;font-weight:700;display:flex;justify-content:space-between;">
                <span>Subtotal</span>
                <span><?= CURRENCY_SYMBOL . number_format($cartSubtotal, 2) ?></span>
            </div>
        <?php endif; ?>
    </div>
    <div style="padding-top:14px;border-top:1px solid var(--border);">
        <a href="<?= e(url_for('cart.php')) ?>" class="btn btn-primary" style="width:100%;">Proceed to Checkout →</a>
    </div>
</aside>

<script src="<?= e(url_for('assets/js/app.js')) ?>"></script>
</body>
</html>
