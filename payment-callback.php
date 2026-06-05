<?php
$pageTitle = 'Payment Verification';
require_once __DIR__ . '/includes/db.php';

$reference = trim($_GET['reference'] ?? '');
$message = 'Payment reference is missing.';
$success = false;
$order = null;

if ($reference !== '') {
    $order = find_order_by_reference($reference);
    $verification = verify_paystack_payment($reference);

    if (($verification['status'] ?? false) === true && (($verification['data']['status'] ?? '') === 'success') && $order) {
        update_order_payment((int) $order['id'], 'Paid', $reference, 'Paystack');
        $order = find_order((int) $order['id']);
        if ($order) {
            send_customer_notification($order, 'payment_confirmed');
        }
        $success = true;
        $message = 'Payment confirmed. Thank you for shopping with O2 VERIFIED BOUTIQUE.';
    } else {
        $message = $verification['message'] ?? 'Payment could not be verified.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Payment</p>
    <h1><?= $success ? 'Payment confirmed' : 'Payment not confirmed' ?></h1>
    <p><?= e($message) ?></p>
    <?php if ($order): ?>
        <a class="btn primary" href="invoice.php?id=<?= (int) $order['id'] ?>">View invoice</a>
    <?php else: ?>
        <a class="btn primary" href="products.php">Return to catalog</a>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
