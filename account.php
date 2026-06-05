<?php
$pageTitle = 'Customer Account';
require_once __DIR__ . '/includes/db.php';
require_login();

$user = current_user();
$orders = customer_orders((int) $user['id'], $user['email']);
$inboxMessages = customer_order_notifications((int) $user['id'], $user['email']);
$wishlist = wishlist_products();
$pdo = db();
$notice = '';
$error = '';
$addresses = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $label = trim($_POST['label'] ?? 'Home');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $deliveryZoneId = (int) ($_POST['delivery_zone_id'] ?? 0);

    if ($address === '') {
        $error = 'Please enter a delivery address.';
    } elseif ($pdo) {
        try {
            $pdo->prepare('UPDATE customer_addresses SET is_default = 0 WHERE user_id = :user_id')->execute(['user_id' => $user['id']]);
            $stmt = $pdo->prepare('INSERT INTO customer_addresses (user_id, label, phone, address, delivery_zone_id, is_default) VALUES (:user_id, :label, :phone, :address, :delivery_zone_id, 1)');
            $stmt->execute([
                'user_id' => $user['id'],
                'label' => $label,
                'phone' => $phone,
                'address' => $address,
                'delivery_zone_id' => $deliveryZoneId ?: null,
            ]);
            $notice = 'Address saved as your default delivery address.';
        } catch (PDOException) {
            $error = 'Address storage is not ready yet. Import database/professional-upgrade.sql.';
        }
    } else {
        $notice = 'Address form is ready. Connect the database to save addresses permanently.';
    }
}

if ($pdo) {
    try {
        $stmt = $pdo->prepare('SELECT ca.*, dz.location_name FROM customer_addresses ca LEFT JOIN delivery_zones dz ON dz.id = ca.delivery_zone_id WHERE ca.user_id = :user_id ORDER BY ca.is_default DESC, ca.created_at DESC');
        $stmt->execute(['user_id' => $user['id']]);
        $addresses = $stmt->fetchAll();
    } catch (PDOException) {
        $addresses = [];
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Customer dashboard</p>
    <h1>Hello, <?= e($user['name']) ?></h1>
    <p>Manage orders, saved pieces, delivery details, and payment readiness from one place.</p>
</section>

<section class="stats-grid account-stats">
    <div><span>Orders</span><strong><?= count($orders) ?></strong></div>
    <div><span>Inbox</span><strong><?= count($inboxMessages) ?></strong></div>
    <div><span>Wishlist</span><strong><?= count($wishlist) ?></strong></div>
    <div><span>Profile</span><strong><?= e($user['role']) ?></strong></div>
</section>

<section class="account-grid">
    <div class="admin-panel" id="order-history">
        <div class="panel-heading">
            <h2>Order history</h2>
            <a class="btn secondary" href="<?= e(app_url('products.php')) ?>">Shop again</a>
        </div>
        <?php if (!$orders): ?><p class="empty-state">No orders yet. Your first checkout will appear here.</p><?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <article class="order-timeline-card">
                <div class="mini-row">
                    <span>Order #<?= (int) $order['id'] ?> · <?= e(date('M j, Y', strtotime($order['created_at'] ?? 'now'))) ?></span>
                    <strong><?= money((float) $order['total_amount']) ?></strong>
                </div>
                <div class="status-steps">
                    <?php foreach (['New', 'Processing', 'Packed', 'Shipped', 'Ready for pickup'] as $step): ?>
                        <span class="<?= $order['order_status'] === $step ? 'active' : '' ?>"><?= e($step) ?></span>
                    <?php endforeach; ?>
                </div>
                <p><?= e($order['payment_method'] ?? 'Pay on delivery') ?> · <?= e($order['payment_status'] ?? 'Pending') ?></p>
                <a class="text-btn" href="<?= e(app_url('invoice.php?id=' . (int) $order['id'])) ?>">View invoice</a>
            </article>
        <?php endforeach; ?>
    </div>

    <aside class="summary-card" id="order-inbox">
        <h2>Order inbox</h2>
        <?php if (!$inboxMessages): ?><p class="empty-state">Order updates will appear here when your status changes.</p><?php endif; ?>
        <?php foreach (array_slice($inboxMessages, 0, 6) as $message): ?>
            <div>
                <span><?= e(date('M j, Y g:i A', strtotime($message['created_at'] ?? 'now'))) ?></span>
                <strong><?= e($message['subject']) ?></strong>
                <p><?= e($message['message']) ?></p>
                <?php if (!empty($message['order_id'])): ?><a class="text-btn" href="<?= e(app_url('invoice.php?id=' . (int) $message['order_id'])) ?>">Order #<?= (int) $message['order_id'] ?></a><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </aside>
</section>

<section class="account-grid">
    <aside class="summary-card" id="delivery-address">
        <h2>Delivery address</h2>
        <?php if ($notice): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <form class="compact-form" method="post">
            <?= csrf_field() ?>
            <label>Label <input name="label" value="Home"></label>
            <label>Phone <input name="phone"></label>
            <label>Address <textarea name="address" required></textarea></label>
            <label>Delivery zone
                <select name="delivery_zone_id">
                    <option value="">Select zone</option>
                    <?php foreach (delivery_zones() as $zone): ?>
                        <option value="<?= (int) $zone['id'] ?>"><?= e($zone['location_name']) ?> - <?= money((float) $zone['fee']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn primary full" type="submit">Save address</button>
        </form>
        <?php foreach (array_slice($addresses, 0, 2) as $address): ?>
            <div>
                <span><?= e($address['label']) ?> <?= (int) $address['is_default'] === 1 ? '(Default)' : '' ?></span>
                <strong><?= e($address['location_name'] ?? 'Zone not set') ?></strong>
            </div>
        <?php endforeach; ?>
    </aside>
</section>

<section class="section" id="wishlist">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Wishlist</p>
            <h2>Saved pieces</h2>
        </div>
    </div>
    <?php if (!$wishlist): ?><p class="empty-state">No saved products yet. Use “Save to wishlist” on product pages.</p><?php endif; ?>
    <div class="product-grid">
        <?php foreach ($wishlist as $product): ?>
            <article class="product-card">
                <a href="<?= e(product_url($product)) ?>">
                    <img src="<?= e(media_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                </a>
                <div class="product-body">
                    <span><?= e($product['category']) ?></span>
                    <h3><?= e($product['name']) ?></h3>
                    <div class="product-meta">
                        <strong><?= money(product_price($product)) ?></strong>
                        <a class="text-btn" href="<?= e(product_url($product)) ?>">Buy now</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
