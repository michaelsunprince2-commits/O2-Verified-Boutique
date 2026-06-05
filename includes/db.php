<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): ?PDO
{
    static $pdo = null;
    static $attempted = false;

    if ($attempted) {
        return $pdo;
    }

    $attempted = true;

    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    } catch (PDOException) {
        $pdo = null;
    }

    return $pdo;
}

function demo_products(): array
{
    return [
        [
            'id' => 1,
            'name' => 'Executive Linen Shirt Set',
            'category' => "Men's Fashion",
            'price' => 48500,
            'sale_price' => 43500,
            'image' => 'https://images.unsplash.com/photo-1516826957135-700dedea698c?auto=format&fit=crop&w=900&q=80',
            'description' => 'A crisp linen shirt and trouser set for refined casual meetings, travel days, and premium weekend styling.',
            'rating' => 4.8,
            'stock_quantity' => 12,
            'sizes' => 'S,M,L,XL',
            'colors' => 'White,Sand,Navy',
            'tags' => 'New arrival,Executive,Ready to wear',
            'fabric' => 'Premium linen blend',
            'care_instructions' => 'Wash cold, hang dry, and steam before wear.',
        ],
        [
            'id' => 2,
            'name' => 'Italian Leather Loafers',
            'category' => "Men's Fashion",
            'price' => 72000,
            'sale_price' => null,
            'image' => 'https://images.unsplash.com/photo-1614252369475-531eba835eb1?auto=format&fit=crop&w=900&q=80',
            'description' => 'Hand-finished leather loafers built for formal outfits, luxury casual looks, and long workdays.',
            'rating' => 4.7,
            'stock_quantity' => 7,
            'sizes' => '40,41,42,43,44,45',
            'colors' => 'Black,Brown,Oxblood',
            'tags' => 'Leather,Formal,Limited stock',
            'fabric' => 'Full grain leather',
            'care_instructions' => 'Clean with a soft cloth and use leather conditioner monthly.',
        ],
        [
            'id' => 3,
            'name' => 'Signature Oud Perfume',
            'category' => 'Luxury Accessories',
            'price' => 36500,
            'sale_price' => 32000,
            'image' => 'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=900&q=80',
            'description' => 'A deep oud fragrance with warm spice, amber, and a long-lasting executive finish.',
            'rating' => 4.9,
            'stock_quantity' => 25,
            'sizes' => '100ml',
            'colors' => 'Amber,Black',
            'tags' => 'Perfume,Giftable,Luxury',
            'fabric' => 'Oud fragrance blend',
            'care_instructions' => 'Store away from heat and direct sunlight.',
        ],
        [
            'id' => 4,
            'name' => 'Luxury Beard Care Hamper',
            'category' => 'Grooming',
            'price' => 34500,
            'sale_price' => null,
            'image' => 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=900&q=80',
            'description' => 'A premium beard care hamper with oil, balm, comb, wash, and fragrance-ready grooming extras.',
            'rating' => 4.6,
            'stock_quantity' => 4,
            'sizes' => 'Standard,Gift box',
            'colors' => 'Black,Gold',
            'tags' => 'Grooming,Giftable,Premium',
            'fabric' => 'Mixed grooming products',
            'care_instructions' => 'Keep sealed after use and store at room temperature.',
        ],
        [
            'id' => 5,
            'name' => 'Automatic Steel Wristwatch',
            'category' => 'Luxury Accessories',
            'price' => 118000,
            'sale_price' => 105000,
            'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80',
            'description' => 'A polished automatic wristwatch with stainless steel bracelet and a bold dress-watch profile.',
            'rating' => 4.9,
            'stock_quantity' => 6,
            'sizes' => '42mm',
            'colors' => 'Silver,Black,Blue',
            'tags' => 'Watch,Executive,Gift',
            'fabric' => 'Stainless steel',
            'care_instructions' => 'Avoid strong magnets and wipe with a microfiber cloth.',
        ],
        [
            'id' => 6,
            'name' => 'Men Grooming Care Kit',
            'category' => 'Grooming',
            'price' => 28500,
            'sale_price' => null,
            'image' => 'https://images.unsplash.com/photo-1608248597279-f99d160bfcbc?auto=format&fit=crop&w=900&q=80',
            'description' => 'Complete grooming set with beard care, body wash, face cleanser, and travel-ready essentials.',
            'rating' => 4.8,
            'stock_quantity' => 18,
            'sizes' => 'Standard',
            'colors' => 'Black',
            'tags' => 'Grooming,Self care,Travel',
            'fabric' => 'Mixed grooming products',
            'care_instructions' => 'Keep sealed after use and store at room temperature.',
        ],
    ];
}

