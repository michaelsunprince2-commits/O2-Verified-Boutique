<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();

$pdo = db();
$products = all_products();
$orders = [];
$messages = [];
$notice = '';
$error = '';
$orderStatuses = ['New', 'Processing', 'Packed', 'Shipped', 'Completed', 'Cancelled'];
$paymentStatuses = ['Pending', 'Awaiting confirmation', 'Paid', 'Refunded'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $pdo) {
    verify_csrf();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $orderStatus = trim($_POST['order_status'] ?? '');
    $paymentStatus = trim($_POST['payment_status'] ?? '');

    if ($orderId <= 0 || !in_array($orderStatus, $orderStatuses, true) || !in_array($paymentStatus, $paymentStatuses, true)) {
        $error = 'Choose valid order and payment statuses.';
    } else {
        $beforeOrder = find_order($orderId);
        $stmt = $pdo->prepare('UPDATE orders SET order_status = :order_status, payment_status = :payment_status WHERE id = :id');
        $stmt->execute([
            'order_status' => $orderStatus,
            'payment_status' => $paymentStatus,
            'id' => $orderId,
        ]);
        $afterOrder = find_order($orderId);
        if ($afterOrder) {
            if (($beforeOrder['payment_status'] ?? '') !== 'Paid' && $paymentStatus === 'Paid') {
                send_customer_notification($afterOrder, 'payment_confirmed');
            }
            if (($beforeOrder['order_status'] ?? '') !== $orderStatus && $orderStatus === 'Shipped') {
                send_customer_notification($afterOrder, 'order_shipped');
            }
            if (($beforeOrder['order_status'] ?? '') !== $orderStatus && $orderStatus === 'Completed') {
                send_customer_notification($afterOrder, 'order_delivered');
            }
        }
        $notice = 'Order #' . $orderId . ' has been updated.';
    }
}

if ($pdo) {
    $orders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 8')->fetchAll();
    $messages = $pdo->query('SELECT * FROM messages ORDER BY created_at DESC LIMIT 8')->fetchAll();
}

$totalRevenue = array_sum(array_map(fn (array $order): float => (float) $order['total_amount'], $orders));
$lowStock = array_values(array_filter($products, fn (array $product): bool => (int) ($product['stock_quantity'] ?? 0) <= 5));
$subscriberCount = newsletter_subscriber_count();

$pageTitle = 'O2 Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">O2 admin</p>
    <h1>Manage O2 VERIFIED BOUTIQUE</h1>
    <p>Control premium inventory, customer messages, order tracking, and sales performance from one workspace.</p>
</section>

<section class="stats-grid">
    <div><span>Inventory items</span><strong><?= count($products) ?></strong></div>
    <div><span>Recent orders</span><strong><?= count($orders) ?></strong></div>
    <div><span>Messages</span><strong><?= count($messages) ?></strong></div>
    <div><span>Subscribers</span><strong><?= $subscriberCount ?></strong></div>
    <div><span>Recent sales</span><strong><?= money($totalRevenue) ?></strong></div>
    <div><span>Low stock</span><strong><?= count($lowStock) ?></strong></div>
    <div><span>Orders to review</span><strong><?= count(array_filter($orders, fn (array $order): bool => ($order['payment_status'] ?? '') !== 'Paid')) ?></strong></div>
</section>

<section class="admin-grid">
    <?php if ($notice): ?><div class="notice success admin-wide"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="notice error admin-wide"><?= e($error) ?></div><?php endif; ?>
    <div class="admin-panel">
        <div class="panel-heading">
            <h2>Inventory</h2>
            <a class="btn secondary" href="products.php">Add item</a>
            <a class="btn secondary" href="orders.php">Track orders</a>
            <a class="btn secondary" href="delivery-fees.php">Delivery fees</a>
            <a class="btn secondary" href="coupons.php">Coupons</a>
            <a class="btn secondary" href="customers.php">Customers</a>
            <a class="btn secondary" href="analytics.php">Sales dashboard</a>
            <a class="btn secondary" href="messages.php">Messages</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Name</th><th>Category</th><th>Stock</th><th>Price</th><th>Sale price</th></tr></thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= e($product['name']) ?></td>
                        <td><?= e($product['category']) ?></td>
                        <td><?= (int) ($product['stock_quantity'] ?? 0) ?></td>
                        <td><?= money((float) $product['price']) ?></td>
                        <td><?= product_has_sale($product) ? money(product_price($product)) : 'No sale' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="admin-panel">
        <div class="panel-heading">
            <h2>Recent orders</h2>
            <a class="text-btn" href="orders.php">Open tracker</a>
        </div>
        <?php if (!$orders): ?><p class="empty-state">No stored orders yet.</p><?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <form class="order-admin-card" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <div class="mini-row">
                    <span>#<?= (int) $order['id'] ?> · <?= e($order['customer_name']) ?></span>
                    <strong><?= money((float) $order['total_amount']) ?></strong>
                </div>
                <p><?= e($order['phone']) ?> · <?= e($order['delivery_location'] ?? 'No delivery zone') ?></p>
                <div class="split-fields">
                    <label>Order
                        <select name="order_status">
                            <?php foreach ($orderStatuses as $status): ?>
                                <option value="<?= e($status) ?>" <?= ($order['order_status'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Payment
                        <select name="payment_status">
                            <?php foreach ($paymentStatuses as $status): ?>
                                <option value="<?= e($status) ?>" <?= ($order['payment_status'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <button class="btn secondary" type="submit">Update tracking</button>
            </form>
        <?php endforeach; ?>
    </div>
    <div class="admin-panel">
        <h2>Low stock alerts</h2>
        <?php if (!$lowStock): ?><p class="empty-state">Inventory looks healthy.</p><?php endif; ?>
        <?php foreach ($lowStock as $product): ?>
            <div class="mini-row">
                <span><?= e($product['name']) ?></span>
                <strong><?= (int) $product['stock_quantity'] ?> left</strong>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="admin-panel">
        <div class="panel-heading">
            <h2>Customer messages</h2>
            <a class="text-btn" href="messages.php">Manage all</a>
        </div>
        <?php if (!$messages): ?><p class="empty-state">No stored messages yet.</p><?php endif; ?>
        <?php foreach ($messages as $message): ?>
            <div class="message-preview">
                <strong><?= e($message['name']) ?></strong>
                <p><?= e($message['message']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
