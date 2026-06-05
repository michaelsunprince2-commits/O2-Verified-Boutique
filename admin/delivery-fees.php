<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();

$pdo = db();
$notice = '';
$error = '';
$zones = [];

if ($pdo) {
    foreach ([
        'ALTER TABLE delivery_zones ADD COLUMN min_delivery_days INT NOT NULL DEFAULT 2 AFTER fee',
        'ALTER TABLE delivery_zones ADD COLUMN max_delivery_days INT NOT NULL DEFAULT 5 AFTER min_delivery_days',
    ] as $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException) {
            // The column may already exist; checkout can still use fallback estimates if not.
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    if (!$pdo) {
        $error = 'Database is not connected. Import database/schema.sql first.';
    } else {
        $action = $_POST['action'] ?? 'add';
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        $location = trim($_POST['location_name'] ?? '');
        $distanceNote = trim($_POST['distance_note'] ?? '');
        $fee = (float) ($_POST['fee'] ?? 0);
        $minDays = max(1, (int) ($_POST['min_delivery_days'] ?? 2));
        $maxDays = max($minDays, (int) ($_POST['max_delivery_days'] ?? $minDays));

        if ($location === '' || $fee < 0) {
            $error = 'Enter a valid location and delivery fee.';
        } else {
            if ($action === 'update' && $zoneId > 0) {
                try {
                    $stmt = $pdo->prepare('UPDATE delivery_zones SET location_name = :location, distance_note = :distance_note, fee = :fee, min_delivery_days = :min_days, max_delivery_days = :max_days WHERE id = :id');
                    $stmt->execute([
                        'location' => $location,
                        'distance_note' => $distanceNote,
                        'fee' => $fee,
                        'min_days' => $minDays,
                        'max_days' => $maxDays,
                        'id' => $zoneId,
                    ]);
                    $notice = 'Delivery zone updated successfully.';
                } catch (PDOException) {
                    $error = 'Delivery estimate fields are not ready. Refresh this page or import the latest database/schema.sql.';
                }
            } else {
                try {
                    $stmt = $pdo->prepare('INSERT INTO delivery_zones (location_name, distance_note, fee, min_delivery_days, max_delivery_days) VALUES (:location, :distance_note, :fee, :min_days, :max_days)');
                    $stmt->execute([
                        'location' => $location,
                        'distance_note' => $distanceNote,
                        'fee' => $fee,
                        'min_days' => $minDays,
                        'max_days' => $maxDays,
                    ]);
                    $notice = 'Delivery fee added successfully.';
                } catch (PDOException) {
                    $stmt = $pdo->prepare('INSERT INTO delivery_zones (location_name, distance_note, fee) VALUES (:location, :distance_note, :fee)');
                    $stmt->execute([
                        'location' => $location,
                        'distance_note' => $distanceNote,
                        'fee' => $fee,
                    ]);
                    $notice = 'Delivery fee added successfully. Import the latest schema to save delivery estimate days.';
                }
            }
        }
    }
}

if ($pdo) {
    try {
        $zones = $pdo->query('SELECT * FROM delivery_zones ORDER BY location_name')->fetchAll();
    } catch (PDOException) {
        $zones = [];
        $error = $error ?: 'Delivery fee table is not ready. Import database/delivery-fees-migration.sql first.';
    }
} else {
    $zones = demo_delivery_zones();
}

$pageTitle = 'Delivery Fees';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Admin</p>
    <h1>Delivery fees</h1>
    <p>Set delivery prices by location or distance so checkout can calculate the customer total.</p>
</section>

<section class="form-layout">
    <form class="panel-form" method="post">
        <?= csrf_field() ?>
        <?php if ($notice): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <input type="hidden" name="action" value="add">
        <label>Location name <input name="location_name" placeholder="e.g. Wuse 2" required></label>
        <label>Distance note <input name="distance_note" placeholder="e.g. Within Abuja city center"></label>
        <label>Delivery fee <input type="number" name="fee" min="0" step="0.01" required></label>
        <div class="split-fields">
            <label>Minimum days <input type="number" name="min_delivery_days" min="1" value="2" required></label>
            <label>Maximum days <input type="number" name="max_delivery_days" min="1" value="5" required></label>
        </div>
        <button class="btn primary" type="submit">Add delivery fee</button>
    </form>
    <aside class="summary-card">
        <h2>How it works</h2>
        <p>Customers select one of these locations during checkout. The fee and expected delivery date range are shown before they submit the order.</p>
    </aside>
</section>

<section class="section">
    <div class="section-heading">
        <p class="eyebrow">Locations</p>
        <h2>Current fees</h2>
    </div>
    <div class="table-wrap admin-panel">
        <table>
            <thead>
                <tr><th>Location</th><th>Distance note</th><th>Fee</th><th>Min days</th><th>Max days</th><th>Estimate</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($zones as $zone): ?>
                    <tr>
                        <td><input form="zone-form-<?= (int) $zone['id'] ?>" name="location_name" value="<?= e($zone['location_name']) ?>" required></td>
                        <td><input form="zone-form-<?= (int) $zone['id'] ?>" name="distance_note" value="<?= e($zone['distance_note'] ?? '') ?>"></td>
                        <td><input form="zone-form-<?= (int) $zone['id'] ?>" type="number" name="fee" min="0" step="0.01" value="<?= e((string) $zone['fee']) ?>" required></td>
                        <td><input form="zone-form-<?= (int) $zone['id'] ?>" type="number" name="min_delivery_days" min="1" value="<?= (int) (delivery_estimate_days($zone)[0]) ?>" required></td>
                        <td><input form="zone-form-<?= (int) $zone['id'] ?>" type="number" name="max_delivery_days" min="1" value="<?= (int) (delivery_estimate_days($zone)[1]) ?>" required></td>
                        <td><?= e(delivery_estimate_range($zone)) ?></td>
                        <td>
                            <form id="zone-form-<?= (int) $zone['id'] ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="zone_id" value="<?= (int) $zone['id'] ?>">
                                <button class="text-btn" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