function list_from_csv(?string $value): array
{
    if (!$value) {
        return [];
    }

    return array_values(array_filter(array_map('trim', explode(',', $value)), fn (string $item): bool => $item !== ''));
}

function normalize_product(array $product): array
{
    $product['stock_quantity'] = (int) ($product['stock_quantity'] ?? 9);
    $product['sale_price'] = isset($product['sale_price']) && (float) $product['sale_price'] > 0 ? (float) $product['sale_price'] : null;
    $product['sizes'] = $product['sizes'] ?? 'S,M,L,XL';
    $product['colors'] = $product['colors'] ?? 'Black,Cream,Olive';
    $product['tags'] = $product['tags'] ?? 'Premium,Ready to order';
    $product['fabric'] = $product['fabric'] ?? 'Premium product materials';
    $product['care_instructions'] = $product['care_instructions'] ?? 'Follow the product care instructions supplied with your order.';
    $product['image_alt_1'] = $product['image_alt_1'] ?? $product['image'];
    $product['image_alt_2'] = $product['image_alt_2'] ?? $product['image'];
    return $product;
}

function product_price(array $product): float
{
    $salePrice = $product['sale_price'] ?? null;

    if ($salePrice !== null && (float) $salePrice > 0 && (float) $salePrice < (float) $product['price']) {
        return (float) $salePrice;
    }

    return (float) $product['price'];
}

function product_has_sale(array $product): bool
{
    return product_price($product) < (float) $product['price'];
}

function hidden_public_categories(): array
{
    return ['Premium Groceries'];
}

function demo_coupons(): array
{
    return [
        ['code' => 'WELCOME10', 'type' => 'percent', 'value' => 10, 'minimum_order' => 10000, 'is_active' => 1, 'expires_at' => null],
        ['code' => 'EID5000', 'type' => 'fixed', 'value' => 5000, 'minimum_order' => 30000, 'is_active' => 1, 'expires_at' => null],
    ];
}

function coupon_is_expired(array $coupon): bool
{
    $expiresAt = trim((string) ($coupon['expires_at'] ?? ''));

    if ($expiresAt === '') {
        return false;
    }

    return strtotime($expiresAt . ' 23:59:59') < time();
}

function find_coupon(string $code): ?array
{
    $code = strtoupper(trim($code));

    if ($code === '') {
        return null;
    }

    $pdo = db();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare('SELECT * FROM coupons WHERE code = :code AND is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE())');
            $stmt->execute(['code' => $code]);
            $coupon = $stmt->fetch();
            if ($coupon) {
                return $coupon;
            }
        } catch (PDOException) {
            // Use demo coupons until the upgrade migration is imported.
        }
    }

    foreach (demo_coupons() as $coupon) {
        if ($coupon['code'] === $code && !coupon_is_expired($coupon)) {
            return $coupon;
        }
    }

    return null;
}

function coupon_discount(?array $coupon, float $subtotal): float
{
    if (!$coupon || $subtotal < (float) ($coupon['minimum_order'] ?? 0)) {
        return 0;
    }

    $discount = ($coupon['type'] ?? '') === 'percent'
        ? $subtotal * ((float) $coupon['value'] / 100)
        : (float) $coupon['value'];

    return min($subtotal, max(0, $discount));
}

function active_cart_coupon(): ?array
{
    return find_coupon($_SESSION['coupon_code'] ?? '');
}

function product_images(array $product): array
{
    $images = [
        $product['image'] ?? '',
        $product['image_alt_1'] ?? '',
        $product['image_alt_2'] ?? '',
    ];

    return array_values(array_unique(array_filter($images)));
}

