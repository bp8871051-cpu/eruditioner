<?php
/**
 * JSON & Checkout AJAX API Endpoint
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$action = $_GET['action'] ?? '';

function render_cart_drawer_html(): string
{
    $items = get_cart_items();
    if (empty($items)) {
        return '<p style="color:var(--text-muted);">Your cart is empty. Browse Study Materials to add premium packs.</p>';
    }
    $html = '';
    $sub = 0.0;
    foreach ($items as $ci) {
        $sub += (float)$ci['price'];
        $html .= '<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid var(--border);">'
            . '<div><strong style="font-size:0.93rem;">' . e($ci['title']) . '</strong>'
            . '<div style="font-size:0.84rem;color:var(--primary);font-weight:700;">' . CURRENCY_SYMBOL . number_format((float)$ci['price'], 2) . '</div></div>'
            . '<button type="button" class="btn btn-outline btn-sm" onclick="eruditionerRemoveFromCart(' . (int)$ci['id'] . ')">Remove</button></div>';
    }
    $html .= '<div style="margin-top:16px;font-weight:700;display:flex;justify-content:space-between;"><span>Subtotal</span><span>' . CURRENCY_SYMBOL . number_format($sub, 2) . '</span></div>';
    return $html;
}

if ($action === 'cart_add' || $action === 'cart_remove') {
    header('Content-Type: application/json; charset=utf-8');
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    if (!verify_csrf($input['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }
    $matId = (int)($input['material_id'] ?? 0);
    $cart = get_cart_ids();
    if ($action === 'cart_add' && $matId > 0) {
        $exists = db_fetch_one('SELECT id FROM study_materials WHERE id = ? AND is_active = 1 AND is_paid = 1', [$matId]);
        if ($exists && !in_array($matId, $cart, true)) {
            $cart[] = $matId;
        }
    } elseif ($action === 'cart_remove') {
        $cart = array_values(array_filter($cart, fn($id) => $id !== $matId));
    }
    $_SESSION['cart'] = $cart;
    echo json_encode(['ok' => true, 'count' => count($cart), 'html' => render_cart_drawer_html()]);
    exit;
}

if ($action === 'razorpay_create_order') {
    header('Content-Type: application/json; charset=utf-8');
    $user = current_user();
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    if (!$user || !verify_csrf($input['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
        exit;
    }
    $items = get_cart_items();
    $total = 0.0;
    foreach ($items as $it) $total += (float)$it['price'];
    if ($total <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Cart is empty']);
        exit;
    }
    $keyId = trim(setting('razorpay_key_id', ''));
    $keySecret = trim(setting('razorpay_key_secret', ''));
    $amountPaise = (int)round($total * 100);

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $keyId . ':' . $keySecret,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'amount' => $amountPaise,
            'currency' => CURRENCY_CODE,
            'receipt' => 'rcpt_' . time() . '_' . $user['id'],
        ]),
    ]);
    $resp = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode((string)$resp, true);
    if ($httpCode >= 200 && $httpCode < 300 && !empty($data['id'])) {
        echo json_encode(['ok' => true, 'razorpay_order_id' => $data['id'], 'amount_paise' => $amountPaise]);
    } else {
        echo json_encode(['ok' => false, 'error' => $data['error']['description'] ?? 'Razorpay order creation failed']);
    }
    exit;
}

if ($action === 'razorpay_verify') {
    header('Content-Type: application/json; charset=utf-8');
    $user = current_user();
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    if (!$user || !verify_csrf($input['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
        exit;
    }
    $rzpOrderId = (string)($input['razorpay_order_id'] ?? '');
    $rzpPayId = (string)($input['razorpay_payment_id'] ?? '');
    $rzpSig = (string)($input['razorpay_signature'] ?? '');
    $secret = trim(setting('razorpay_key_secret', ''));

    $expectedSig = hash_hmac('sha256', $rzpOrderId . '|' . $rzpPayId, $secret);
    if (!hash_equals($expectedSig, $rzpSig)) {
        echo json_encode(['ok' => false, 'error' => 'Invalid payment signature']);
        exit;
    }

    $items = get_cart_items();
    $total = 0.0;
    foreach ($items as $it) $total += (float)$it['price'];
    $orderNum = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
    $orderId = db_insert(
        "INSERT INTO orders (order_number, user_id, total_amount, payment_gateway, payment_id, payment_status) VALUES (?, ?, ?, 'razorpay', ?, 'paid')",
        [$orderNum, $user['id'], $total, $rzpPayId]
    );
    foreach ($items as $it) {
        db_execute('INSERT INTO order_items (order_id, material_id, price) VALUES (?, ?, ?)', [$orderId, $it['id'], $it['price']]);
    }
    $_SESSION['cart'] = [];
    set_flash('success', "Payment successful ($orderNum)! Your materials are ready to download.");
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'stripe_checkout') {
    $user = require_login();
    if (!verify_csrf()) {
        set_flash('error', 'Invalid CSRF token.');
        header('Location: ' . url_for('cart.php'));
        exit;
    }
    $items = get_cart_items();
    if (empty($items)) {
        header('Location: ' . url_for('cart.php'));
        exit;
    }
    $stripeSecret = trim(setting('stripe_secret_key', ''));
    $lineItems = [];
    foreach ($items as $idx => $it) {
        $lineItems["line_items[$idx][price_data][currency]"] = strtolower(CURRENCY_CODE);
        $lineItems["line_items[$idx][price_data][product_data][name]"] = $it['title'];
        $lineItems["line_items[$idx][price_data][unit_amount]"] = (int)round((float)$it['price'] * 100);
        $lineItems["line_items[$idx][quantity]"] = 1;
    }
    $postFields = array_merge([
        'mode' => 'payment',
        'customer_email' => $user['email'],
        'success_url' => url_for('api.php?action=stripe_success&session_id={CHECKOUT_SESSION_ID}'),
        'cancel_url' => url_for('cart.php'),
    ], $lineItems);

    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $stripeSecret . ':',
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($postFields),
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    $data = json_decode((string)$resp, true);
    if (!empty($data['url'])) {
        header('Location: ' . $data['url']);
        exit;
    }
    set_flash('error', $data['error']['message'] ?? 'Stripe checkout error.');
    header('Location: ' . url_for('cart.php'));
    exit;
}

if ($action === 'stripe_success') {
    $user = require_login();
    $sessionId = trim($_GET['session_id'] ?? '');
    $stripeSecret = trim(setting('stripe_secret_key', ''));
    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sessionId));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $stripeSecret . ':',
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    $data = json_decode((string)$resp, true);
    if (!empty($data['payment_status']) && $data['payment_status'] === 'paid') {
        $items = get_cart_items();
        if (!empty($items)) {
            $total = 0.0;
            foreach ($items as $it) $total += (float)$it['price'];
            $orderNum = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
            $orderId = db_insert(
                "INSERT INTO orders (order_number, user_id, total_amount, payment_gateway, payment_id, payment_status) VALUES (?, ?, ?, 'stripe', ?, 'paid')",
                [$orderNum, $user['id'], $total, $sessionId]
            );
            foreach ($items as $it) {
                db_execute('INSERT INTO order_items (order_id, material_id, price) VALUES (?, ?, ?)', [$orderId, $it['id'], $it['price']]);
            }
            $_SESSION['cart'] = [];
        }
        set_flash('success', 'Stripe payment confirmed! Download your materials below.');
        header('Location: ' . url_for('dashboard.php'));
        exit;
    }
    set_flash('error', 'Unable to verify Stripe payment.');
    header('Location: ' . url_for('cart.php'));
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Unknown API action']);
