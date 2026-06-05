<?php
$pageTitle = 'Shop Premium Departments';
$pageDescription = 'Browse men\'s fashion, luxury accessories, and grooming products available for online ordering.';
require_once __DIR__ . '/includes/header.php';

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$filters = [
    'min_price' => trim($_GET['min_price'] ?? ''),
    'max_price' => trim($_GET['max_price'] ?? ''),
    'size' => trim($_GET['size'] ?? ''),
    'color' => trim($_GET['color'] ?? ''),
    'sort' => trim($_GET['sort'] ?? 'newest'),
];
$products = all_products($search ?: null, $category ?: null, $filters);
$categories = product_categories();
$filterOptions = product_filter_options();
?>

<section class="page-intro compact">
    <p class="eyebrow">Online ordering</p>
    <h1>Shop premium departments</h1>
    <p>Filter men&apos;s fashion, luxury accessories, and grooming essentials by category, size, color, price, or rating.</p>
</section>

<section class="toolbar">
    <form class="filter-form" method="get">
        <input type="search" name="search" placeholder="Search fashion, grooming, luxury" value="<?= e($search) ?>">
        <select name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $item): ?>
                <option value="<?= e($item) ?>" <?= $category === $item ? 'selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="size">
            <option value="">All sizes</option>
            <?php foreach ($filterOptions['sizes'] as $item): ?>
                <option value="<?= e($item) ?>" <?= $filters['size'] === $item ? 'selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="color">
            <option value="">All colors</option>
            <?php foreach ($filterOptions['colors'] as $item): ?>
                <option value="<?= e($item) ?>" <?= $filters['color'] === $item ? 'selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="min_price" min="0" placeholder="Min price" value="<?= e($filters['min_price']) ?>">
        <input type="number" name="max_price" min="0" placeholder="Max price" value="<?= e($filters['max_price']) ?>">
        <select name="sort">
            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
            <option value="price_low" <?= $filters['sort'] === 'price_low' ? 'selected' : '' ?>>Price: low to high</option>
            <option value="price_high" <?= $filters['sort'] === 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
            <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Top rated</option>
        </select>
        <button class="btn primary" type="submit">Filter</button>
    </form>
</section>

<section class="section">
    <?php if (!$products): ?>
        <p class="empty-state">No items match your search yet.</p>
    <?php endif; ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <article class="product-card">
                <?php if ((int) $product['stock_quantity'] <= 5): ?><span class="stock-flag">Only <?= (int) $product['stock_quantity'] ?> left</span><?php endif; ?>
                <a href="<?= e(product_url($product)) ?>">
                    <img src="<?= e(media_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                </a>
                <div class="product-body">
                    <span><?= e($product['category']) ?> · <?= e((string) ($product['rating'] ?? '4.8')) ?> rating</span>
                    <h3><?= e($product['name']) ?></h3>
                    <p><?= e($product['description']) ?></p>
                    <div class="chip-row">
                        <?php foreach (array_slice(list_from_csv($product['tags'] ?? ''), 0, 3) as $tag): ?>
                            <small><?= e($tag) ?></small>
                        <?php endforeach; ?>
                    </div>
                    <div class="product-meta">
                        <div class="price-stack">
                            <?php if (product_has_sale($product)): ?>
                                <span>Deal price</span>
                                <strong><?= money(product_price($product)) ?></strong>
                                <small>Original <?= money((float) $product['price']) ?></small>
                            <?php else: ?>
                                <span>Price</span>
                                <strong><?= money((float) $product['price']) ?></strong>
                            <?php endif; ?>
                        </div>
                        <a class="text-btn" href="<?= e(product_url($product)) ?>">Order</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
