<?php
require_once __DIR__ . '/includes/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . app_url('index.php'));
    exit;
}

verify_csrf();

$result = subscribe_newsletter($_POST['email'] ?? '');
$_SESSION[$result['ok'] ? 'newsletter_notice' : 'newsletter_error'] = $result['message'];

$returnTo = $_POST['return_to'] ?? app_url('index.php');
if (!is_string($returnTo) || !str_starts_with($returnTo, app_url())) {
    $returnTo = app_url('index.php');
}

header('Location: ' . $returnTo);
exit;
