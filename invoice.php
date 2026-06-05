<?php
$pageTitle = 'Order Invoice';
require_once __DIR__ . '/includes/db.php';

$orderId = (int) ($_GET['id'] ?? 0);
$pdo = db();
$order = null;
$items = [];

if ($pdo && $orderId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id');
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch() ?: null;
    $items = $order ? order_items_for($orderId) : [];
}

if (!$order) {
    http_response_code(404);
    require_once __DIR__ . '/includes/header.php';
    echo '<section class="page-intro compact"><h1>Invoice not found</h1><p>This invoice is not available yet.</p></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$subtotal = array_sum(array_map(fn (array $item): float => (float) $item['unit_price'] * (int) $item['quantity'], $items));
$discount = (float) ($order['discount_amount'] ?? 0);
$delivery = (float) ($order['delivery_fee'] ?? 0);

require_once __DIR__ . '/includes/header.php';
?>

<section class="invoice-page">
    <div class="invoice-header">
        <div>
            <p class="eyebrow">Receipt</p>
            <h1>Invoice #<?= (int) $order['id'] ?></h1>
            <p><?= e(date('F j, Y', strtotime($order['created_at'] ?? 'now'))) ?></p>
        </div>
        <button class="btn secondary print-btn" type="button" onclick="window.print()">Print invoice</button>
    </div>

    <div class="invoice-grid">
        <section class="admin-panel">
            <h2>Customer</h2>
            <p><strong><?= e($order['customer_name']) ?></strong></p>
            <p><?= e($order['email']) ?> · <?= e($order['phone']) ?></p>
            <p><?= e($order['address']) ?></p>
        </section>
        <section class="admin-panel">
            <h2>Order status</h2>
            <div class="mini-row"><span>Payment</span><strong><?= e($order['payment_status']) ?></strong></div>
            <div class="mini-row"><span>Method</span><strong><?= e($order['payment_method']) ?></strong></div>
            <div class="mini-row"><span>Delivery</span><strong><?= e($order['delivery_location'] ?? 'Not set') ?></strong></div>
            <div class="mini-row"><span>Status</span><strong><?= e($order['order_status']) ?></strong></div>
        </section>
    </div>

    <section class="admin-panel">
        <h2>Items</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Product</th><th>Qty</th><th>Unit</th><th>Total</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= e($item['name'] ?? 'Product #' . $item['product_id']) ?></td>
                            <td><?= (int) $item['quantity'] ?></td>
                            <td><?= money((float) $item['unit_price']) ?></td>
                            <td><?= money((float) $item['unit_price'] * (int) $item['quantity']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <aside class="summary-card invoice-total">
        <h2>Total</h2>
        <div><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
        <div><span>Discount <?= !empty($order['discount_code']) ? '(' . e($order['discount_code']) . ')' : '' ?></span><strong>-<?= money($discount) ?></strong></div>
        <div><span>Delivery</span><strong><?= money($delivery) ?></strong></div>
        <div><span>Amount paid/due</span><strong><?= money((float) $order['total_amount']) ?></strong></div>
    </aside>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
