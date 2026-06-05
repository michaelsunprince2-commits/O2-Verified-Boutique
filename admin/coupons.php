<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();

$pdo = db();
$notice = '';
$error = '';
$coupons = [];
$editId = (int) ($_GET['edit'] ?? 0);
$editingCoupon = null;
$couponTypes = ['percent' => 'Percentage', 'fixed' => 'Fixed amount'];

function coupon_status_label(array $coupon): string
{
    if (coupon_is_expired($coupon)) {
        return 'Expired';
    }

    return (int) ($coupon['is_active'] ?? 1) === 1 ? 'Active' : 'Inactive';
}

if ($pdo && $editId > 0) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM coupons WHERE id = :id');
        $stmt->execute(['id' => $editId]);
        $editingCoupon = $stmt->fetch() ?: null;
    } catch (PDOException) {
        $error = 'Coupon table is not ready. Import database/professional-upgrade.sql first.';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    if (!$pdo) {
        $error = 'Database is not connected. Import database/schema.sql first.';
    } else {
        $action = $_POST['action'] ?? 'save';
        $couponId = (int) ($_POST['coupon_id'] ?? 0);

        try {
            if ($action === 'toggle' && $couponId > 0) {
                $stmt = $pdo->prepare('UPDATE coupons SET is_active = 1 - is_active WHERE id = :id');
                $stmt->execute(['id' => $couponId]);
                $notice = 'Coupon status updated.';
            } else {
                $code = strtoupper(trim($_POST['code'] ?? ''));
                $type = trim($_POST['type'] ?? '');
                $value = (float) ($_POST['value'] ?? 0);
                $minimumOrder = (float) ($_POST['minimum_order'] ?? 0);
                $expiresAt = trim($_POST['expires_at'] ?? '');
                $isActive = isset($_POST['is_active']) ? 1 : 0;

                if ($code === '' || !preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) {
                    $error = 'Use a coupon code with 3-30 letters, numbers, underscores, or hyphens.';
                } elseif (!array_key_exists($type, $couponTypes)) {
                    $error = 'Choose a valid coupon type.';
                } elseif ($value <= 0) {
                    $error = 'Enter a discount value greater than zero.';
                } elseif ($type === 'percent' && $value > 100) {
                    $error = 'Percentage coupons cannot be more than 100%.';
                } elseif ($minimumOrder < 0) {
                    $error = 'Minimum order cannot be negative.';
                } elseif ($expiresAt !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiresAt)) {
                    $error = 'Choose a valid expiry date.';
                } elseif ($couponId > 0) {
                    $stmt = $pdo->prepare('UPDATE coupons SET code = :code, type = :type, value = :value, minimum_order = :minimum_order, expires_at = :expires_at, is_active = :is_active WHERE id = :id');
                    $stmt->execute([
                        'code' => $code,
                        'type' => $type,
                        'value' => $value,
                        'minimum_order' => $minimumOrder,
                        'expires_at' => $expiresAt ?: null,
                        'is_active' => $isActive,
                        'id' => $couponId,
                    ]);
                    $notice = 'Coupon updated successfully.';
                    $editingCoupon = null;
                    $editId = 0;
                } else {
                    $stmt = $pdo->prepare('INSERT INTO coupons (code, type, value, minimum_order, expires_at, is_active) VALUES (:code, :type, :value, :minimum_order, :expires_at, :is_active)');
                    $stmt->execute([
                        'code' => $code,
                        'type' => $type,
                        'value' => $value,
                        'minimum_order' => $minimumOrder,
                        'expires_at' => $expiresAt ?: null,
                        'is_active' => $isActive,
                    ]);
                    $notice = 'Coupon created successfully.';
                }
            }
        } catch (PDOException $exception) {
            $error = str_contains($exception->getMessage(), 'Duplicate')
                ? 'That coupon code already exists.'
                : 'Coupon table is not ready. Import database/professional-upgrade.sql first.';
        }
    }
}

if ($pdo) {
    try {
        $coupons = $pdo->query('SELECT * FROM coupons ORDER BY created_at DESC')->fetchAll();
    } catch (PDOException) {
        $coupons = [];
        $error = $error ?: 'Coupon table is not ready. Import database/professional-upgrade.sql first.';
    }
} else {
    $coupons = demo_coupons();
}

