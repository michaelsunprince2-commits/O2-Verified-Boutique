<?php
$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/db.php';

$items = cart_items();
$user = current_user();
$pdo = db();
$savedCards = [];
$deliveryZones = delivery_zones();
$success = false;
$error = '';
$orderId = 0;
$deliveryEstimate = '';
$coupon = active_cart_coupon();
$discount = cart_discount();
$paymentMethods = [
    'Paystack checkout',
    'Bank card',
    'Bank transfer',
    'Opay',
    'Palmpay',
    'Pay from main account',
];

if ($pdo && $user) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM customer_cards WHERE user_id = :user_id ORDER BY is_default DESC, created_at DESC');
        $stmt->execute(['user_id' => $user['id']]);
        $savedCards = $stmt->fetchAll();
    } catch (PDOException) {
        $savedCards = [];
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    if (!$items) {
        $error = 'Your cart is empty.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $deliveryZoneId = (int) ($_POST['delivery_zone_id'] ?? 0);
        $deliveryZone = find_delivery_zone($deliveryZoneId);
        $deliveryFee = $deliveryZone ? (float) $deliveryZone['fee'] : 0;
        $deliveryEstimate = $deliveryZone ? delivery_estimate_range($deliveryZone) : '';
        $discount = cart_discount();
        $orderTotal = cart_payable_subtotal() + $deliveryFee;
        $paymentOption = trim($_POST['payment_option'] ?? 'Pay on delivery');
        $paymentMethod = trim($_POST['payment_method'] ?? '');

        if ($name === '' || $email === '' || $phone === '' || $address === '') {
            $error = 'Please fill all checkout fields.';
        } elseif (!$deliveryZone) {
            $error = 'Please select a valid delivery location.';
        } elseif (!in_array($paymentOption, ['Pay on delivery', 'Pay now'], true)) {
            $error = 'Please select a valid payment option.';
        } elseif ($paymentOption === 'Pay now' && !in_array($paymentMethod, $paymentMethods, true)) {
            $error = 'Please select a valid payment method.';
        } elseif ($paymentOption === 'Pay now' && $paymentMethod === 'Bank card' && !$savedCards) {
            $error = 'Please bind a bank card before choosing bank card payment.';
        } elseif ($paymentOption === 'Pay now' && $paymentMethod === 'Pay from main account' && !$user) {
            $error = 'Please login before paying from your main account.';
        } elseif ($pdo) {
            $paymentStatus = 'Pending';
            if ($paymentOption === 'Pay now') {
                $paymentStatus = in_array($paymentMethod, ['Bank card', 'Pay from main account'], true) ? 'Paid' : 'Awaiting confirmation';
            }

            try {
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare('INSERT INTO orders (user_id, customer_name, email, phone, address, delivery_zone_id, delivery_location, delivery_fee, discount_code, discount_amount, total_amount, payment_option, payment_method, payment_status, order_status) VALUES (:user_id, :name, :email, :phone, :address, :delivery_zone_id, :delivery_location, :delivery_fee, :discount_code, :discount_amount, :total, :payment_option, :payment_method, :payment_status, "New")');
                    $stmt->execute([
                        'user_id' => $user['id'] ?? null,
                        'name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'address' => $address,
                        'delivery_zone_id' => $deliveryZone['id'],
                        'delivery_location' => $deliveryZone['location_name'],
                        'delivery_fee' => $deliveryFee,
                        'discount_code' => $coupon['code'] ?? null,
                        'discount_amount' => $discount,
                        'total' => $orderTotal,
                        'payment_option' => $paymentOption,
                        'payment_method' => $paymentOption === 'Pay on delivery' ? 'Pay on delivery' : $paymentMethod,
                        'payment_status' => $paymentStatus,
                    ]);
                } catch (PDOException) {
                    $stmt = $pdo->prepare('INSERT INTO orders (user_id, customer_name, email, phone, address, delivery_zone_id, delivery_location, delivery_fee, total_amount, payment_option, payment_method, payment_status, order_status) VALUES (:user_id, :name, :email, :phone, :address, :delivery_zone_id, :delivery_location, :delivery_fee, :total, :payment_option, :payment_method, :payment_status, "New")');
                    $stmt->execute([
                        'user_id' => $user['id'] ?? null,
                        'name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'address' => $address,
                        'delivery_zone_id' => $deliveryZone['id'],
                        'delivery_location' => $deliveryZone['location_name'],
                        'delivery_fee' => $deliveryFee,
                        'total' => $orderTotal,
                        'payment_option' => $paymentOption,
                        'payment_method' => $paymentOption === 'Pay on delivery' ? 'Pay on delivery' : $paymentMethod,
                        'payment_status' => $paymentStatus,
                    ]);
                }
                $orderId = (int) $pdo->lastInsertId();
                $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (:order_id, :product_id, :quantity, :unit_price)');
                foreach ($items as $item) {
                    $itemStmt->execute([
                        'order_id' => $orderId,
                        'product_id' => $item['id'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['effective_price'],
                    ]);
                }
                $pdo->commit();
                $createdOrder = find_order($orderId);
                if ($createdOrder) {
                    send_customer_notification($createdOrder, 'order_placed');
                }
                if ($paymentOption === 'Pay now' && $paymentMethod === 'Paystack checkout' && $createdOrder) {
                    $payment = initialize_paystack_payment($createdOrder);
                    if (($payment['status'] ?? false) === true && !empty($payment['data']['authorization_url'])) {
                        $_SESSION['cart'] = [];
                        unset($_SESSION['coupon_code']);
                        header('Location: ' . $payment['data']['authorization_url']);
                        exit;
                    }
                    $error = $payment['message'] ?? 'Could not initialize Paystack payment.';
                } else {
                    $_SESSION['cart'] = [];
                    unset($_SESSION['coupon_code']);
                    $success = true;
                }
            } catch (PDOException) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Payment fields are not ready in the database. Import database/migrations.sql first.';
            }
        } else {
            $_SESSION['cart'] = [];
            $success = true;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Checkout</p>
    <h1>Place your order</h1>
</section>

<section class="form-layout">
    <form class="panel-form" method="post">
        <?= csrf_field() ?>
        <?php if ($success): ?>
            <div class="notice success">
                Order received. Your selected payment option has been recorded.
                <?php if ($deliveryEstimate): ?> Estimated delivery: <?= e($deliveryEstimate) ?>.<?php endif; ?>
                <?php if ($orderId): ?><a class="text-btn" href="invoice.php?id=<?= (int) $orderId ?>">View invoice</a><?php endif; ?>
            </div>
        <?php elseif ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>
        <label>Full name <input name="name" value="<?= e($user['name'] ?? '') ?>" required></label>
        <label>Email <input type="email" name="email" value="<?= e($user['email'] ?? '') ?>" required></label>
        <label>Phone <input name="phone" required></label>
        <label>Delivery address <textarea name="address" required></textarea></label>
        <label>Delivery location
            <select name="delivery_zone_id" id="delivery-zone" required>
                <option value="">Select delivery location</option>
                <?php foreach ($deliveryZones as $zone): ?>
                    <option value="<?= (int) $zone['id'] ?>" data-fee="<?= (float) $zone['fee'] ?>" data-estimate="<?= e(delivery_estimate_range($zone)) ?>">
                        <?= e($zone['location_name']) ?> - <?= money((float) $zone['fee']) ?>
                        <?= !empty($zone['distance_note']) ? ' (' . e($zone['distance_note']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Payment option
            <select name="payment_option" id="payment-option" required>
                <option value="Pay on delivery">Pay on delivery</option>
                <option value="Pay now">Pay now before delivery</option>
            </select>
        </label>
        <label id="payment-method-field">Payment method
            <select name="payment_method">
                <option value="">Select payment method</option>
                <?php foreach ($paymentMethods as $method): ?>
                    <option value="<?= e($method) ?>"><?= e($method) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (!$user): ?>
            <p class="hint">Login is required for bank card and main account payments.</p>
        <?php elseif (!$savedCards): ?>
            <p class="hint">To use bank card payment, first <a href="customer-payments.php">bind a card</a>.</p>
        <?php else: ?>
            <div class="notice">
                Default card available: <?= e($savedCards[0]['card_brand']) ?> ending <?= e($savedCards[0]['card_last4']) ?>.
            </div>
        <?php endif; ?>
        <button class="btn primary" type="submit">Submit order</button>
    </form>
    <aside class="summary-card">
        <h2>Payment</h2>
        <p>Paystack checkout redirects customers to secure live payment, then verifies the transaction before marking the order as paid.</p>
        <div><span>Subtotal</span><strong><?= money(cart_total()) ?></strong></div>
        <div><span>Discount <?= $coupon ? '(' . e($coupon['code']) . ')' : '' ?></span><strong>-<?= money($discount) ?></strong></div>
        <div><span>Delivery fee</span><strong id="delivery-fee-preview"><?= money(0) ?></strong></div>
        <div><span>Estimated delivery</span><strong id="delivery-estimate-preview">Select location</strong></div>
        <div><span>Total</span><strong id="order-total-preview" data-subtotal="<?= cart_payable_subtotal() ?>"><?= money(cart_payable_subtotal()) ?></strong></div>
        <div><span>Bank transfer</span><strong>Manual confirmation</strong></div>
        <div><span>Gateway</span><strong>Paystack live verify</strong></div>
        <div><span>Opay/Palmpay</span><strong>Wallet transfer</strong></div>
    </aside>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
