<?php
$pageTitle = 'O2 VERIFIED BOUTIQUE';
$pageDescription = 'Order premium men\'s fashion, luxury accessories, and grooming essentials with fast local delivery.';
require_once __DIR__ . '/includes/header.php';
$featured = array_slice(all_products(), 0, 6);
$bestSellers = array_slice(all_products(null, null, ['sort' => 'rating']), 0, 4);
?>

<section class="hero premium-hero">
    <div class="hero-copy">
        <p class="eyebrow">Luxury, grooming, and men&apos;s fashion</p>
        <h1>O2 VERIFIED BOUTIQUE</h1>
        <p>Premium online ordering for men who want refined fashion, grooming essentials, and luxury accessories delivered with speed and care.</p>
        <div class="hero-actions">
            <a class="btn primary" href="products.php">Start ordering</a>
            <a class="btn secondary" href="track-order.php">Track an order</a>
        </div>
        <div class="hero-metrics" aria-label="Store highlights">
            <span><strong>3</strong> departments</span>
            <span><strong>24h</strong> city delivery</span>
            <span><strong>4.9</strong> service rating</span>
        </div>
    </div>
</section>

<section class="department-band">
    <a href="products.php?category=Men%27s%20Fashion">
        <span>01</span>
        <strong>Men&apos;s Fashion</strong>
        <p>Tailored shirts, co-ords, loafers, native wear, and polished weekend pieces.</p>
    </a>
    <a href="products.php?category=Luxury%20Accessories">
        <span>02</span>
        <strong>Luxury Accessories</strong>
        <p>Watches, perfumes, leather goods, gift sets, and executive finishing touches.</p>
    </a>
    <a href="products.php?category=Grooming">
        <span>03</span>
        <strong>Grooming</strong>
        <p>Beard care, fragrance, skin care, and clean daily essentials for polished routines.</p>
    </a>
</section>

<section class="section">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Featured collection</p>
            <h2>Order the essentials of a sharper lifestyle</h2>
        </div>
        <a href="products.php">View catalog</a>
    </div>
    <div class="product-grid">
        <?php foreach ($featured as $product): ?>
            <article class="product-card">
                <?php if ((int) $product['stock_quantity'] <= 5): ?><span class="stock-flag">Only <?= (int) $product['stock_quantity'] ?> left</span><?php endif; ?>
                <a href="<?= e(product_url($product)) ?>">
                    <img src="<?= e(media_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                </a>
                <div class="product-body">
                    <span><?= e($product['category']) ?></span>
                    <h3><?= e($product['name']) ?></h3>
                    <p><?= e($product['description']) ?></p>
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

<section class="luxury-band">
    <div>
        <p class="eyebrow">Top-tier service</p>
        <h2>One checkout for wardrobe, grooming, fragrance, and gifts</h2>
        <p>Customers can browse by department, add mixed items to cart, choose delivery zones, pay securely, and track every order from confirmation to completion.</p>
    </div>
    <div class="service-grid">
        <span>Verified inventory</span>
        <span>Fast delivery</span>
        <span>Order tracking</span>
        <span>Customer support</span>
    </div>
</section>

<section class="section editorial-section">
    <div class="editorial-image" role="img" aria-label="Professional men's lifestyle shopping"></div>
    <div>
        <p class="eyebrow">Curated for men</p>
        <h2>A professional store experience from first click to final delivery</h2>
        <p>O2 VERIFIED BOUTIQUE is designed for practical luxury: clear product information, smart filtering, transparent pricing, delivery fees, customer accounts, admin order tracking, and sales reporting.</p>
        <div class="feature-list compact">
            <a href="products.php?category=Men%27s%20Fashion">Shop fashion</a>
            <a href="products.php?category=Grooming">Shop grooming</a>
            <a href="products.php?category=Luxury%20Accessories">Browse luxury</a>
            <a href="support.php">Contact support</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Best sellers</p>
            <h2>Customer favorites</h2>
        </div>
        <a href="products.php?sort=rating">Shop top rated</a>
    </div>
    <div class="collection-strip">
        <?php foreach ($bestSellers as $product): ?>
            <a class="collection-tile" href="<?= e(product_url($product)) ?>">
                <img src="<?= e(media_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                <span><?= e($product['name']) ?></span>
                <strong><?= money(product_price($product)) ?></strong>
                <?php if (product_has_sale($product)): ?><small>Was <?= money((float) $product['price']) ?></small><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="feature-band">
    <div>
        <h2>Built for serious online ordering</h2>
        <p>Inventory management, customer messages, delivery fees, payments, coupons, order tracking, and sales analytics are all available from the admin dashboard.</p>
    </div>
    <div class="feature-list">
        <a href="products.php">Catalog</a>
        <a href="cart.php">Cart</a>
        <a href="track-order.php">Track order</a>
        <a href="account.php">Account</a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
