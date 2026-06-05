<?php
$pageTitle = 'Shopping Cart';
require_once __DIR__ . '/includes/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['product_id'] ?? 0);
    $couponNotice = '';

    if ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
    }

    if ($action === 'coupon') {
        $code = strtoupper(trim($_POST['coupon_code'] ?? ''));
        $coupon = find_coupon($code);

        if ($coupon && coupon_discount($coupon, cart_total()) > 0) {
            $_SESSION['coupon_code'] = $coupon['code'];
        } else {
            unset($_SESSION['coupon_code']);
            $_SESSION['coupon_error'] = 'That promo code is invalid or the cart does not meet the minimum order.';
        }
    }

    if ($action === 'remove_coupon') {
        unset($_SESSION['coupon_code']);
    }

    if ($action === 'update') {
        $quantity = max(0, (int) ($_POST['quantity'] ?? 0));
        if ($quantity === 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id] = $quantity;
        }
    }

    header('Location: ' . app_url('cart.php'));
    exit;
}

$items = cart_items();
$coupon = active_cart_coupon();
$couponError = $_SESSION['coupon_error'] ?? '';
unset($_SESSION['coupon_error']);
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Shopping cart</p>
    <h1>Your selected items</h1>
</section>

<section class="cart-layout">
    <div class="cart-lines">
        <?php if (!$items): ?>
            <p class="empty-state">Your cart is empty. <a href="<?= e(app_url('products.php')) ?>">Browse products</a>.</p>
        <?php endif; ?>
        <?php foreach ($items as $item): ?>
            <article class="cart-item">
                <img src="<?= e(media_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                <div>
                    <h3><?= e($item['name']) ?></h3>
                    <p>
                        <?= money((float) $item['effective_price']) ?> each
                        <?php if (product_has_sale($item)): ?><span class="old-price"><?= money((float) $item['price']) ?></span><?php endif; ?>
                    </p>
                    <?php if (($item['selected_size'] ?? '') || ($item['selected_color'] ?? '')): ?>
                        <p class="hint">Size <?= e($item['selected_size'] ?: 'Any') ?> · Color <?= e($item['selected_color'] ?: 'Any') ?></p>
                    <?php endif; ?>
                </div>
                <form method="post" class="quantity-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="number" name="quantity" min="0" value="<?= (int) $item['quantity'] ?>">
                    <button type="submit">Update</button>
                </form>
                <strong><?= money((float) $item['line_total']) ?></strong>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                    <input type="hidden" name="action" value="remove">
                    <button class="icon-btn" type="submit" aria-label="Remove item">×</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
    <aside class="summary-card">
        <h2>Order summary</h2>
        <?php if ($couponError): ?><div class="notice error"><?= e($couponError) ?></div><?php endif; ?>
        <div><span>Subtotal</span><strong><?= money(cart_total()) ?></strong></div>
        <div><span>Discount <?= $coupon ? '(' . e($coupon['code']) . ')' : '' ?></span><strong>-<?= money(cart_discount()) ?></strong></div>
        <div><span>Delivery</span><strong>Calculated later</strong></div>
        <form class="compact-form" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="coupon">
            <label>Promo code <input name="coupon_code" value="<?= e($_SESSION['coupon_code'] ?? '') ?>" placeholder="WELCOME10"></label>
            <button class="btn secondary full" type="submit">Apply promo</button>
        </form>
        <?php if ($coupon): ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove_coupon">
                <button class="text-btn" type="submit">Remove promo</button>
            </form>
        <?php endif; ?>
        <a class="btn primary full" href="<?= e(app_url('checkout.php')) ?>">Checkout</a>
    </aside>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
