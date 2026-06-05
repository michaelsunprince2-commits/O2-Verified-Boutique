<?php
$pageTitle = 'Create Account';
require_once __DIR__ . '/includes/db.php';

$error = '';
$success = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $pdo = db();

    if ($name === '' || $email === '' || strlen($password) < 6) {
        $error = 'Enter your name, email, and a password of at least 6 characters.';
    } elseif (!$pdo) {
        $success = 'Account form is ready. Import the database schema to save real customer accounts.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password, "customer")');
            $stmt->execute([
                'name' => $name,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $_SESSION['login_notice'] = 'Account created. You can now login.';
            header('Location: ' . app_url('login.php'));
            exit;
        } catch (PDOException) {
            $error = 'That email is already registered.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-page">
    <form class="panel-form auth-card" method="post">
        <?= csrf_field() ?>
        <p class="eyebrow">Customer account</p>
        <h1>Create account</h1>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="notice success"><?= e($success) ?></div><?php endif; ?>
        <label>Name <input name="name" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label>Password <input type="password" name="password" minlength="6" required></label>
        <button class="btn primary" type="submit">Register</button>
        <p>Already have an account? <a href="<?= e(app_url('login.php')) ?>">Login</a></p>
    </form>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
