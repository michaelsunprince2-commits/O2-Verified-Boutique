<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();

$pdo = db();
$notice = '';
$error = '';
$editId = (int) ($_GET['edit'] ?? 0);
$editingProduct = $editId ? find_product($editId) : null;

function uploaded_product_image(string $fallback = ''): string
{
    $imagePath = $fallback;
    $imageUrl = trim($_POST['image_url'] ?? '');
    $image = $_FILES['image'] ?? null;

    if ($image && ($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($image['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The image upload failed. Please try again.');
        }

        if (($image['size'] ?? 0) > 3 * 1024 * 1024) {
            throw new RuntimeException('Product image must be 3MB or smaller.');
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $mimeType = mime_content_type($image['tmp_name']);

        if (!isset($allowedTypes[$mimeType])) {
            throw new RuntimeException('Upload a JPG, PNG, or WEBP image.');
        }

        $uploadDir = dirname(__DIR__) . '/uploads/products';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = 'product-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $allowedTypes[$mimeType];
        $targetPath = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($image['tmp_name'], $targetPath)) {
            throw new RuntimeException('Could not save the uploaded image.');
        }

        return 'uploads/products/' . $fileName;
    }

    if ($imageUrl !== '') {
        if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Enter a valid image URL or upload an image file.');
        }

        $imagePath = $imageUrl;
    }

    if ($imagePath === '') {
        throw new RuntimeException('Upload a product image or enter an image URL.');
    }

    return $imagePath;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    if (!$pdo) {
        $error = 'Database is not connected. Import database/schema.sql first.';
    } else {
        $action = $_POST['action'] ?? 'save';
        $productId = (int) ($_POST['product_id'] ?? 0);

        try {
            if ($action === 'toggle' && $productId > 0) {
                $stmt = $pdo->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = :id');
                $stmt->execute(['id' => $productId]);
                $notice = 'Product visibility updated.';
            } else {
                $existing = $productId ? find_product($productId) : null;
                $imagePath = uploaded_product_image($existing['image'] ?? '');
                $payload = [
                    'name' => trim($_POST['name'] ?? ''),
                    'category' => trim($_POST['category'] ?? ''),
                    'price' => (float) ($_POST['price'] ?? 0),
                    'sale_price' => trim($_POST['sale_price'] ?? '') === '' ? null : (float) $_POST['sale_price'],
                    'image' => $imagePath,
                    'image_alt_1' => trim($_POST['image_alt_1'] ?? '') ?: null,
                    'image_alt_2' => trim($_POST['image_alt_2'] ?? '') ?: null,
                    'description' => trim($_POST['description'] ?? ''),
                    'rating' => (float) ($_POST['rating'] ?? 4.5),
                    'stock_quantity' => (int) ($_POST['stock_quantity'] ?? 0),
                    'sizes' => trim($_POST['sizes'] ?? ''),
                    'colors' => trim($_POST['colors'] ?? ''),
                    'tags' => trim($_POST['tags'] ?? ''),
                    'fabric' => trim($_POST['fabric'] ?? ''),
                    'care_instructions' => trim($_POST['care_instructions'] ?? ''),
                ];

                if ($payload['name'] === '' || $payload['category'] === '' || $payload['price'] <= 0 || $payload['description'] === '') {
                    throw new RuntimeException('Name, category, price, and description are required.');
                }

                if ($productId > 0) {
                    $payload['id'] = $productId;
                    $stmt = $pdo->prepare('UPDATE products SET name = :name, category = :category, price = :price, sale_price = :sale_price, image = :image, image_alt_1 = :image_alt_1, image_alt_2 = :image_alt_2, description = :description, rating = :rating, stock_quantity = :stock_quantity, sizes = :sizes, colors = :colors, tags = :tags, fabric = :fabric, care_instructions = :care_instructions WHERE id = :id');
                    $stmt->execute($payload);
                    $notice = 'Product updated successfully.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO products (name, category, price, sale_price, image, image_alt_1, image_alt_2, description, rating, stock_quantity, sizes, colors, tags, fabric, care_instructions) VALUES (:name, :category, :price, :sale_price, :image, :image_alt_1, :image_alt_2, :description, :rating, :stock_quantity, :sizes, :colors, :tags, :fabric, :care_instructions)');
                    $stmt->execute($payload);
                    $notice = 'Product added successfully.';
                }
            }
        } catch (PDOException) {
            $error = 'Product upgrade fields are not ready. Import database/professional-upgrade.sql.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }
}

$products = all_products();
if ($pdo) {
    try {
        $products = $pdo->query('SELECT * FROM products ORDER BY created_at DESC')->fetchAll();
        $products = array_map('normalize_product', $products);
    } catch (PDOException) {
        $products = all_products();
    }
}

$formProduct = $editingProduct ?: [
    'id' => 0,
    'name' => '',
    'category' => '',
    'price' => '',
    'sale_price' => '',
    'image' => '',
    'image_alt_1' => '',
    'image_alt_2' => '',
    'description' => '',
    'rating' => 4.5,
    'stock_quantity' => 10,
    'sizes' => 'S,M,L,XL',
    'colors' => 'Black,Cream,Olive',
    'tags' => 'New arrival,Premium',
    'fabric' => '',
    'care_instructions' => '',
];

$pageTitle = 'Inventory Management';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Admin</p>
    <h1><?= $editingProduct ? 'Edit inventory item' : 'Inventory management' ?></h1>
</section>

<section class="form-layout">
    <form class="panel-form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <?php if ($notice): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="product_id" value="<?= (int) ($formProduct['id'] ?? 0) ?>">
        <label>Name <input name="name" value="<?= e((string) $formProduct['name']) ?>" required></label>
        <label>Category <input name="category" value="<?= e((string) $formProduct['category']) ?>" required></label>
        <div class="split-fields">
            <label>Price <input type="number" name="price" min="0" step="0.01" value="<?= e((string) $formProduct['price']) ?>" required></label>
            <label>Sale price <input type="number" name="sale_price" min="0" step="0.01" value="<?= e((string) ($formProduct['sale_price'] ?? '')) ?>"></label>
        </div>
        <label>Upload product image <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
        <label>Or image URL <input type="url" name="image_url" value="<?= e((string) $formProduct['image']) ?>" placeholder="https://example.com/product.jpg"></label>
        <label>Gallery image URL 1 <input type="url" name="image_alt_1" value="<?= e((string) ($formProduct['image_alt_1'] ?? '')) ?>"></label>
        <label>Gallery image URL 2 <input type="url" name="image_alt_2" value="<?= e((string) ($formProduct['image_alt_2'] ?? '')) ?>"></label>
        <div class="split-fields">
            <label>Stock quantity <input type="number" name="stock_quantity" min="0" value="<?= (int) $formProduct['stock_quantity'] ?>"></label>
            <label>Sizes <input name="sizes" value="<?= e((string) $formProduct['sizes']) ?>"></label>
        </div>
        <label>Colors <input name="colors" value="<?= e((string) $formProduct['colors']) ?>"></label>
        <label>Tags <input name="tags" value="<?= e((string) $formProduct['tags']) ?>"></label>
        <label>Fabric <input name="fabric" value="<?= e((string) $formProduct['fabric']) ?>"></label>
        <label>Care instructions <input name="care_instructions" value="<?= e((string) $formProduct['care_instructions']) ?>"></label>
        <label>Rating <input type="number" name="rating" min="1" max="5" step="0.1" value="<?= e((string) $formProduct['rating']) ?>"></label>
        <label>Description <textarea name="description" required><?= e((string) $formProduct['description']) ?></textarea></label>
        <button class="btn primary" type="submit"><?= $editingProduct ? 'Update item' : 'Save item' ?></button>
        <?php if ($editingProduct): ?><a class="btn secondary" href="<?= e(app_url('admin/products.php')) ?>">Cancel edit</a><?php endif; ?>
    </form>

    <aside class="summary-card">
        <h2>Inventory controls</h2>
        <p>Upload premium item photos here. Use clear front, detail, and styled images so staff can manage stock with confidence.</p>
        <div><span>Total items</span><strong><?= count($products) ?></strong></div>
        <div><span>Low stock</span><strong><?= count(array_filter($products, fn (array $product): bool => (int) $product['stock_quantity'] <= 5)) ?></strong></div>
    </aside>
</section>

<section class="section">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Inventory</p>
            <h2>Inventory list</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Category</th><th>Price</th><th>Sale price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= e($product['name']) ?></td>
                        <td><?= e($product['category']) ?></td>
                        <td><?= money((float) $product['price']) ?></td>
                        <td><?= product_has_sale($product) ? money(product_price($product)) : 'No sale' ?></td>
                        <td><?= (int) $product['stock_quantity'] ?></td>
                        <td><?= ((int) ($product['is_active'] ?? 1) === 1) ? 'Active' : 'Hidden' ?></td>
                        <td class="table-actions">
                            <a class="btn secondary table-btn" href="<?= e(app_url('admin/products.php?edit=' . (int) $product['id'])) ?>">Edit</a>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <button class="btn secondary table-btn" type="submit"><?= ((int) ($product['is_active'] ?? 1) === 1) ? 'Hide' : 'Show' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
