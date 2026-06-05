<?php
require_once __DIR__ . '/db.php';
$user = current_user();
$cartCount = array_sum($_SESSION['cart'] ?? []);
$profileImage = '';
if ($user) {
    $profileImage = trim((string) ($user['profile_image'] ?? ''));
    $pdoForProfile = function_exists('db') ? db() : null;
    if ($pdoForProfile) {
        try {
            $stmt = $pdoForProfile->prepare('SELECT profile_image FROM users WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $user['id']]);
            $storedProfileImage = trim((string) $stmt->fetchColumn());
            if ($storedProfileImage !== '') {
                $profileImage = $storedProfileImage;
                $_SESSION['user']['profile_image'] = $storedProfileImage;
            }
        } catch (Throwable) {
            // Profile images are optional until the latest schema is imported.
        }
    }
}
$metaTitle = $pageTitle ?? APP_NAME;
$metaDescription = $pageDescription ?? 'Order premium men\'s fashion, luxury accessories, and grooming essentials from O2 VERIFIED BOUTIQUE.';
$defaultLogo = app_url('uploads/o2-verified-logo-transparent.png');
$metaImage = media_url($pageImage ?? $defaultLogo);
$canonicalUrl = $canonicalUrl ?? app_url(ltrim(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? 'index.php'), '/'));
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($metaTitle) ?></title>
    <meta name="description" content="<?= e(meta_description($metaDescription)) ?>">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta property="og:site_name" content="<?= e(APP_NAME) ?>">
    <meta property="og:title" content="<?= e($metaTitle) ?>">
    <meta property="og:description" content="<?= e(meta_description($metaDescription)) ?>">
    <meta property="og:image" content="<?= e($metaImage) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:type" content="<?= isset($product) ? 'product' : 'website' ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($metaTitle) ?>">
    <meta name="twitter:description" content="<?= e(meta_description($metaDescription)) ?>">
    <meta name="twitter:image" content="<?= e($metaImage) ?>">
    <link rel="icon" href="<?= e(app_url('uploads/o2-verified-logo-transparent.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css?v=' . filemtime(__DIR__ . '/../assets/css/style.css'))) ?>">
    <script>
        document.documentElement.dataset.theme = localStorage.getItem('o2-theme') || 'light';
    </script>
</head>

<body>
    <header class="site-header">
        <a class="brand" href="<?= e(app_url('index.php')) ?>">
            <img class="brand-logo" src="<?= e(app_url('uploads/o2-verified-logo-transparent.png')) ?>" alt="<?= e(APP_NAME) ?> logo">
            <span class="brand-rotator" aria-label="O2 VERIFIED BOUTIQUE">
                <span>O2 VERIFIED BOUTIQUE</span>
                <span>Luxury Ordering</span>
                <span>Men&apos;s Fashion</span>
                <span>Grooming Essentials</span>
            </span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Toggle menu">☰</button>
        <button class="theme-toggle" type="button" aria-label="Switch to dark mode" data-theme-toggle>
            <span class="theme-icon light" aria-hidden="true">☀</span>
            <span class="theme-icon dark" aria-hidden="true">◐</span>
            <span data-theme-label>Light</span>
        </button>
        <nav class="nav">
            <a href="<?= e(app_url('index.php')) ?>">Home</a>
            <a href="<?= e(app_url('products.php')) ?>">Shop</a>
            <a href="<?= e(app_url('gallery.php')) ?>">Gallery</a>
            <a href="<?= e(app_url('support.php')) ?>">Support</a>
            <a href="<?= e(app_url('cart.php')) ?>">Cart <span class="cart-pill"><?= (int) $cartCount ?></span></a>
            <?php if ($user): ?>
                <div class="nav-menu icon-menu">
                    <button class="hamburger-button" type="button" aria-expanded="false" aria-label="Open account menu">
                        <?php if ($profileImage !== ''): ?>
                            <img class="account-avatar" src="<?= e(media_url($profileImage)) ?>" alt="<?= e($user['name']) ?> profile picture">
                        <?php else: ?>
                            <span class="account-avatar placeholder" aria-hidden="true"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="nav-dropdown">
                        <?php if (is_admin()): ?>
                            <span class="nav-dropdown-label">Admin</span>
                            <a href="<?= e(app_url('admin/index.php')) ?>">Dashboard</a>
                            <a href="<?= e(app_url('admin/products.php')) ?>">Inventory</a>
                            <a href="<?= e(app_url('admin/orders.php')) ?>">Order tracking</a>
                            <a href="<?= e(app_url('admin/messages.php')) ?>">Customer messages</a>
                            <a href="<?= e(app_url('admin/customers.php')) ?>">Customer records</a>
                            <a href="<?= e(app_url('admin/analytics.php')) ?>">Sales dashboard</a>
                            <a href="<?= e(app_url('admin/coupons.php')) ?>">Coupons</a>
                            <a href="<?= e(app_url('admin/delivery-fees.php')) ?>">Delivery fees</a>
                            <a href="<?= e(app_url('products.php')) ?>">View storefront</a>
                            <a href="<?= e(app_url('profile.php')) ?>">Admin profile</a>
                        <?php else: ?>
                            <span class="nav-dropdown-label">Customer account</span>
                            <a href="<?= e(app_url('account.php')) ?>">Dashboard</a>
                            <a href="<?= e(app_url('profile.php')) ?>">Profile and settings</a>
                            <a href="<?= e(app_url('account.php#order-history')) ?>">Order history</a>
                            <a href="<?= e(app_url('account.php#order-inbox')) ?>">Messages</a>
                            <a href="<?= e(app_url('account.php#wishlist')) ?>">Wishlist</a>
                            <a href="<?= e(app_url('account.php#delivery-address')) ?>">Delivery settings</a>
                            <a href="<?= e(app_url('customer-payments.php')) ?>">Payments</a>
                            <a href="<?= e(app_url('track-order.php')) ?>">Track order</a>
                            <a href="<?= e(app_url('support.php')) ?>">Support center</a>
                        <?php endif; ?>
                        <a href="<?= e(app_url('logout.php')) ?>">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= e(app_url('login.php')) ?>">Login</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
