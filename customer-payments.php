<?php
$pageTitle = 'Customer Payments';
require_once __DIR__ . '/includes/db.php';
require_login();

$user = current_user();
$pdo = db();
$notice = '';
$error = '';
$cards = [];

function detect_card_brand(string $number): string
{
    return match (true) {
        str_starts_with($number, '4') => 'Visa',
        preg_match('/^5[1-5]/', $number) === 1 => 'Mastercard',
        preg_match('/^3[47]/', $number) === 1 => 'American Express',
        default => 'Card',
    };
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    if (!$pdo) {
        $error = 'Database is not connected. Import database/schema.sql first.';
    } else {
        $cardholder = trim($_POST['cardholder_name'] ?? '');
        $cardNumber = preg_replace('/\D+/', '', $_POST['card_number'] ?? '');
        $expiryMonth = str_pad((string) (int) ($_POST['expiry_month'] ?? 0), 2, '0', STR_PAD_LEFT);
        $expiryYear = trim($_POST['expiry_year'] ?? '');
        $cvv = trim($_POST['cvv'] ?? '');

        if ($cardholder === '' || strlen($cardNumber) < 12 || strlen($cardNumber) > 19 || $expiryMonth < '01' || $expiryMonth > '12' || !preg_match('/^\d{4}$/', $expiryYear) || $cvv === '') {
            $error = 'Please enter valid card details.';
        } else {
            try {
                $pdo->prepare('UPDATE customer_cards SET is_default = 0 WHERE user_id = :user_id')->execute(['user_id' => $user['id']]);
                $stmt = $pdo->prepare('INSERT INTO customer_cards (user_id, cardholder_name, card_brand, card_last4, expiry_month, expiry_year, is_default) VALUES (:user_id, :cardholder, :brand, :last4, :month, :year, 1)');
                $stmt->execute([
                    'user_id' => $user['id'],
                    'cardholder' => $cardholder,
                    'brand' => detect_card_brand($cardNumber),
                    'last4' => substr($cardNumber, -4),
                    'month' => $expiryMonth,
                    'year' => $expiryYear,
                ]);
                $notice = 'Card added successfully. For safety, full card number and CVV were not stored.';
            } catch (PDOException) {
                $error = 'Payment tables are not ready. Import database/migrations.sql or database/schema.sql.';
            }
        }
    }
}

if ($pdo) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM customer_cards WHERE user_id = :user_id ORDER BY is_default DESC, created_at DESC');
        $stmt->execute(['user_id' => $user['id']]);
        $cards = $stmt->fetchAll();
    } catch (PDOException) {
        $error = 'Payment tables are not ready. Import database/migrations.sql or database/schema.sql.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Customer payments</p>
    <h1>Manage payment methods</h1>
    <p>Bind a bank card for faster checkout. The platform stores only safe card display details.</p>
</section>

<section class="form-layout">
    <form class="panel-form" method="post">
        <?= csrf_field() ?>
        <?php if ($notice): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <label>Name on card <input name="cardholder_name" required></label>
        <label>Card number <input name="card_number" inputmode="numeric" placeholder="0000 0000 0000 0000" required></label>
        <div class="split-fields">
            <label>Expiry month <input name="expiry_month" inputmode="numeric" placeholder="MM" maxlength="2" required></label>
            <label>Expiry year <input name="expiry_year" inputmode="numeric" placeholder="YYYY" maxlength="4" required></label>
        </div>
        <label>CVV <input name="cvv" type="password" inputmode="numeric" maxlength="4" required></label>
        <button class="btn primary" type="submit">Bind card</button>
    </form>

    <aside class="summary-card">
        <h2>Main account</h2>
        <p>Your O2 VERIFIED BOUTIQUE account balance can be connected later to real wallet funding.</p>
        <div><span>Demo balance</span><strong><?= money(0) ?></strong></div>
    </aside>
</section>

<section class="section">
    <div class="section-heading">
        <p class="eyebrow">Saved cards</p>
        <h2>Your bank cards</h2>
    </div>
    <?php if (!$cards): ?>
        <p class="empty-state">No bank card has been bound yet.</p>
    <?php endif; ?>
    <div class="payment-card-grid">
        <?php foreach ($cards as $card): ?>
            <article class="payment-card">
                <span><?= e($card['card_brand']) ?></span>
                <strong>•••• •••• •••• <?= e($card['card_last4']) ?></strong>
                <p><?= e($card['cardholder_name']) ?> · Expires <?= e($card['expiry_month']) ?>/<?= e($card['expiry_year']) ?></p>
                <?php if ((int) $card['is_default'] === 1): ?><small>Default card</small><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