function all_products(?string $search = null, ?string $category = null, array $filters = []): array
{
    $pdo = db();

    if (!$pdo) {
        $products = demo_products();
    } else {
        $sql = 'SELECT * FROM products WHERE is_active = 1';
        $params = [];

        if ($search) {
            $sql .= ' AND (name LIKE :search OR description LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        if ($category) {
            $sql .= ' AND category = :category';
            $params['category'] = $category;
        }

        $sort = $filters['sort'] ?? 'newest';
        $sql .= match ($sort) {
            'price_low' => ' ORDER BY price ASC',
            'price_high' => ' ORDER BY price DESC',
            'rating' => ' ORDER BY rating DESC',
            default => ' ORDER BY created_at DESC',
        };

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();
        } catch (PDOException) {
            $products = demo_products();
        }
    }

    $products = array_map('normalize_product', $products);

    return array_values(array_filter($products, function (array $product) use ($search, $category, $filters): bool {
            if (in_array($product['category'] ?? '', hidden_public_categories(), true)) {
                return false;
            }

            $haystack = strtolower($product['name'] . ' ' . $product['description'] . ' ' . ($product['tags'] ?? ''));
            $matchesSearch = !$search || str_contains($haystack, strtolower($search));
            $matchesCategory = !$category || $product['category'] === $category;
            $matchesMin = !isset($filters['min_price']) || $filters['min_price'] === '' || (float) $product['price'] >= (float) $filters['min_price'];
            $matchesMax = !isset($filters['max_price']) || $filters['max_price'] === '' || (float) $product['price'] <= (float) $filters['max_price'];
            $matchesSize = empty($filters['size']) || in_array($filters['size'], list_from_csv($product['sizes'] ?? ''), true);
            $matchesColor = empty($filters['color']) || in_array($filters['color'], list_from_csv($product['colors'] ?? ''), true);

            return $matchesSearch && $matchesCategory && $matchesMin && $matchesMax && $matchesSize && $matchesColor;
    }));
}

function find_product(int $id): ?array
{
    $pdo = db();

    if (!$pdo) {
        foreach (demo_products() as $product) {
            if ((int) $product['id'] === $id) {
                return normalize_product($product);
            }
        }
        return null;
    }

    try {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id AND is_active = 1');
        $stmt->execute(['id' => $id]);
        $product = $stmt->fetch();
        if ($product && in_array($product['category'] ?? '', hidden_public_categories(), true)) {
            return null;
        }
        return $product ? normalize_product($product) : null;
    } catch (PDOException) {
        foreach (demo_products() as $product) {
            if ((int) $product['id'] === $id) {
                return normalize_product($product);
            }
        }
    }

    return null;
}

function product_categories(): array
{
    $products = all_products();
    $categories = array_unique(array_map(fn (array $product): string => $product['category'], $products));
    sort($categories);
    return $categories;
}

function product_filter_options(): array
{
    $sizes = [];
    $colors = [];

    foreach (all_products() as $product) {
        $sizes = array_merge($sizes, list_from_csv($product['sizes'] ?? ''));
        $colors = array_merge($colors, list_from_csv($product['colors'] ?? ''));
    }

    $sizes = array_values(array_unique($sizes));
    $colors = array_values(array_unique($colors));
    sort($sizes);
    sort($colors);

    return ['sizes' => $sizes, 'colors' => $colors];
}

function cart_items(): array
{
    $cart = $_SESSION['cart'] ?? [];
    $items = [];

    foreach ($cart as $productId => $quantity) {
        $product = find_product((int) $productId);
        if ($product) {
            $product['quantity'] = (int) $quantity;
            $product['selected_size'] = $_SESSION['cart_meta'][$productId]['size'] ?? '';
            $product['selected_color'] = $_SESSION['cart_meta'][$productId]['color'] ?? '';
            $product['effective_price'] = product_price($product);
            $product['line_total'] = $product['effective_price'] * (int) $quantity;
            $items[] = $product;
        }
    }

    return $items;
}

function cart_total(): float
{
    return array_sum(array_column(cart_items(), 'line_total'));
}

function cart_discount(): float
{
    return coupon_discount(active_cart_coupon(), cart_total());
}

