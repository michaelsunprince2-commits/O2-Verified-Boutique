<?php
$pageTitle = 'Customer Support';
require_once __DIR__ . '/includes/header.php';

$notice = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $pdo = db();

    if ($name && $email && $message && $pdo) {
        $stmt = $pdo->prepare('INSERT INTO messages (name, email, message) VALUES (:name, :email, :message)');
        $stmt->execute(['name' => $name, 'email' => $email, 'message' => $message]);
    }

    $notice = 'Message received. O2 VERIFIED BOUTIQUE will respond soon.';
}
?>

<section class="page-intro compact">
    <p class="eyebrow">Support and order help</p>
    <h1>Talk to O2 VERIFIED BOUTIQUE</h1>
    <p>Ask about sizing, luxury gift options, grooming products, payment, or delivery.</p>
</section>

<section class="form-layout">
    <form class="panel-form" method="post">
        <?= csrf_field() ?>
        <?php if ($notice): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
        <label>Name <input name="name" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label>Message <textarea name="message" required></textarea></label>
        <button class="btn primary" type="submit">Send message</button>
    </form>
    <aside class="contact-card">
        <h2>Customer care</h2>
        <p>Along Princess Sarah Road-NSUK, Keffi, Nasarawa State, Nigeria.</p>
        <p>WhatsApp: <a href="https://wa.me/2347068578754?text=<?= rawurlencode('Hello O2 VERIFIED BOUTIQUE, I am contacting you from the online store. I would like to make an enquiry.') ?>" target="_blank" rel="noreferrer">+234 706 857 8754</a></p>
        <p>Email: orders@o2verifiedboutique.test</p>
    </aside>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
