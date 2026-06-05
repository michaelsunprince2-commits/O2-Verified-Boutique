<?php
$pageTitle = 'Forgot Password';
require_once __DIR__ . '/includes/db.php';

$notice = '';
$error = '';
$resetLink = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pdo = db();
    $notice = 'If that email is registered, a password reset link has been sent.';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (!$pdo) {
        $error = 'Password reset is not available until the database is connected.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user) {
                $reset = create_password_reset((int) $user['id']);

                if ($reset) {
                    $resetLink = app_url('reset-password.php?token=' . urlencode($reset['token']));
                    $body = "Hello " . $user['name'] . ",\n\nUse this link to reset your O2 VERIFIED BOUTIQUE password:\n" . $resetLink . "\n\nThis link expires in 1 hour.";
                    $sent = send_email($user['email'], 'Reset your O2 VERIFIED BOUTIQUE password', $body);

                    if (!$sent) {
                        $notice = 'Mail is not configured on this server. Use the reset link below to test the flow.';
                    }
                }
            }
        } catch (PDOException) {
            $error = 'Password reset storage is not ready. Import the latest database/schema.sql.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-page">
    <form class="panel-form auth-card" method="post">
        <?= csrf_field() ?>
        <p class="eyebrow">Account help</p>
        <h1>Forgot password</h1>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($notice && !$error): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($resetLink): ?><p><a class="text-btn" href="<?= e($resetLink) ?>">Open reset link</a></p><?php endif; ?>
        <label>Email <input type="email" name="email" required></label>
        <button class="btn primary" type="submit">Send reset link</button>
        <p>Remembered it? <a href="<?= e(app_url('login.php')) ?>">Back to login</a></p>
    </form>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