function cart_payable_subtotal(): float
{
    return max(0, cart_total() - cart_discount());
}

function demo_delivery_zones(): array
{
    return [
        ['id' => 1, 'location_name' => 'Abuja Central', 'distance_note' => 'Within city center', 'fee' => 2000, 'min_delivery_days' => 1, 'max_delivery_days' => 2],
        ['id' => 2, 'location_name' => 'Gwarinpa', 'distance_note' => 'Medium distance', 'fee' => 3000, 'min_delivery_days' => 2, 'max_delivery_days' => 4],
        ['id' => 3, 'location_name' => 'Kubwa', 'distance_note' => 'Longer distance', 'fee' => 4000, 'min_delivery_days' => 3, 'max_delivery_days' => 5],
    ];
}

function delivery_zones(): array
{
    $pdo = db();

    if (!$pdo) {
        return demo_delivery_zones();
    }

    try {
        return $pdo->query('SELECT * FROM delivery_zones WHERE is_active = 1 ORDER BY location_name')->fetchAll();
    } catch (PDOException) {
        return demo_delivery_zones();
    }
}

function find_delivery_zone(int $id): ?array
{
    foreach (delivery_zones() as $zone) {
        if ((int) $zone['id'] === $id) {
            return $zone;
        }
    }

    return null;
}

function delivery_estimate_days(array $zone): array
{
    $minDays = isset($zone['min_delivery_days']) ? (int) $zone['min_delivery_days'] : 0;
    $maxDays = isset($zone['max_delivery_days']) ? (int) $zone['max_delivery_days'] : 0;

    if ($minDays > 0 && $maxDays >= $minDays) {
        return [$minDays, $maxDays];
    }

    $note = strtolower((string) ($zone['distance_note'] ?? ''));
    $location = strtolower((string) ($zone['location_name'] ?? ''));
    $fee = (float) ($zone['fee'] ?? 0);

    if (str_contains($note, 'long') || str_contains($location, 'kubwa') || $fee >= 4000) {
        return [3, 5];
    }

    if (str_contains($note, 'medium') || str_contains($location, 'gwarinpa') || $fee >= 3000) {
        return [2, 4];
    }

    if (str_contains($note, 'within') || str_contains($location, 'central')) {
        return [1, 2];
    }

    return [2, 5];
}

function add_delivery_days(DateTimeImmutable $date, int $days): DateTimeImmutable
{
    $added = 0;

    while ($added < $days) {
        $date = $date->modify('+1 day');

        if ($date->format('N') !== '7') {
            $added++;
        }
    }

    return $date;
}

function delivery_estimate_range(array $zone): string
{
    [$minDays, $maxDays] = delivery_estimate_days($zone);
    $today = new DateTimeImmutable('today');
    $start = add_delivery_days($today, $minDays);
    $end = add_delivery_days($today, $maxDays);

    return $start->format('M j, Y') . ' - ' . $end->format('M j, Y');
}

function is_wishlisted(int $productId): bool
{
    $user = current_user();
    $pdo = db();

    if ($user && $pdo) {
        try {
            $stmt = $pdo->prepare('SELECT 1 FROM wishlist_items WHERE user_id = :user_id AND product_id = :product_id');
            $stmt->execute(['user_id' => $user['id'], 'product_id' => $productId]);
            return (bool) $stmt->fetchColumn();
        } catch (PDOException) {
            // Fall back to the session wishlist until the upgrade migration is imported.
        }
    }

    return in_array($productId, $_SESSION['wishlist'] ?? [], true);
}

function toggle_wishlist(int $productId): bool
{
    $user = current_user();
    $pdo = db();

    if ($user && $pdo) {
        try {
            if (is_wishlisted($productId)) {
                $stmt = $pdo->prepare('DELETE FROM wishlist_items WHERE user_id = :user_id AND product_id = :product_id');
                $stmt->execute(['user_id' => $user['id'], 'product_id' => $productId]);
                return false;
            }

            $stmt = $pdo->prepare('INSERT IGNORE INTO wishlist_items (user_id, product_id) VALUES (:user_id, :product_id)');
            $stmt->execute(['user_id' => $user['id'], 'product_id' => $productId]);
            return true;
        } catch (PDOException) {
            // Fall back to session storage.
        }
    }

    $_SESSION['wishlist'] = $_SESSION['wishlist'] ?? [];

    if (is_wishlisted($productId)) {
        $_SESSION['wishlist'] = array_values(array_diff($_SESSION['wishlist'], [$productId]));
        return false;
    }

    $_SESSION['wishlist'][] = $productId;
    $_SESSION['wishlist'] = array_values(array_unique(array_map('intval', $_SESSION['wishlist'])));
    return true;
}

