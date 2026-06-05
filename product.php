<?php
require_once __DIR__ . '/includes/db.php';

$id = (int) ($_GET['id'] ?? 0);
$product = find_product($id);
$notice = '';
$error = '';

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<section class="page-intro compact"><h1>Product not found</h1><p>This item is not available.</p></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'cart';

    if ($action === 'wishlist') {
        toggle_wishlist($id);
        header('Location: ' . product_url($product));
        exit;
    }

    if ($action === 'review') {
        $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
        $comment = trim($_POST['comment'] ?? '');
        $name = current_user()['name'] ?? trim($_POST['customer_name'] ?? 'Customer');
        $pdo = db();

        if ($comment === '') {
            $error = 'Please write a short review before submitting.';
        } elseif ($pdo) {
            try {
                $stmt = $pdo->prepare('INSERT INTO product_reviews (product_id, user_id, customer_name, rating, comment) VALUES (:product_id, :user_id, :customer_name, :rating, :comment)');
                $stmt->execute([
                    'product_id' => $id,
                    'user_id' => current_user()['id'] ?? null,
                    'customer_name' => $name,
                    'rating' => $rating,
                    'comment' => $comment,
                ]);
                $notice = 'Thank you. Your review has been published.';
            } catch (PDOException) {
                $error = 'Review storage is not ready yet. Import database/professional-upgrade.sql.';
            }
        } else {
            $notice = 'Review captured in demo mode. Connect the database to store it permanently.';
        }
    } else {
        $quantity = max(1, (int) ($_POST['quantity'] ?? 1));
        $availableStock = max(1, (int) ($product['stock_quantity'] ?? 1));
        $quantity = min($quantity, $availableStock);
        $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + $quantity;
        $_SESSION['cart_meta'][$id] = [
            'size' => trim($_POST['size'] ?? ''),
            'color' => trim($_POST['color'] ?? ''),
        ];
        header('Location: ' . app_url('cart.php'));
        exit;
    }
}

$pageTitle = $product['name'] . ' | ' . APP_NAME;
$pageDescription = $product['description'];
$pageImage = media_url($product['image']);
$canonicalUrl = product_url($product);
$reviews = product_reviews($id);
$related = array_values(array_filter(all_products(null, $product['category']), fn (array $item): bool => (int) $item['id'] !== $id));
require_once __DIR__ . '/includes/header.php';
?>

<section class="product-detail">
    <div class="product-gallery">
        <img class="main-product-image" src="<?= e(media_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
        <div class="thumb-strip">
            <?php foreach (product_images($product) as $image): ?>
                <img src="<?= e(media_url($image)) ?>" alt="<?= e($product['name']) ?>">
            <?php endforeach; ?>
        </div>
    </div>
    <div>
        <p class="eyebrow"><?= e($product['category']) ?></p>
        <h1><?= e($product['name']) ?></h1>
        <p><?= e($product['description']) ?></p>
        <div class="chip-row">
            <?php foreach (list_from_csv($product['tags'] ?? '') as $tag): ?>
                <small><?= e($tag) ?></small>
            <?php endforeach; ?>
        </div>
        <div class="detail-price">
            <?php if (product_has_sale($product)): ?>
                <span>Sale price</span>
                <strong class="price"><?= money(product_price($product)) ?></strong>
                <small>Original price <?= money((float) $product['price']) ?></small>
            <?php else: ?>
                <span>Price</span>
                <strong class="price"><?= money((float) $product['price']) ?></strong>
            <?php endif; ?>
        </div>
        <div class="product-facts">
            <div><span>Stock</span><strong><?= (int) $product['stock_quantity'] > 0 ? (int) $product['stock_quantity'] . ' available' : 'Out of stock' ?></strong></div>
            <div><span>Fabric</span><strong><?= e($product['fabric']) ?></strong></div>
            <div><span>Care</span><strong><?= e($product['care_instructions']) ?></strong></div>
        </div>
        <?php if ($notice): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <form class="add-cart" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cart">
            <label>
                Size
                <select name="size" required>
                    <?php foreach (list_from_csv($product['sizes'] ?? '') as $size): ?>
                        <option value="<?= e($size) ?>"><?= e($size) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Color
                <select name="color" required>
                    <?php foreach (list_from_csv($product['colors'] ?? '') as $color): ?>
                        <option value="<?= e($color) ?>"><?= e($color) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Quantity
                <input type="number" name="quantity" min="1" max="<?= max(1, (int) $product['stock_quantity']) ?>" value="1">
            </label>
            <button class="btn primary" type="submit" <?= (int) $product['stock_quantity'] <= 0 ? 'disabled' : '' ?>>Add to cart</button>
        </form>
        <form method="post" class="inline-action">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="wishlist">
            <button class="btn secondary" type="submit"><?= is_wishlisted($id) ? 'Saved to wishlist' : 'Save to wishlist' ?></button>
        </form>
        <div class="review-box">
            <strong>Customer rating: <?= e((string) ($product['rating'] ?? '4.8')) ?>/5</strong>
            <p>Customers love the quality, finish, and reliable delivery experience.</p>
        </div>
    </div>
</section>

<section class="section product-aftercare">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Reviews</p>
            <h2>What customers say</h2>
        </div>
    </div>
    <div class="review-grid">
        <?php foreach ($reviews as $review): ?>
            <article class="review-card">
                <strong><?= e($review['customer_name']) ?> · <?= (int) $review['rating'] ?>/5</strong>
                <p><?= e($review['comment']) ?></p>
            </article>
        <?php endforeach; ?>
        <form class="panel-form review-form" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="review">
            <?php if (!current_user()): ?><label>Name <input name="customer_name" required></label><?php endif; ?>
            <label>Rating
                <select name="rating">
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Very good</option>
                    <option value="3">3 - Good</option>
                    <option value="2">2 - Fair</option>
                    <option value="1">1 - Poor</option>
                </select>
            </label>
            <label>Review <textarea name="comment" required></textarea></label>
            <button class="btn primary" type="submit">Submit review</button>
        </form>
    </div>
</section>

<?php if ($related): ?>
    <section class="section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Complete the look</p>
                <h2>Related pieces</h2>
            </div>
        </div>
        <div class="product-grid">
            <?php foreach (array_slice($related, 0, 3) as $item): ?>
                <article class="product-card">
                    <a href="<?= e(product_url($item)) ?>">
                        <img src="<?= e(media_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                    </a>
                    <div class="product-body">
                        <span><?= e($item['category']) ?></span>
                        <h3><?= e($item['name']) ?></h3>
                        <div class="product-meta">
                            <div class="price-stack">
                                <span><?= product_has_sale($item) ? 'Sale price' : 'Price' ?></span>
                                <strong><?= money(product_price($item)) ?></strong>
                                <?php if (product_has_sale($item)): ?><small>Original <?= money((float) $item['price']) ?></small><?php endif; ?>
                            </div>
                            <a class="text-btn" href="<?= e(product_url($item)) ?>">View</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
