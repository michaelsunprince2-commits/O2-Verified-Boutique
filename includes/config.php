<?php
declare(strict_types=1);

$sessionPath = dirname(__DIR__) . '/storage/sessions';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}
session_save_path($sessionPath);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);
session_start();

if (empty($_SESSION['fingerprint'])) {
    $_SESSION['fingerprint'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
} elseif ($_SESSION['fingerprint'] !== hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown')) {
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['fingerprint'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
}

const APP_NAME = 'O2 VERIFIED BOUTIQUE';
const DB_HOST = '127.0.0.1';
const DB_NAME = 'o2_verified_boutique';
const DB_USER = 'root';
const DB_PASS = '';
const PAYSTACK_SECRET_KEY = '';
const PAYSTACK_PUBLIC_KEY = 'pk_test_9b26cd9d0eead2be6d7c3505b1cbe1d70dc3a80d';
const STORE_EMAIL = 'orders@o2verifiedboutique.test';
const STORE_WHATSAPP = '2348154749215';
const WHATSAPP_CLOUD_TOKEN = '';
const WHATSAPP_PHONE_NUMBER_ID = '';
const SMTP_HOST = 'smtp.gmail.com';
const SMTP_PORT = 587;
const SMTP_USERNAME = STORE_EMAIL;
const SMTP_PASSWORD = 'your_app_password_here';
const SMTP_SECURE = 'tls';
const SMTP_FROM_EMAIL = STORE_EMAIL;
const SMTP_FROM_NAME = APP_NAME;

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Security check failed. Please go back, refresh the page, and try again.');
    }
}

function slugify(string $value): string
{
    $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $value), '-'));
    return $slug !== '' ? $slug : 'product';
}

function app_url(string $path = ''): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptDir === '.' || $scriptDir === '/') {
        $scriptDir = '';
    }
    $base = rtrim($scheme . '://' . $host . ($scriptDir === '/' ? '' : $scriptDir), '/');

    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/')) {
        $base = preg_replace('#/admin$#', '', $base);
    }

    return $base . '/' . ltrim($path, '/');
}

function media_url(?string $path): string
{
    $path = trim((string) $path);

    if ($path === '' || filter_var($path, FILTER_VALIDATE_URL) || str_starts_with($path, 'data:')) {
        return $path;
    }

    return app_url($path);
}

function product_url(array $product): string
{
    return app_url('product/' . (int) $product['id'] . '-' . slugify($product['name']));
}

function meta_description(string $value): string
{
    $value = trim(preg_replace('/\s+/', ' ', strip_tags($value)));
    return substr($value, 0, 155);
}

function smtp_read($socket): string
{
    $response = '';

    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }

    return $response;
}

function smtp_write($socket, string $command, array $expectedCodes): bool
{
    fwrite($socket, $command . "\r\n");
    $response = smtp_read($socket);
    return in_array((int) substr($response, 0, 3), $expectedCodes, true);
}

function send_email(string $to, string $subject, string $body, string $replyTo = ''): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    if (SMTP_HOST === '' || SMTP_USERNAME === '' || SMTP_PASSWORD === '') {
        $headers = 'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . ">\r\n";
        if ($replyTo !== '') {
            $headers .= 'Reply-To: ' . $replyTo . "\r\n";
        }
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        return @mail($to, $subject, $body, $headers);
    }

    $host = SMTP_SECURE === 'ssl' ? 'ssl://' . SMTP_HOST : SMTP_HOST;
    $socket = @stream_socket_client($host . ':' . SMTP_PORT, $errno, $errstr, 30);

    if (!$socket) {
        return false;
    }

    stream_set_timeout($socket, 30);
    $greeting = smtp_read($socket);
    if ((int) substr($greeting, 0, 3) !== 220) {
        fclose($socket);
        return false;
    }

    $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
    if (!smtp_write($socket, 'EHLO ' . $serverName, [250])) {
        fclose($socket);
        return false;
    }

    if (SMTP_SECURE === 'tls') {
        if (!smtp_write($socket, 'STARTTLS', [220])) {
            fclose($socket);
            return false;
        }
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            return false;
        }
        if (!smtp_write($socket, 'EHLO ' . $serverName, [250])) {
            fclose($socket);
            return false;
        }
    }

    if (!smtp_write($socket, 'AUTH LOGIN', [334])
        || !smtp_write($socket, base64_encode(SMTP_USERNAME), [334])
        || !smtp_write($socket, base64_encode(SMTP_PASSWORD), [235])) {
        fclose($socket);
        return false;
    }

    $from = SMTP_FROM_EMAIL;
    $headers = [
        'From: ' . SMTP_FROM_NAME . ' <' . $from . '>',
        'To: ' . $to,
        'Subject: ' . $subject,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
    ];
    if ($replyTo !== '') {
        $headers[] = 'Reply-To: ' . $replyTo;
    }

    $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
    $message = str_replace(["\r\n.", "\n."], ["\r\n..", "\n.."], $message);

    $ok = smtp_write($socket, 'MAIL FROM:<' . $from . '>', [250])
        && smtp_write($socket, 'RCPT TO:<' . $to . '>', [250, 251])
        && smtp_write($socket, 'DATA', [354]);

    if ($ok) {
        fwrite($socket, $message . "\r\n.\r\n");
        $ok = in_array((int) substr(smtp_read($socket), 0, 3), [250], true);
    }

    smtp_write($socket, 'QUIT', [221]);
    fclose($socket);
    return $ok;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return isset($_SESSION['user']) && (($_SESSION['user']['role'] ?? '') === 'admin');
}

function require_login(): void
{
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        header('Location: ../login.php');
        exit;
    }

    $pdo = function_exists('db') ? db() : null;
    $user = current_user();

    if ($pdo && $user) {
        try {
            $stmt = $pdo->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $user['id']]);
            $role = $stmt->fetchColumn();

            if ($role !== 'admin') {
                unset($_SESSION['user']);
                header('Location: ../login.php');
                exit;
            }
        } catch (Throwable) {
            // If the database is unavailable or not migrated, keep the existing session fallback.
        }
    }
}

function money(float $amount): string
{
    return '₦' . number_format($amount, 2);
}
