<?php
	require __DIR__ . '/includes/app.php';

	if (isset($_SESSION['uid'])) {
		redirect('user.php');
	}

	$error = '';
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		if (!csrf_valid()) {
			$error = 'Your session expired. Please try again.';
		} else {
			$uid = authenticate($conn, 'users', trim(post_string('uidorPhone')), post_string('password'));
			if ($uid === null) {
				$error = "Sorry! You've entered invalid credentials.";
			} else {
				// New session id on login prevents session fixation.
				session_regenerate_id(true);
				$_SESSION['uid'] = $uid;
				redirect('user.php');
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
	<title>RailMumbai LogIn</title>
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
			<h1>LogIn</h1>
		</div>

		<form action="index.php" method="POST">
			<div class="container">
				<?php echo csrf_field() ?>
				<?php if ($error !== '') { ?>
					<div class='alert alert-danger' role='alert'><?php echo e($error) ?></div>
				<?php } ?>
				<div class="input-group flex-nowrap my-4">
					<div class="input-group-prepend">
						<span class="input-group-text">🆔</span>
					</div>
					<input type="text" name="uidorPhone" class="form-control" placeholder="UID or Phone" required>
				</div>
				<div class="input-group flex-nowrap my-4">
					<div class="input-group-prepend">
						<span class="input-group-text">🔒</span>
					</div>
					<input type="password" name="password" class="form-control" placeholder="Password" required>
				</div>
				<div class="mb-3">
					<p class="text-muted">Don't have a account yet. <a href="register.php">Register
							Now</a></p>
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