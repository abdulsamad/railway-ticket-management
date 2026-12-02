<?php
// Settings come from environment variables, which you set in a .env file next
// to docker-compose.yml (copy .env.example). Docker Compose passes them in; on
// XAMPP or MAMP this reads the file itself. A real environment variable wins.

function setting(string $name, string $default = ''): string
{
	static $file = null;
	if ($file === null) {
		$file = [];
		$path = __DIR__ . '/../.env';
		// NAME=value lines; blank lines and lines starting with # are skipped.
		foreach (is_readable($path) ? file($path, FILE_IGNORE_NEW_LINES) : [] as $line) {
			$line = trim($line);
			if ($line !== '' && $line[0] !== '#' && str_contains($line, '=')) {
				[$key, $value] = explode('=', $line, 2);
				$value = trim($value);
				// Quotes around a value are optional: KEY="value" is KEY=value.
				if (strlen($value) >= 2 && $value[0] === $value[-1] && ($value[0] === '"' || $value[0] === "'")) {
					$value = substr($value, 1, -1);
				}
				$file[trim($key)] = $value;
			}
		}
	}
	$value = getenv($name);
	if ($value === false || $value === '') {
		$value = $file[$name] ?? '';
	}
	return $value !== '' ? $value : $default;
}

$dbHost = setting('DB_HOST', 'localhost');
$dbUser = setting('DB_USER', 'railway');
$dbPassword = setting('DB_PASSWORD', 'easypassword');
$dbName = setting('DB_NAME', 'railway');

$RazorpayKeyId = setting('RAZORPAY_KEY_ID');
$RazorpayKeySecret = setting('RAZORPAY_KEY_SECRET');

// The tests point the Razorpay library at a local stand-in (tests/compose.yml).
if ($razorpayApi = setting('RAZORPAY_API_BASE')) {
	require_once __DIR__ . '/../razorpay-php/Razorpay.php';
	(new Razorpay\Api\Api($RazorpayKeyId, $RazorpayKeySecret))->setBaseUrl($razorpayApi);
}
