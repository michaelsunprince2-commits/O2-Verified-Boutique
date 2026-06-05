<?php
require_once __DIR__ . '/includes/db.php';

$payload = file_get_contents('php://input') ?: '';
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
$expected = PAYSTACK_SECRET_KEY !== '' ? hash_hmac('sha512', $payload, PAYSTACK_SECRET_KEY) : '';

if ($expected === '' || !hash_equals($expected, $signature)) {
    http_response_code(401);
    exit('Invalid signature');
}

$event = json_decode($payload, true);
$eventName = $event['event'] ?? '';
$reference = $event['data']['reference'] ?? '';

if ($eventName === 'charge.success' && $reference !== '') {
    $order = find_order_by_reference($reference);
    if ($order) {
        update_order_payment((int) $order['id'], 'Paid', $reference, 'Paystack');
        $freshOrder = find_order((int) $order['id']);
        if ($freshOrder) {
            send_customer_notification($freshOrder, 'payment_confirmed');
        }
    }
}

http_response_code(200);
echo 'OK';
