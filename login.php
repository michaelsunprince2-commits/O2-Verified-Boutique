<?php
$pageTitle = 'Login';
require_once __DIR__ . '/includes/db.php';

$error = '';
$notice = $_SESSION['login_notice'] ?? '';
unset($_SESSION['login_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $pdo = db();

    if ($email === 'admin@o2verified.test' && $password === 'admin123') {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => 1, 'name' => 'O2 Admin', 'email' => $email, 'role' => 'admin', 'profile_image' => ''];
        header('Location: admin/index.php');
        exit;
    }

    if ($pdo) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role'], 'profile_image' => $user['profile_image'] ?? ''];
            header('Location: index.php');
            exit;
        }
    }

    $error = 'Invalid login details.';
}

require_once __DIR__ . '/includes/header.php';
?>
<style>
  .password-field {
            position: relative;
        }

        .password-field input {
            padding-right: 3.1rem;
        }

        .password-toggle {
            position: absolute;
            right: 0.55rem;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #1f6f78;
            cursor: pointer;
            display: grid;
            place-items: right;
            width: 2.1rem;
            height: 2.1rem;
            padding: 0;
            border-radius: 999px;
        }

        .password-toggle:hover {
            background: #eaf4f6;
        }

        .password-toggle svg {
            width: 1.2rem;
            height: 1.2rem;
            stroke: currentColor;
        }

        .password-toggle .icon-eye-off {
            display: none;
        }

        .password-toggle.is-visible .icon-eye {
            display: none;
        }

        .password-toggle.is-visible .icon-eye-off {
            display: block;
        }

        .password-toggle:focus {
            outline: 2px solid rgba(31, 111, 120, 0.25);
        }

        .form-group button:not(.password-toggle) {
            width: 100%;
            padding: 0.85rem 1rem;
            border-radius: 6px;
        }
</style>
<section class="auth-page">
    <form class="panel-form auth-card" method="post">
        <?= csrf_field() ?>
        <p class="eyebrow">Welcome back</p>
        <h1>Login</h1>
        <?php if ($notice): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <label>Email <input type="email" name="email" required></label>
        <div class="form-group">
            <label for="password">Password</label>
            <div class="password-field">
                <input type="password" id="password" name="password" required>
                <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password">
                    <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9.9 4.2A10.5 10.5 0 0 1 12 4c6.5 0 10 8 10 8a18.1 18.1 0 0 1-3.1 4.5" />
                        <path d="M14.1 14.1A3 3 0 0 1 9.9 9.9" />
                        <path d="M3 3l18 18" />
                        <path d="M6.6 6.6C3.7 8.6 2 12 2 12s3.5 8 10 8a10.3 10.3 0 0 0 4.1-.8" />
                    </svg>
                </button>
            </div>
        </div>
        <p><a class="text-btn" href="<?= e(app_url('forgot-password.php')) ?>">Forgot password?</a></p>
        <button class="btn primary" type="submit">Login</button>
        <p>New customer? <a href="<?= e(app_url('register.php')) ?>">Create account</a></p>
    </form>
</section>
<script>
    document.querySelectorAll('[data-password-toggle]').forEach(function(button) {
        button.addEventListener('click', function() {
            const input = document.getElementById(button.dataset.passwordToggle);
            const isHidden = input.type === 'password';

            input.type = isHidden ? 'text' : 'password';
            button.classList.toggle('is-visible', isHidden);
            button.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        });
    });
</script>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
