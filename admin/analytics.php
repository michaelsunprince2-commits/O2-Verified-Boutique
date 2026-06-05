<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();

$analytics = admin_analytics();
$salesByDay = $analytics['sales_by_day'];
$topProducts = $analytics['top_products'];
$bestCustomers = $analytics['best_customers'];
$totalRevenue = array_sum(array_map(fn (array $row): float => (float) $row['revenue'], $salesByDay));
$totalOrders = array_sum(array_map(fn (array $row): int => (int) $row['order_count'], $salesByDay));

$pageTitle = 'Sales Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Admin</p>
    <h1>Sales dashboard</h1>
    <p>Track O2 VERIFIED BOUTIQUE sales by day, top inventory items, and highest-value customers.</p>
</section>

<section class="stats-grid">
    <div><span>14-day revenue</span><strong><?= money($totalRevenue) ?></strong></div>
    <div><span>14-day orders</span><strong><?= (int) $totalOrders ?></strong></div>
    <div><span>Avg order</span><strong><?= $totalOrders > 0 ? money($totalRevenue / $totalOrders) : money(0) ?></strong></div>
</section>

<section class="admin-grid">
    <div class="admin-panel">
        <h2>Sales by day</h2>
        <?php if (!$salesByDay): ?><p class="empty-state">No sales data yet.</p><?php endif; ?>
        <?php foreach ($salesByDay as $row): ?>
            <div class="metric-row">
                <span><?= e(date('M j', strtotime($row['sale_date']))) ?></span>
                <strong><?= money((float) $row['revenue']) ?></strong>
                <small><?= (int) $row['order_count'] ?> orders</small>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="admin-panel">
        <h2>Top products</h2>
        <?php if (!$topProducts): ?><p class="empty-state">No item sales yet.</p><?php endif; ?>
        <?php foreach ($topProducts as $product): ?>
            <div class="mini-row">
                <span><?= e($product['name'] ?? 'Deleted product') ?> · <?= (int) $product['quantity_sold'] ?> sold</span>
                <strong><?= money((float) $product['revenue']) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="admin-panel">
        <h2>Best customers</h2>
        <?php if (!$bestCustomers): ?><p class="empty-state">No customer sales yet.</p><?php endif; ?>
        <?php foreach ($bestCustomers as $customer): ?>
            <div class="mini-row">
                <span><?= e($customer['customer_name']) ?> · <?= (int) $customer['orders_count'] ?> orders</span>
                <strong><?= money((float) $customer['lifetime_spend']) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
