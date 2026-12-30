<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

// Handle non-AJAX Remove / Clear Cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_action'])) {
    if (verify_csrf()) {
        if ($_POST['cart_action'] === 'remove') {
            $remId = (int)($_POST['material_id'] ?? 0);
            $_SESSION['cart'] = array_values(array_filter(get_cart_ids(), fn($id) => $id !== $remId));
        } elseif ($_POST['cart_action'] === 'clear') {
            $_SESSION['cart'] = [];
        } elseif ($_POST['cart_action'] === 'demo_checkout') {
            $user = require_login(url_for('cart.php'));
            $items = get_cart_items();
            if (!empty($items)) {
                $total = 0.0;
                foreach ($items as $it) {
                    $total += (float)$it['price'];
                }
                $orderNum = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
                $orderId = db_insert(
                    "INSERT INTO orders (order_number, user_id, total_amount, payment_gateway, payment_id, payment_status) VALUES (?, ?, ?, 'demo', ?, 'paid')",
                    [$orderNum, $user['id'], $total, 'DEMO-' . time()]
                );
                foreach ($items as $it) {
                    db_execute('INSERT INTO order_items (order_id, material_id, price) VALUES (?, ?, ?)', [$orderId, $it['id'], $it['price']]);
                }
                $_SESSION['cart'] = [];
                set_flash('success', "Order $orderNum completed! Your study materials are now unlocked in your Dashboard.");
                header('Location: ' . url_for('dashboard.php'));
                exit;
            }
        }
    }
    header('Location: ' . url_for('cart.php'));
    exit;
}

$pageTitle = 'Shopping Cart & Checkout';
require_once __DIR__ . '/includes/header.php';

$items = get_cart_items();
$total = 0.0;
foreach ($items as $it) {
    $total += (float)$it['price'];
}
$user = current_user();
$paymentMode = setting('payment_mode', 'demo');
$razorpayKeyId = trim(setting('razorpay_key_id', ''));
$stripePubKey = trim(setting('stripe_pub_key', ''));
?>

<div class="container section" style="max-width:940px;">
    <h1 style="margin-top:0;">🛒 Shopping Cart &amp; Checkout</h1>

    <?php if (empty($items)): ?>
        <div class="card" style="text-align:center;padding:42px;">
            <h3>Your cart is currently empty</h3>
            <p style="color:var(--text-muted);">Browse our Study Materials Store to add premium guides and interview packs.</p>
            <div><a href="<?= e(url_for('store.php')) ?>" class="btn btn-primary">Explore Study Materials →</a></div>
        </div>
    <?php else: ?>
        <div class="grid grid-2" style="align-items:start;">
            <div class="card">
                <h3 style="margin-top:0;">Selected Study Materials (<?= count($items) ?>)</h3>
                <?php foreach ($items as $it): ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 0;border-bottom:1px solid var(--border);">
                        <div>
                            <strong><?= e($it['title']) ?></strong>
                            <div style="font-size:0.84rem;color:var(--text-muted);"><?= e($it['subject_name'] ?? 'General') ?> • <?= e($it['file_type']) ?></div>
                            <div style="font-weight:700;color:var(--primary);margin-top:4px;"><?= CURRENCY_SYMBOL . number_format((float)$it['price'], 2) ?></div>
                        </div>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="cart_action" value="remove">
                            <input type="hidden" name="material_id" value="<?= (int)$it['id'] ?>">
                            <button type="submit" class="btn btn-outline btn-sm">Remove</button>
                        </form>
                    </div>
                <?php endforeach; ?>
                <form method="post" style="margin-top:14px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="cart_action" value="clear">
                    <button type="submit" class="btn btn-outline btn-sm">Clear Cart</button>
                </form>
            </div>

            <div class="card">
                <h3 style="margin-top:0;">Order Summary</h3>
                <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
                    <span>Items Total</span>
                    <strong><?= CURRENCY_SYMBOL . number_format($total, 2) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid var(--border);">
                    <span>Digital Delivery</span>
                    <span class="chip chip-success">Instant Download</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:1.2rem;font-weight:800;margin-bottom:20px;">
                    <span>Total Payable</span>
                    <span style="color:var(--primary);"><?= CURRENCY_SYMBOL . number_format($total, 2) ?></span>
                </div>

                <?php if (!$user): ?>
                    <div class="alert alert-info">Please log in or sign up to complete your purchase and save downloads to your account.</div>
                    <a href="<?= e(url_for('login.php?next=' . urlencode(url_for('cart.php')))) ?>" class="btn btn-primary" style="width:100%;">Login / Sign Up to Checkout →</a>
                <?php elseif ($paymentMode === 'razorpay' && $razorpayKeyId !== ''): ?>
                    <button type="button" id="rzp-pay-btn" class="btn btn-primary" style="width:100%;">Pay Securely with Razorpay →</button>
                    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
                    <script>
                        document.getElementById('rzp-pay-btn').addEventListener('click', async function() {
                            const res = await fetch('<?= e(url_for('api.php?action=razorpay_create_order')) ?>', {
                                method: 'POST',
                                headers: {'Content-Type': 'application/json'},
                                body: JSON.stringify({ csrf_token: window.ERUDITIONER_CSRF })
                            });
                            const orderData = await res.json();
                            if (!orderData.ok) { alert(orderData.error || 'Could not initialize payment'); return; }
                            const options = {
                                key: <?= json_encode($razorpayKeyId) ?>,
                                amount: orderData.amount_paise,
                                currency: <?= json_encode(CURRENCY_CODE) ?>,
                                name: <?= json_encode(setting('site_name', 'Eruditioner Academy')) ?>,
                                description: 'Study Material Purchase',
                                order_id: orderData.razorpay_order_id,
                                prefill: {
                                    name: <?= json_encode($user['first_name'] . ' ' . $user['surname']) ?>,
                                    email: <?= json_encode($user['email']) ?>,
                                    contact: <?= json_encode($user['mobile']) ?>
                                },
                                handler: async function(response) {
                                    const vRes = await fetch('<?= e(url_for('api.php?action=razorpay_verify')) ?>', {
                                        method: 'POST',
                                        headers: {'Content-Type': 'application/json'},
                                        body: JSON.stringify({
                                            csrf_token: window.ERUDITIONER_CSRF,
                                            razorpay_payment_id: response.razorpay_payment_id,
                                            razorpay_order_id: response.razorpay_order_id,
                                            razorpay_signature: response.razorpay_signature
                                        })
                                    });
                                    const vData = await vRes.json();
                                    if (vData.ok) window.location.href = '<?= e(url_for('dashboard.php')) ?>';
                                    else alert(vData.error || 'Payment verification failed');
                                }
                            };
                            new Razorpay(options).open();
                        });
                    </script>
                <?php elseif ($paymentMode === 'stripe' && $stripePubKey !== ''): ?>
                    <form action="<?= e(url_for('api.php?action=stripe_checkout')) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary" style="width:100%;">Pay with Stripe Checkout →</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info" style="font-size:0.86rem;">
                        <strong>Demo / Sandbox Payment Mode Active:</strong> Configure live Razorpay or Stripe keys in Admin → Settings anytime.
                    </div>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="cart_action" value="demo_checkout">
                        <button type="submit" class="btn btn-primary" style="width:100%;">Complete Test Checkout &amp; Unlock Now →</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
