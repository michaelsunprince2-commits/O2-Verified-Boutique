<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();

$pdo = db();
$customers = [];
$selectedEmail = trim($_GET['email'] ?? '');
$customerOrders = [];
$addresses = [];

if ($pdo) {
    try {
        $customers = $pdo->query('SELECT email, MAX(customer_name) customer_name, MAX(phone) phone, COUNT(*) orders_count, SUM(total_amount) lifetime_spend, MAX(created_at) last_order_at FROM orders GROUP BY email ORDER BY lifetime_spend DESC')->fetchAll();
        if ($selectedEmail !== '') {
            $stmt = $pdo->prepare('SELECT * FROM orders WHERE email = :email ORDER BY created_at DESC');
            $stmt->execute(['email' => $selectedEmail]);
            $customerOrders = $stmt->fetchAll();

            $userStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $userStmt->execute(['email' => $selectedEmail]);
            $userId = (int) $userStmt->fetchColumn();
            if ($userId > 0) {
                $addressStmt = $pdo->prepare('SELECT ca.*, dz.location_name FROM customer_addresses ca LEFT JOIN delivery_zones dz ON dz.id = ca.delivery_zone_id WHERE ca.user_id = :user_id ORDER BY ca.is_default DESC, ca.created_at DESC');
                $addressStmt->execute(['user_id' => $userId]);
                $addresses = $addressStmt->fetchAll();
            }
        }
    } catch (PDOException) {
        $customers = [];
    }
}

$pageTitle = 'Customer Management';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Admin</p>
    <h1>Customers</h1>
    <p>View customer order history, saved addresses, and lifetime spending.</p>
</section>

<section class="admin-grid">
    <div class="admin-panel">
        <h2>Customer list</h2>
        <?php if (!$customers): ?><p class="empty-state">No customers with orders yet.</p><?php endif; ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Customer</th><th>Orders</th><th>Lifetime spend</th><th>Last order</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><?= e($customer['customer_name']) ?><br><span class="hint"><?= e($customer['email']) ?></span></td>
                            <td><?= (int) $customer['orders_count'] ?></td>
                            <td><?= money((float) $customer['lifetime_spend']) ?></td>
                            <td><?= e(date('M j, Y', strtotime($customer['last_order_at']))) ?></td>
                            <td><a class="text-btn" href="customers.php?email=<?= urlencode($customer['email']) ?>">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="summary-card">
        <h2>Customer profile</h2>
        <?php if ($selectedEmail === ''): ?>
            <p>Select a customer to see addresses and order history.</p>
        <?php else: ?>
            <p><strong><?= e($selectedEmail) ?></strong></p>
            <div><span>Orders</span><strong><?= count($customerOrders) ?></strong></div>
            <div><span>Spend</span><strong><?= money(array_sum(array_map(fn (array $order): float => (float) $order['total_amount'], $customerOrders))) ?></strong></div>
            <h3>Addresses</h3>
            <?php if (!$addresses): ?><p class="hint">No saved address for this registered customer.</p><?php endif; ?>
            <?php foreach ($addresses as $address): ?>
                <p><?= e($address['label']) ?>: <?= e($address['address']) ?> <?= !empty($address['location_name']) ? '(' . e($address['location_name']) . ')' : '' ?></p>
            <?php endforeach; ?>
        <?php endif; ?>
    </aside>
</section>

<?php if ($selectedEmail !== ''): ?>
    <section class="section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Orders</p>
                <h2>Order history</h2>
            </div>
        </div>
        <div class="table-wrap admin-panel">
            <table>
                <thead><tr><th>Order</th><th>Status</th><th>Payment</th><th>Total</th><th>Date</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($customerOrders as $order): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= e($order['order_status']) ?></td>
                            <td><?= e($order['payment_status']) ?></td>
                            <td><?= money((float) $order['total_amount']) ?></td>
                            <td><?= e(date('M j, Y', strtotime($order['created_at']))) ?></td>
                            <td><a class="text-btn" href="../invoice.php?id=<?= (int) $order['id'] ?>">Invoice</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
