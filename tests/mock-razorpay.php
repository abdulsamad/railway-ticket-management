<?php
// Test-only stand-in for api.razorpay.com, run with PHP's built-in server by
// tests/compose.yml. It answers order creation; tests/e2e.sh signs the payments.
if (PHP_SAPI !== 'cli-server') {
	http_response_code(404);
	exit;
}

header('Content-Type: application/json');
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
echo json_encode([
	'id' => 'order_' . bin2hex(random_bytes(7)),
	'entity' => 'order',
	'amount' => (int) ($body['amount'] ?? 0),
	'currency' => $body['currency'] ?? 'INR',
	'receipt' => (string) ($body['receipt'] ?? ''),
	'status' => 'created',
]);
