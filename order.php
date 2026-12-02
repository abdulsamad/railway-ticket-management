<?php
// Prices a booking on the server and creates the Razorpay order that pays for it.
// The order and the priced booking stay in the session (remember_order()), so
// bookticket.php and bookpass.php book exactly what was paid for, whatever the
// browser sends.
require __DIR__ . '/includes/app.php';
require __DIR__ . '/razorpay-php/Razorpay.php';

use Razorpay\Api\Api;

require_user();
header('Content-Type: application/json');
header('Cache-Control: no-store');

function reply(int $status, array $body): never
{
	http_response_code($status);
	echo json_encode($body, JSON_UNESCAPED_UNICODE);
	exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
	reply(403, ['error' => 'Your session expired. Reload the page and try again.']);
}

$kind = post_string('kind');
$request = match ($kind) {
	'ticket' => ticket_request($_POST),
	'pass' => pass_request($_POST),
	default => 'Choose a journey ticket or a season pass.',
};
if (is_string($request)) {
	reply(422, ['error' => $request]);
}

if ($RazorpayKeyId === '' || $RazorpayKeySecret === '') {
	reply(503, ['error' => "Payments aren't set up yet. Add your Razorpay test keys (see the README)."]);
}

$title = $kind === 'ticket'
	? class_label($request['class']) . ', ' . type_label($request['type'])
	: class_label($request['class']) . ', ' . duration_label($request['duration']) . ' Season Pass';
$description = $title . ': ' . $request['source'] . ' to ' . $request['destination'];

try {
	$api = new Api($RazorpayKeyId, $RazorpayKeySecret);
	$order = $api->order->create([
		'receipt' => 'booking_' . bin2hex(random_bytes(8)),
		'amount' => $request['fare'] * 100,
		'currency' => 'INR',
		'payment_capture' => 1,
	]);
} catch (Throwable $e) {
	error_log('Razorpay order failed: ' . $e->getMessage());
	reply(502, ['error' => "Payment couldn't be started. Please try again in a moment."]);
}

remember_order($order['id'], $kind, $request);

reply(200, [
	'fareText' => rupees($request['fare']),
	'checkout' => [
		'key' => $RazorpayKeyId,
		'amount' => $request['fare'] * 100,
		'currency' => 'INR',
		'name' => CITY['name'],
		'description' => $description,
		'order_id' => $order['id'],
		'theme' => ['color' => '#0f1a33'],
	],
]);
