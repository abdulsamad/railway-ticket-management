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
