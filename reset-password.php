<?php
$pageTitle = 'Reset Password';
require_once __DIR__ . '/includes/db.php';

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$reset = find_password_reset($token);
$error = '';
$success = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!$reset) {
        $error = 'This reset link is invalid or has expired.';
    } elseif (strlen($password) < 6) {
        $error = 'Enter a password of at least 6 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (complete_password_reset($token, $password)) {
        $success = 'Password updated. You can now login.';
        $reset = null;
    } else {
        $error = 'Could not update your password. Please request a new reset link.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-page">
    <form class="panel-form auth-card" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <p class="eyebrow">Account security</p>
        <h1>Reset password</h1>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="notice success"><?= e($success) ?></div><?php endif; ?>
        <?php if ($reset): ?>
            <p>Set a new password for <?= e($reset['email']) ?>.</p>
            <label>New password <input type="password" name="password" minlength="6" required></label>
            <label>Confirm password <input type="password" name="confirm_password" minlength="6" required></label>
            <button class="btn primary" type="submit">Update password</button>
        <?php elseif (!$success): ?>
            <p>This reset link is invalid or has expired.</p>
            <a class="btn secondary" href="<?= e(app_url('forgot-password.php')) ?>">Request new link</a>
        <?php endif; ?>
        <p><a href="<?= e(app_url('login.php')) ?>">Back to login</a></p>
    </form>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
