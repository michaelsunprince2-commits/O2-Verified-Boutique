<?php
$pageTitle = 'Track Order';
require_once __DIR__ . '/includes/db.php';

$orders = [];
$searched = false;
$email = trim($_GET['email'] ?? '');
$orderId = (int) ($_GET['order_id'] ?? 0);

if ($email !== '' || $orderId > 0) {
    $searched = true;
    $pdo = db();

    if ($pdo && $email !== '' && $orderId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id AND email = :email LIMIT 1');
        $stmt->execute([
            'id' => $orderId,
            'email' => $email,
        ]);
        $orders = $stmt->fetchAll();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Order tracking</p>
    <h1>Track your order</h1>
    <p>Enter the order number and email address used during checkout to see your order status.</p>
</section>

<section class="form-layout">
    <form class="panel-form" method="get">
        <label>Order number <input type="number" name="order_id" min="1" value="<?= $orderId > 0 ? (int) $orderId : '' ?>" required></label>
        <label>Email address <input type="email" name="email" value="<?= e($email) ?>" required></label>
        <button class="btn primary" type="submit">Find order</button>
    </form>
    <aside class="summary-card">
        <h2>Status guide</h2>
        <div><span>New</span><strong>Order received</strong></div>
        <div><span>Processing</span><strong>Being prepared</strong></div>
        <div><span>Packed/Shipped</span><strong>Out for delivery</strong></div>
        <div><span>Completed</span><strong>Delivered</strong></div>
    </aside>
</section>

<?php if ($searched): ?>
    <section class="section order-results">
        <h2>Order results</h2>
        <?php if (!$orders): ?>
            <p class="empty-state">No order matched that order number and email address. Please check your invoice details and try again.</p>
        <?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <article class="admin-panel order-card">
                <div class="mini-row">
                    <span>Order #<?= (int) $order['id'] ?></span>
                    <strong><?= e($order['order_status']) ?></strong>
                </div>
                <div class="mini-row">
                    <span>Payment</span>
                    <strong><?= e($order['payment_status']) ?></strong>
                </div>
                <div class="mini-row">
                    <span>Payment option</span>
                    <strong><?= e($order['payment_option'] ?? 'Pay on delivery') ?></strong>
                </div>
                <div class="mini-row">
                    <span>Payment method</span>
                    <strong><?= e($order['payment_method'] ?? 'Pay on delivery') ?></strong>
                </div>
                <div class="mini-row">
                    <span>Delivery location</span>
                    <strong><?= e($order['delivery_location'] ?? 'Not set') ?></strong>
                </div>
                <div class="mini-row">
                    <span>Delivery fee</span>
                    <strong><?= money((float) ($order['delivery_fee'] ?? 0)) ?></strong>
                </div>
                <div class="mini-row">
                    <span>Total</span>
                    <strong><?= money((float) $order['total_amount']) ?></strong>
                </div>
                <div class="status-steps">
                    <?php foreach (['New', 'Processing', 'Packed', 'Shipped', 'Completed'] as $step): ?>
                        <span class="<?= ($order['order_status'] ?? '') === $step ? 'active' : '' ?>"><?= e($step) ?></span>
                    <?php endforeach; ?>
                </div>
                <a class="btn secondary" href="<?= e(app_url('invoice.php?id=' . (int) $order['id'])) ?>">View invoice</a>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