function wishlist_products(): array
{
    $user = current_user();
    $pdo = db();

    if ($user && $pdo) {
        try {
            $stmt = $pdo->prepare('SELECT p.* FROM wishlist_items wi INNER JOIN products p ON p.id = wi.product_id WHERE wi.user_id = :user_id AND p.is_active = 1 ORDER BY wi.created_at DESC');
            $stmt->execute(['user_id' => $user['id']]);
            return array_map('normalize_product', $stmt->fetchAll());
        } catch (PDOException) {
            // Fall back to session storage.
        }
    }

    $products = [];

    foreach ($_SESSION['wishlist'] ?? [] as $productId) {
        $product = find_product((int) $productId);
        if ($product) {
            $products[] = $product;
        }
    }

    return $products;
}

function product_reviews(int $productId): array
{
    $pdo = db();

    if (!$pdo) {
        return [
            ['customer_name' => 'Daniel Okafor', 'rating' => 5, 'comment' => 'Excellent quality, neat packaging, and delivery was smooth.'],
            ['customer_name' => 'Musa Bello', 'rating' => 5, 'comment' => 'The product felt premium and matched the photos exactly.'],
        ];
    }

    try {
        $stmt = $pdo->prepare('SELECT * FROM product_reviews WHERE product_id = :product_id AND is_approved = 1 ORDER BY created_at DESC LIMIT 8');
        $stmt->execute(['product_id' => $productId]);
        return $stmt->fetchAll();
    } catch (PDOException) {
        return [];
    }
}

function customer_orders(int $userId, string $email): array
{
    $pdo = db();

    if (!$pdo) {
        return [];
    }

    $stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = :user_id OR email = :email ORDER BY created_at DESC');
    $stmt->execute(['user_id' => $userId, 'email' => $email]);
    return $stmt->fetchAll();
}

function customer_order_notifications(int $userId, string $email): array
{
    $pdo = db();

    if (!$pdo) {
        return [];
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT nl.*, o.user_id, o.email order_email, o.order_status, o.payment_status
             FROM notification_logs nl
             LEFT JOIN orders o ON o.id = nl.order_id
             WHERE nl.order_id IS NOT NULL
               AND nl.channel = "email"
               AND (o.user_id = :user_id OR o.email = :order_email OR nl.recipient = :recipient)
             ORDER BY nl.created_at DESC
             LIMIT 20'
        );
        $stmt->execute([
            'user_id' => $userId,
            'order_email' => $email,
            'recipient' => $email,
        ]);
        return $stmt->fetchAll();
    } catch (PDOException) {
        return [];
    }
}

function subscribe_newsletter(string $email): array
{
    $email = strtolower(trim($email));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Enter a valid email address.'];
    }

    $pdo = db();

    if (!$pdo) {
        return ['ok' => false, 'message' => 'Newsletter signup is not available until the database is connected.'];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO newsletter_subscribers (email) VALUES (:email) ON DUPLICATE KEY UPDATE is_active = 1, unsubscribed_at = NULL');
        $stmt->execute(['email' => $email]);
        return ['ok' => true, 'message' => 'Thank you for subscribing.'];
    } catch (PDOException) {
        return ['ok' => false, 'message' => 'Newsletter storage is not ready yet. Import the latest database/schema.sql.'];
    }
}

function newsletter_subscriber_count(): int
{
    $pdo = db();

    if (!$pdo) {
        return 0;
    }

    try {
        return (int) $pdo->query('SELECT COUNT(*) FROM newsletter_subscribers WHERE is_active = 1')->fetchColumn();
    } catch (PDOException) {
        return 0;
    }
}