$formCoupon = $editingCoupon ?: [
    'id' => 0,
    'code' => '',
    'type' => 'percent',
    'value' => '',
    'minimum_order' => 0,
    'expires_at' => '',
    'is_active' => 1,
];

$pageTitle = 'Manage Coupons';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Admin</p>
    <h1><?= $editingCoupon ? 'Edit coupon' : 'Coupon manager' ?></h1>
    <p>Create promo codes customers can apply in the cart before checkout.</p>
</section>

<section class="form-layout">
    <form class="panel-form" method="post">
        <?= csrf_field() ?>
        <?php if ($notice): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="coupon_id" value="<?= (int) ($formCoupon['id'] ?? 0) ?>">
        <label>Coupon code <input name="code" value="<?= e((string) $formCoupon['code']) ?>" placeholder="EID20" required></label>
        <div class="split-fields">
            <label>Discount type
                <select name="type" required>
                    <?php foreach ($couponTypes as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= ($formCoupon['type'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Value <input type="number" name="value" min="0" step="0.01" value="<?= e((string) $formCoupon['value']) ?>" required></label>
        </div>
        <label>Minimum order <input type="number" name="minimum_order" min="0" step="0.01" value="<?= e((string) ($formCoupon['minimum_order'] ?? 0)) ?>"></label>
        <label>Campaign end date <input type="date" name="expires_at" value="<?= e((string) ($formCoupon['expires_at'] ?? '')) ?>"></label>
        <label class="check-row"><input type="checkbox" name="is_active" value="1" <?= (int) ($formCoupon['is_active'] ?? 1) === 1 ? 'checked' : '' ?>> Active coupon</label>
        <button class="btn primary" type="submit"><?= $editingCoupon ? 'Update coupon' : 'Create coupon' ?></button>
        <?php if ($editingCoupon): ?><a class="btn secondary" href="coupons.php">Cancel edit</a><?php endif; ?>
    </form>

    <aside class="summary-card">
        <h2>Campaign ideas</h2>
        <p>Use short memorable codes for launches, Eid offers, first-order discounts, and free-delivery style campaigns.</p>
        <div><span>Active coupons</span><strong><?= count(array_filter($coupons, fn (array $coupon): bool => coupon_status_label($coupon) === 'Active')) ?></strong></div>
        <div><span>Expired campaigns</span><strong><?= count(array_filter($coupons, fn (array $coupon): bool => coupon_status_label($coupon) === 'Expired')) ?></strong></div>
        <div><span>Total coupons</span><strong><?= count($coupons) ?></strong></div>
    </aside>
</section>

<section class="section">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Promotions</p>
            <h2>Current coupons</h2>
        </div>
    </div>
    <div class="table-wrap admin-panel">
        <table>
            <thead><tr><th>Code</th><th>Type</th><th>Value</th><th>Minimum order</th><th>Ends</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($coupons as $coupon): ?>
                    <tr>
                        <td><strong><?= e($coupon['code']) ?></strong></td>
                        <td><?= e($couponTypes[$coupon['type']] ?? $coupon['type']) ?></td>
                        <td><?= ($coupon['type'] ?? '') === 'percent' ? e((string) (float) $coupon['value']) . '%' : money((float) $coupon['value']) ?></td>
                        <td><?= money((float) ($coupon['minimum_order'] ?? 0)) ?></td>
                        <td><?= !empty($coupon['expires_at']) ? e(date('M j, Y', strtotime($coupon['expires_at']))) : 'No expiry' ?></td>
                        <td><span class="status-pill <?= strtolower(coupon_status_label($coupon)) ?>"><?= e(coupon_status_label($coupon)) ?></span></td>
                        <td class="table-actions">
                            <?php if (isset($coupon['id'])): ?>
                                <a class="text-btn" href="coupons.php?edit=<?= (int) $coupon['id'] ?>">Edit</a>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="coupon_id" value="<?= (int) $coupon['id'] ?>">
                                    <button class="text-btn" type="submit"><?= (int) ($coupon['is_active'] ?? 1) === 1 ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            <?php else: ?>
                                <span class="hint">Demo coupon</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
