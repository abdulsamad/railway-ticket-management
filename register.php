<?php
	require __DIR__ . '/includes/app.php';

	$registered = false;
	$error = '';
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$uid = trim(post_string('uid'));
		$phone = trim(post_string('phone'));
		$password = post_string('password');

		if (!csrf_valid()) {
			$error = 'Your session expired. Please try again.';
		} elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $uid)) {
			$error = 'UID must be 3-50 characters: letters, numbers, dot, dash or underscore.';
		} elseif (!preg_match('/^[0-9]{7,15}$/', $phone)) {
			$error = 'Please enter a valid phone number.';
		} elseif ($password === '') {
			$error = 'Please enter a password.';
		} else {
			// Login accepts a uid or a phone, so neither value may match any existing uid or phone.
			$stmt = $conn->prepare('SELECT 1 FROM users WHERE uid IN (?, ?) OR phone IN (?, ?)');
			$stmt->bind_param('ssss', $uid, $phone, $uid, $phone);
			$stmt->execute();

			if ($stmt->get_result()->num_rows > 0) {
				$error = 'Sorry! User with same UID or Phone already exists.';
			} else {
				$hash = password_hash($password, PASSWORD_DEFAULT);
				$trnDate = date('Y-m-d H:i:s');
				$stmt = $conn->prepare('INSERT INTO users (uid, password, phone, trn_date) VALUES (?, ?, ?, ?)');
				$stmt->bind_param('ssss', $uid, $hash, $phone, $trnDate);
				try {
					$stmt->execute();
					$registered = true;
				} catch (mysqli_sql_exception $e) {
					error_log('Registration failed: ' . $e->getMessage());
					$error = 'Sorry! Account creation failed.';
				}
			}
		}
	}
?>

<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<title>RailMumbai Registration</title>
	<link rel="shortcut icon" href="assets/favicon.png">
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/style.css">
</head>

<body>
	<div class="loader" id="loader">
		<div class="spinner-border text-success" role="status">
			<span class="sr-only">Loading...</span>
		</div>
	</div>

	<div class="d-none" id="main">
		<nav id="navbar" class="navbar navbar-expand-lg navbar-dark">
			<div class="container">
				<a class="navbar-brand" href="index.php">RailMumbai</a>
			</div>
		</nav>

		<div class="container my-2">
			<h1>Register</h1>
		</div>


		<form action="register.php" method="POST">
			<div class="container">
				<?php echo csrf_field() ?>
				<?php if ($registered) { ?>
					<div class='alert alert-success' role='alert'>
						You're successfully registered! Please <a href='index.php'>login</a> to continue.
					</div>
				<?php } elseif ($error !== '') { ?>
					<div class='alert alert-danger' role='alert'><?php echo e($error) ?></div>
				<?php } ?>
				<div class="input-group flex-nowrap my-4">
					<div class="input-group-prepend">
						<span class="input-group-text">🆔</span>
					</div>
					<input type="text" name="uid" class="form-control" placeholder="UID" required>
				</div>
				<div class="input-group flex-nowrap my-4">
					<div class="input-group-prepend">
						<span class="input-group-text">📱</span>
					</div>
					<input type="number" name="phone" class="form-control" placeholder="Phone" required>
				</div>
				<div class="input-group flex-nowrap my-4">
					<div class="input-group-prepend">
						<span class="input-group-text">🔒</span>
					</div>
					<input type="password" name="password" class="form-control" placeholder="Password" required>
				</div>
				<div class="mb-3">
					<p class="text-muted">Already have an account. <a href="index.php">LogIn Now</a></p>
				</div>
				<button type="submit" class="btn btn-success">Submit</button>
			</div>
		</form>
	</div>

	<script src="js/jquery.min.js"></script>
	<script src="js/bootstrap.min.js"></script>
	<script src="js/main.js"></script>
</body>

</html>