function create_password_reset(int $userId): array
{
    $pdo = db();

    if (!$pdo) {
        return [];
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = (new DateTimeImmutable('+1 hour'))->format('Y-m-d H:i:s');

    try {
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = :user_id AND used_at IS NULL')->execute(['user_id' => $userId]);
        $stmt = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)');
        $stmt->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);

        return ['token' => $token, 'expires_at' => $expiresAt];
    } catch (PDOException) {
        return [];
    }
}

function find_password_reset(string $token): ?array
{
    $pdo = db();

    if (!$pdo || $token === '') {
        return null;
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT pr.*, u.email, u.name
             FROM password_resets pr
             INNER JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = :token_hash
               AND pr.used_at IS NULL
               AND pr.expires_at >= NOW()
             LIMIT 1'
        );
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        $reset = $stmt->fetch();
        return $reset ?: null;
    } catch (PDOException) {
        return null;
    }
}

function complete_password_reset(string $token, string $password): bool
{
    $reset = find_password_reset($token);
    $pdo = db();

    if (!$reset || !$pdo || strlen($password) < 6) {
        return false;
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :user_id');
        $stmt->execute([
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'user_id' => $reset['user_id'],
        ]);
        $stmt = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $reset['id']]);
        $pdo->commit();
        return true;
    } catch (PDOException) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

function order_items_for(int $orderId): array
{
    $pdo = db();

    if (!$pdo) {
        return [];
    }

    try {
        $stmt = $pdo->prepare('SELECT oi.*, p.name, p.image FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = :order_id');
        $stmt->execute(['order_id' => $orderId]);
        return $stmt->fetchAll();
    } catch (PDOException) {
        return [];
    }
}

function find_order(int $orderId): ?array
{
    $pdo = db();

    if (!$pdo) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id');
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch();
    return $order ?: null;
}

function find_order_by_reference(string $reference): ?array
{
    $pdo = db();

    if (!$pdo || $reference === '') {
        return null;
    }

    try {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE payment_reference = :reference LIMIT 1');
        $stmt->execute(['reference' => $reference]);
        $order = $stmt->fetch();
        return $order ?: null;
    } catch (PDOException) {
        return null;
    }
}

function update_order_payment(int $orderId, string $status, ?string $reference = null, ?string $gateway = null): void
{
    $pdo = db();

    if (!$pdo) {
        return;
    }

    try {
        $stmt = $pdo->prepare('UPDATE orders SET payment_status = :status, payment_reference = COALESCE(:reference, payment_reference), payment_gateway = COALESCE(:gateway, payment_gateway), paid_at = IF(:status = "Paid", NOW(), paid_at) WHERE id = :id');
        $stmt->execute([
            'status' => $status,
            'reference' => $reference,
            'gateway' => $gateway,
            'id' => $orderId,
        ]);
    } catch (PDOException) {
        $stmt = $pdo->prepare('UPDATE orders SET payment_status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $orderId]);
    }
}

function queue_notification(int $orderId, string $channel, string $recipient, string $subject, string $message, string $status = 'Pending'): void
{
    $pdo = db();

    if (!$pdo) {
        return;
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO notification_logs (order_id, channel, recipient, subject, message, status) VALUES (:order_id, :channel, :recipient, :subject, :message, :status)');
        $stmt->execute([
            'order_id' => $orderId,
            'channel' => $channel,
            'recipient' => $recipient,
            'subject' => $subject,
            'message' => $message,
            'status' => $status,
        ]);
    } catch (PDOException) {
        // Notification logging is optional until the migration is imported.
    }
}

function send_whatsapp_message(string $phone, string $message): bool
{
    if (WHATSAPP_CLOUD_TOKEN === '' || WHATSAPP_PHONE_NUMBER_ID === '') {
        return false;
    }

    if (!function_exists('curl_init')) {
        return false;
    }

    $phone = preg_replace('/\D+/', '', $phone);
    if ($phone === '') {
        return false;
    }

    $ch = curl_init('https://graph.facebook.com/v19.0/' . WHATSAPP_PHONE_NUMBER_ID . '/messages');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . WHATSAPP_CLOUD_TOKEN,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'text',
            'text' => ['body' => $message],
        ]),
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    return $raw !== false && $httpCode >= 200 && $httpCode < 300;
}

