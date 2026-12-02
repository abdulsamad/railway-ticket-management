<?php
// Shared setup for every page: config, database, session and small helpers.

require __DIR__ . '/config.php';

// The railway this app is for: its name, stations, classes and fares.
define('CITY', require __DIR__ . '/../city.php');

// Bookings, boarding times and validity are all in the city's local time.
date_default_timezone_set(CITY['timezone']);

// Anything unexpected is logged, and the visitor gets a plain message instead
// of a stack trace with server paths in it.
set_exception_handler(function (Throwable $e): void {
	error_log((string) $e);
	if (!headers_sent()) {
		http_response_code(500);
		header('Content-Type: text/html; charset=utf-8');
	}
	echo '<p>Something went wrong on our side. Go back and try again in a moment.</p>';
});

// No framing by other sites (clickjacking), and no guessing content types.
header('X-Frame-Options: DENY');
header("Content-Security-Policy: frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');

// Throw on database errors instead of failing silently.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
	$conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName);
	$conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
	error_log('Database connection failed: ' . $e->getMessage());
	http_response_code(500);
	die('Database connection failed.');
}

session_set_cookie_params([
	'lifetime' => 0,
	'path' => '/',
	'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
	'httponly' => true,
	'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

require __DIR__ . '/railway.php';
require __DIR__ . '/layout.php';
check_city();

// Escapes a value for HTML output.
function e($value): string
{
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $location, int $status = 302): never
{
	header('Location: ' . $location, true, $status);
	exit;
}

// Reads a POST field as a string. Arrays and missing fields become ''.
function post_string(string $key): string
{
	$value = $_POST[$key] ?? '';
	return is_string($value) ? $value : '';
}

function get_string(string $key): string
{
	return input_string($_GET, $key);
}

// Returns the logged-in user's uid, or sends the visitor to the login page.
// Requests from js/booking.js ask for JSON, and get a 401 they can explain.
function require_user(): string
{
	if (!isset($_SESSION['uid'])) {
		if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
			http_response_code(401);
			header('Content-Type: application/json');
			echo json_encode(['error' => 'You were signed out. Sign in again, then book.']);
			exit;
		}
		redirect('./');
	}
	return $_SESSION['uid'];
}

function require_admin(): void
{
	if (!isset($_SESSION['admin_uid'])) {
		redirect('./');
	}
}

function csrf_field(): string
{
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}
	return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

function csrf_valid(): bool
{
	return isset($_SESSION['csrf_token'])
		&& hash_equals($_SESSION['csrf_token'], post_string('csrf_token'));
}

// Returns the uid of the account in $table (users or admin) whose uid or phone
// matches $login and whose password is correct, or null.
function authenticate(mysqli $conn, string $table, string $login, string $password): ?string
{
	$stmt = $conn->prepare("SELECT uid, password FROM `$table` WHERE uid = ? OR phone = ?");
	$stmt->bind_param('ss', $login, $login);
	$stmt->execute();
	$result = $stmt->get_result();
	while ($row = $result->fetch_assoc()) {
		if (password_verify($password, $row['password'])) {
			return $row['uid'];
		}
	}
	return null;
}

// Returns a ticket or pass row by its number. Admins can see any booking; users
// only their own. Visitors who are not logged in are sent to the login page.
// $table is always a literal from our code (ticketgeneration or passgeneration).
function fetch_booking(mysqli $conn, string $table, string $number): ?array
{
	if (isset($_SESSION['admin_uid'])) {
		$stmt = $conn->prepare("SELECT * FROM `$table` WHERE ticket_no = ?");
		$stmt->bind_param('s', $number);
	} else {
		$uid = require_user();
		$stmt = $conn->prepare("SELECT * FROM `$table` WHERE ticket_no = ? AND uid = ?");
		$stmt->bind_param('ss', $number, $uid);
	}
	$stmt->execute();
	return $stmt->get_result()->fetch_assoc();
}

// Finds any ticket or pass by its number: ['ticket' or 'pass', row] or null.
// Unlike fetch_booking() it doesn't check who is asking: admin/verify.php shows
// the whole booking, check.php only what is printed on the ticket itself.
function find_booking(mysqli $conn, string $number): ?array
{
	foreach (['ticket' => 'ticketgeneration', 'pass' => 'passgeneration'] as $kind => $table) {
		$row = $conn->execute_query("SELECT * FROM `$table` WHERE ticket_no = ?", [$number])->fetch_assoc();
		if ($row) {
			return [$kind, $row];
		}
	}
	return null;
}

// Pending Razorpay orders, newest last: order.php adds one each time Pay is
// pressed, keyed by order id, so two tabs can each pay for their own booking.
const PENDING_ORDERS = 5;

function remember_order(string $orderId, string $kind, array $booking): void
{
	$orders = $_SESSION['orders'] ?? [];
	unset($orders[$orderId]);
	$orders[$orderId] = ['kind' => $kind, 'booking' => $booking];
	$_SESSION['orders'] = array_slice($orders, -PENDING_ORDERS, null, true);
}

// Returns the booking order.php priced for the posted Razorpay order, with the
// payment and order ids added, if the posted payment is a genuine payment for
// that order and the order was for this kind of booking (ticket or pass). The
// caller must forget_order() after booking, so a payment buys one booking only.
function verify_payment(string $kind, string $keyId, string $keySecret): ?array
{
	require_once __DIR__ . '/../razorpay-php/Razorpay.php';

	$orderId = post_string('razorpay_order_id');
	$paymentId = post_string('razorpay_payment_id');
	$signature = post_string('razorpay_signature');
	$order = $_SESSION['orders'][$orderId] ?? null;
	if (!is_array($order) || $order['kind'] !== $kind || $paymentId === '' || $signature === '') {
		return null;
	}

	$api = new Razorpay\Api\Api($keyId, $keySecret);
	try {
		$api->utility->verifyPaymentSignature([
			'razorpay_order_id' => $orderId,
			'razorpay_payment_id' => $paymentId,
			'razorpay_signature' => $signature,
		]);
	} catch (Razorpay\Api\Errors\SignatureVerificationError $e) {
		return null;
	}
	return $order['booking'] + ['payment_id' => $paymentId, 'order_id' => $orderId];
}

function forget_order(string $orderId): void
{
	unset($_SESSION['orders'][$orderId]);
}

// Random suffix keeps ticket numbers unguessable and unique within a second.
function new_ticket_number(): string
{
	return CITY['ticket_prefix'] . date('YmdHis') . strtoupper(bin2hex(random_bytes(4)));
}
