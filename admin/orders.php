<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();

$pdo = db();
$notice = '';
$error = '';
$orders = [];
$selectedOrder = null;
$selectedItems = [];
$filter = trim($_GET['status'] ?? 'all');
$selectedId = (int) ($_GET['id'] ?? 0);
$orderStatuses = ['New', 'Processing', 'Packed', 'Shipped', 'Completed', 'Cancelled'];
$paymentStatuses = ['Pending', 'Awaiting confirmation', 'Paid', 'Refunded'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    if (!$pdo) {
        $error = 'Database is not connected. Import database/schema.sql first.';
    } else {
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
            $selectedId = $orderId;
        }
    }
}

if ($pdo) {
    try {
        $where = match ($filter) {
            'new' => 'WHERE order_status = "New"',
            'processing' => 'WHERE order_status IN ("Processing", "Packed")',
            'shipped' => 'WHERE order_status = "Shipped"',
            'completed' => 'WHERE order_status = "Completed"',
            'unpaid' => 'WHERE payment_status <> "Paid"',
            default => '',
        };

        $orders = $pdo->query('SELECT * FROM orders ' . $where . ' ORDER BY created_at DESC LIMIT 80')->fetchAll();

        if ($selectedId > 0) {
            $selectedOrder = find_order($selectedId);
            $selectedItems = order_items_for($selectedId);
        }
    } catch (PDOException) {
        $error = 'Order tables are not ready. Import database/schema.sql.';
    }
}

$pageTitle = 'Order Tracking';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Admin</p>
    <h1>Order tracking</h1>
    <p>Follow customer orders from new request to payment, packing, delivery, and completion.</p>
</section>

<section class="toolbar">
    <div class="filter-tabs">
        <a class="<?= $filter === 'all' ? 'active' : '' ?>" href="orders.php?status=all">All</a>
        <a class="<?= $filter === 'new' ? 'active' : '' ?>" href="orders.php?status=new">New</a>
        <a class="<?= $filter === 'processing' ? 'active' : '' ?>" href="orders.php?status=processing">Processing</a>
        <a class="<?= $filter === 'shipped' ? 'active' : '' ?>" href="orders.php?status=shipped">Shipped</a>
        <a class="<?= $filter === 'completed' ? 'active' : '' ?>" href="orders.php?status=completed">Completed</a>
        <a class="<?= $filter === 'unpaid' ? 'active' : '' ?>" href="orders.php?status=unpaid">Unpaid</a>
    </div>
</section>

<section class="admin-grid">
    <?php if ($notice): ?><div class="notice success admin-wide"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="notice error admin-wide"><?= e($error) ?></div><?php endif; ?>

    <div class="admin-panel">
        <h2>Orders</h2>
        <?php if (!$orders): ?><p class="empty-state">No orders in this view.</p><?php endif; ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Payment</th><th>Total</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?><br><span class="hint"><?= e(date('M j, Y', strtotime($order['created_at']))) ?></span></td>
                            <td><?= e($order['customer_name']) ?><br><span class="hint"><?= e($order['phone']) ?></span></td>
                            <td><?= e($order['order_status']) ?></td>
                            <td><?= e($order['payment_status']) ?></td>
                            <td><?= money((float) $order['total_amount']) ?></td>
                            <td><a class="text-btn" href="orders.php?status=<?= e($filter) ?>&id=<?= (int) $order['id'] ?>">Track</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="admin-panel">
        <h2>Tracking detail</h2>
        <?php if (!$selectedOrder): ?>
            <p class="empty-state">Select an order to update its fulfillment workflow.</p>
        <?php else: ?>
            <p><strong>#<?= (int) $selectedOrder['id'] ?> · <?= e($selectedOrder['customer_name']) ?></strong></p>
            <p><?= e($selectedOrder['email']) ?> · <?= e($selectedOrder['phone']) ?></p>
            <p><?= e($selectedOrder['address']) ?></p>
            <form class="panel-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int) $selectedOrder['id'] ?>">
                <div class="split-fields">
                    <label>Order status
                        <select name="order_status">
                            <?php foreach ($orderStatuses as $status): ?>
                                <option value="<?= e($status) ?>" <?= ($selectedOrder['order_status'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Payment status
                        <select name="payment_status">
                            <?php foreach ($paymentStatuses as $status): ?>
                                <option value="<?= e($status) ?>" <?= ($selectedOrder['payment_status'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <button class="btn primary" type="submit">Update tracking</button>
            </form>

            <h3>Items</h3>
            <?php if (!$selectedItems): ?><p class="hint">No items recorded for this order.</p><?php endif; ?>
            <?php foreach ($selectedItems as $item): ?>
                <div class="mini-row">
                    <span><?= e($item['name'] ?? 'Product') ?> x <?= (int) $item['quantity'] ?></span>
                    <strong><?= money((float) $item['unit_price'] * (int) $item['quantity']) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="mini-row">
                <span>Total</span>
                <strong><?= money((float) $selectedOrder['total_amount']) ?></strong>
            </div>
        <?php endif; ?>
    </aside>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
