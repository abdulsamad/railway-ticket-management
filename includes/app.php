<?php
// Shared setup for every page: config, database, session and small helpers.

require __DIR__ . '/../config.php';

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

const VIA_STATIONS = ['none', 'Thane', 'Vashi', 'Snpd', 'Dadar'];

// Escapes a value for HTML output.
function e($value): string
{
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $location): void
{
	header('Location: ' . $location);
	exit;
}

// Reads a POST field as a string. Arrays and missing fields become ''.
function post_string(string $key): string
{
	$value = $_POST[$key] ?? '';
	return is_string($value) ? $value : '';
}

// Returns the logged-in user's uid, or sends the visitor to the login page.
function require_user(): string
{
	if (!isset($_SESSION['uid'])) {
		redirect('index.php');
	}
	return $_SESSION['uid'];
}

function require_admin(): void
{
	if (!isset($_SESSION['admin_uid'])) {
		redirect('index.php');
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

// Returns a ticket or pass row by barcode. Admins can see any booking; users
// only their own. Visitors who are not logged in are sent to the login page.
// $table is always a literal from our code (ticketgeneration or passgeneration).
function fetch_booking(mysqli $conn, string $table, string $barcode): ?array
{
	if (isset($_SESSION['admin_uid'])) {
		$stmt = $conn->prepare("SELECT * FROM `$table` WHERE barcode = ?");
		$stmt->bind_param('s', $barcode);
	} else {
		$uid = require_user();
		$stmt = $conn->prepare("SELECT * FROM `$table` WHERE barcode = ? AND uid = ?");
		$stmt->bind_param('ss', $barcode, $uid);
	}
	$stmt->execute();
	return $stmt->get_result()->fetch_assoc();
}

// Checks the Razorpay payment for the order user.php created in this session.
// The caller must unset the order after booking so a payment buys one booking only.
function verify_payment(string $keyId, string $keySecret): bool
{
	require_once __DIR__ . '/../razorpay-php/Razorpay.php';

	$orderId = $_SESSION['razorpay_order_id'] ?? '';
	$paymentId = post_string('razorpay_payment_id');
	$signature = post_string('razorpay_signature');
	if ($orderId === '' || $paymentId === '' || $signature === '') {
		return false;
	}

	$api = new Razorpay\Api\Api($keyId, $keySecret);
	try {
		$api->utility->verifyPaymentSignature([
			'razorpay_order_id' => $orderId,
			'razorpay_payment_id' => $paymentId,
			'razorpay_signature' => $signature,
		]);
		return true;
	} catch (Razorpay\Api\Errors\SignatureVerificationError $e) {
		return false;
	}
}

// Random suffix keeps ticket numbers unguessable and unique within a second.
function new_ticket_number(): string
{
	return 'RM' . date('YmdHis') . strtoupper(bin2hex(random_bytes(4)));
}

// Source and destination are free text; keep them non-empty and bounded.
function valid_place(string $place): bool
{
	return $place !== '' && strlen($place) <= 100;
}
