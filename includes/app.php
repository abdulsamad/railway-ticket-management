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

session_start();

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

// Returns the uid of the account in $table (users or admin) whose uid or phone
// matches $login and whose password is correct, or null.
function authenticate(mysqli $conn, string $table, string $login, string $password): ?string
{
	$stmt = $conn->prepare("SELECT uid, password FROM `$table` WHERE uid = ? OR phone = ?");
	$stmt->bind_param('ss', $login, $login);
	$stmt->execute();
	$result = $stmt->get_result();
	while ($row = $result->fetch_assoc()) {
		// Legacy hash: md5 of the stripslashed, escaped password, as register.php stores it.
		if (hash_equals($row['password'], md5($conn->real_escape_string(stripslashes($password))))) {
			return $row['uid'];
		}
	}
	return null;
}
