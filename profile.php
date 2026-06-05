<?php
$pageTitle = 'Profile and Settings';
require_once __DIR__ . '/includes/db.php';
require_login();

$user = current_user();
$pdo = db();
$notice = '';
$error = '';
$profileImage = trim((string) ($user['profile_image'] ?? ''));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if (!$pdo) {
        $error = 'Database is not connected. Profile changes will be available after importing database/schema.sql.';
    } elseif ($action === 'profile') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $uploadedProfileImage = $profileImage;

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid name and email address.';
        } else {
            try {
                $image = $_FILES['profile_image'] ?? null;

                if ($image && ($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    if (($image['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                        throw new RuntimeException('Profile picture upload failed. Please try again.');
                    }

                    if (($image['size'] ?? 0) > 2 * 1024 * 1024) {
                        throw new RuntimeException('Profile picture must be 2MB or smaller.');
                    }

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                    ];
                    $mimeType = mime_content_type($image['tmp_name']);

                    if (!isset($allowedTypes[$mimeType])) {
                        throw new RuntimeException('Upload a JPG, PNG, or WEBP profile picture.');
                    }

                    $uploadDir = __DIR__ . '/uploads/profiles';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }

                    $fileName = 'profile-' . (int) $user['id'] . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $allowedTypes[$mimeType];
                    $targetPath = $uploadDir . '/' . $fileName;

                    if (!move_uploaded_file($image['tmp_name'], $targetPath)) {
                        throw new RuntimeException('Could not save the profile picture.');
                    }

                    $uploadedProfileImage = 'uploads/profiles/' . $fileName;
                }

                $stmt = $pdo->prepare('UPDATE users SET name = :name, email = :email, profile_image = :profile_image WHERE id = :id');
                $stmt->execute([
                    'name' => $name,
                    'email' => $email,
                    'profile_image' => $uploadedProfileImage !== '' ? $uploadedProfileImage : null,
                    'id' => $user['id'],
                ]);
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['profile_image'] = $uploadedProfileImage;
                $user = $_SESSION['user'];
                $profileImage = $uploadedProfileImage;
                $notice = 'Profile updated successfully.';
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            } catch (PDOException) {
                $error = 'That email may already be in use, or the profile image column is not ready. Import the latest database/schema.sql.';
            }
        }
    } elseif ($action === 'password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (strlen($newPassword) < 6 || $newPassword !== $confirmPassword) {
            $error = 'New password must be at least 6 characters and match the confirmation.';
        } else {
            try {
                $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
                $stmt->execute(['id' => $user['id']]);
                $passwordHash = (string) $stmt->fetchColumn();

                if ($passwordHash !== '' && !password_verify($currentPassword, $passwordHash)) {
                    $error = 'Current password is not correct.';
                } else {
                    $stmt = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
                    $stmt->execute([
                        'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                        'id' => $user['id'],
                    ]);
                    $notice = 'Password updated successfully.';
                }
            } catch (PDOException) {
                $error = 'Password update is not available right now.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-intro compact">
    <p class="eyebrow">Account settings</p>
    <h1>Profile and settings</h1>
    <p>Update your personal details, sign-in password, and account shortcuts.</p>
</section>

<section class="form-layout">
    <form class="panel-form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">
        <?php if ($notice): ?><div class="notice success"><?= e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <div class="profile-picture-box">
            <?php if ($profileImage !== ''): ?>
                <img src="<?= e(media_url($profileImage)) ?>" alt="<?= e($user['name']) ?> profile picture">
            <?php else: ?>
                <span><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
            <?php endif; ?>
        </div>
        <label>Profile picture <input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp"></label>
        <label>Name <input name="name" value="<?= e($user['name']) ?>" required></label>
        <label>Email <input type="email" name="email" value="<?= e($user['email']) ?>" required></label>
        <label>Role <input value="<?= e($user['role'] ?? 'customer') ?>" disabled></label>
        <button class="btn primary" type="submit">Save profile</button>
    </form>

    <aside class="summary-card">
        <h2>Quick settings</h2>
        <div><span>Orders</span><a class="text-btn" href="<?= e(app_url('account.php#order-history')) ?>">View history</a></div>
        <div><span>Messages</span><a class="text-btn" href="<?= e(app_url('account.php#order-inbox')) ?>">Open inbox</a></div>
        <div><span>Wishlist</span><a class="text-btn" href="<?= e(app_url('account.php#wishlist')) ?>">Saved items</a></div>
        <div><span>Delivery</span><a class="text-btn" href="<?= e(app_url('account.php#delivery-address')) ?>">Address settings</a></div>
        <?php if (is_admin()): ?>
            <div><span>Admin</span><a class="text-btn" href="<?= e(app_url('admin/index.php')) ?>">Admin dashboard</a></div>
        <?php endif; ?>
    </aside>
</section>

<section class="form-layout">
    <form class="panel-form" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <h2>Password</h2>
        <label>Current password <input type="password" name="current_password" autocomplete="current-password"></label>
        <label>New password <input type="password" name="new_password" autocomplete="new-password" required></label>
        <label>Confirm new password <input type="password" name="confirm_password" autocomplete="new-password" required></label>
        <button class="btn primary" type="submit">Update password</button>
    </form>

    <aside class="summary-card">
        <h2>Account help</h2>
        <p>Use the hamburger menu to move between profile settings, messages, wishlist, orders, delivery details, payments, and admin tools.</p>
        <a class="btn secondary full" href="<?= e(app_url('support.php')) ?>">Contact support</a>
    </aside>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
