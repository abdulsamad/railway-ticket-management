<?php
// Fare quote for the booking form, as JSON. The booking page shows it as the
// passenger picks a route; order.php prices the booking again before payment.
require __DIR__ . '/includes/app.php';

require_user();
header('Content-Type: application/json');
header('Cache-Control: no-store');

$request = get_string('kind') === 'pass' ? pass_request($_GET) : ticket_request($_GET, false);
if (is_string($request)) {
	http_response_code(422);
	echo json_encode(['error' => $request]);
	exit;
}

echo json_encode([
	'fare' => $request['fare'],
	'fareText' => rupees($request['fare']),
	'note' => fare_note($request),
], JSON_UNESCAPED_UNICODE);