function send_customer_notification(array $order, string $event): void
{
    $subjects = [
        'order_placed' => 'Your O2 VERIFIED BOUTIQUE order has been received',
        'payment_confirmed' => 'Your O2 VERIFIED BOUTIQUE payment is confirmed',
        'order_shipped' => 'Your O2 VERIFIED BOUTIQUE order is on the way',
        'order_delivered' => 'Your O2 VERIFIED BOUTIQUE order has been delivered',
    ];
    $subject = $subjects[$event] ?? 'O2 VERIFIED BOUTIQUE order update';
    $message = 'Hello ' . $order['customer_name'] . ', order #' . $order['id'] . ' is now ' . ($order['order_status'] ?? 'New') . '. Total: ' . money((float) $order['total_amount']) . '.';

    $emailSent = false;
    if (filter_var($order['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
        $emailSent = send_email($order['email'], $subject, $message);
        queue_notification((int) $order['id'], 'email', $order['email'], $subject, $message, $emailSent ? 'Sent' : 'Pending');
    }

    if (!empty($order['phone'])) {
        $sent = send_whatsapp_message($order['phone'], $message);
        queue_notification((int) $order['id'], 'whatsapp', $order['phone'], $subject, $message, $sent ? 'Sent' : 'Pending');
    }
}

function paystack_request(string $endpoint, string $method = 'GET', array $payload = []): array
{
    if (PAYSTACK_SECRET_KEY === '') {
        return ['status' => false, 'message' => 'Paystack secret key is not configured.'];
    }

    if (!function_exists('curl_init')) {
        return ['status' => false, 'message' => 'PHP cURL extension is required for Paystack payments.'];
    }

    $ch = curl_init('https://api.paystack.co/' . ltrim($endpoint, '/'));
    $headers = [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json',
    ];

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 30,
    ]);

    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $raw = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['status' => false, 'message' => $error ?: 'Could not reach Paystack.'];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : ['status' => false, 'message' => 'Invalid Paystack response.'];
}

function initialize_paystack_payment(array $order): array
{
    $reference = 'O2VB-' . (int) $order['id'] . '-' . bin2hex(random_bytes(5));
    $response = paystack_request('transaction/initialize', 'POST', [
        'email' => $order['email'],
        'amount' => (int) round((float) $order['total_amount'] * 100),
        'currency' => 'NGN',
        'reference' => $reference,
        'callback_url' => app_url('payment-callback.php'),
        'metadata' => [
            'order_id' => (int) $order['id'],
            'customer_name' => $order['customer_name'],
        ],
    ]);

    if (($response['status'] ?? false) === true) {
        update_order_payment((int) $order['id'], 'Awaiting confirmation', $reference, 'Paystack');
    }

    return $response;
}

function verify_paystack_payment(string $reference): array
{
    return paystack_request('transaction/verify/' . rawurlencode($reference));
}

function admin_analytics(): array
{
    $pdo = db();

    if (!$pdo) {
        return ['sales_by_day' => [], 'top_products' => [], 'best_customers' => []];
    }

    try {
        $sales = $pdo->query('SELECT DATE(created_at) sale_date, COUNT(*) order_count, SUM(total_amount) revenue FROM orders GROUP BY DATE(created_at) ORDER BY sale_date DESC LIMIT 14')->fetchAll();
        $products = $pdo->query('SELECT p.name, SUM(oi.quantity) quantity_sold, SUM(oi.quantity * oi.unit_price) revenue FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id GROUP BY oi.product_id, p.name ORDER BY quantity_sold DESC LIMIT 8')->fetchAll();
        $customers = $pdo->query('SELECT email, customer_name, COUNT(*) orders_count, SUM(total_amount) lifetime_spend FROM orders GROUP BY email, customer_name ORDER BY lifetime_spend DESC LIMIT 8')->fetchAll();
        return ['sales_by_day' => $sales, 'top_products' => $products, 'best_customers' => $customers];
    } catch (PDOException) {
        return ['sales_by_day' => [], 'top_products' => [], 'best_customers' => []];
    }
}
