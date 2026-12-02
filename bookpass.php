<?php
	require __DIR__ . '/includes/app.php';

	$uid = require_user();

	$queryResult = false;
	$error = 'Payment could not be verified.';

	// Every booking needs a verified payment for the order user.php created.
	$success = verify_payment($RazorpayKeyId, $RazorpayKeySecret);

	if ($success === true){
		if($_POST['source']  && $_POST['destination'] && $_POST['via'] && $_POST['class'] &&	$_POST['duration']){
			$source = $_POST['source'];
			$destination = $_POST['destination'];
			$via = $_POST['via'];
			$class = (int)$_POST['class'];
			$duration = (int)$_POST['duration'];
			$ticketNo = new_ticket_number();
			$amount = (int) $_SESSION['amount'];
			$validFrom = date('Y-m-d H:i:s');
			$validTo = date('Y-m-d', strtotime($duration === 1 ? '+1 month' : '+3 months'));

			try {
				$conn->begin_transaction();

				$stmt = $conn->prepare('INSERT INTO passbooking (uid, source, destination, via, class, duration, valid_from, valid_to, fare, booking_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
				$stmt->bind_param('ssssiissis', $uid, $source, $destination, $via, $class, $duration, $validFrom, $validTo, $amount, $validFrom);
				$stmt->execute();

				$stmt = $conn->prepare('INSERT INTO passgeneration (uid, ticket_no, source, destination, via, class, duration, valid_from, valid_to, fare, booking_time, barcode) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
				$stmt->bind_param('sssssiississ', $uid, $ticketNo, $source, $destination, $via, $class, $duration, $validFrom, $validTo, $amount, $validFrom, $ticketNo);
				$stmt->execute();

				$conn->commit();

				// The order is used up: the same payment cannot book again.
				unset($_SESSION['razorpay_order_id'], $_SESSION['amount']);
				$queryResult = true;
			} catch (mysqli_sql_exception $e) {
				$conn->rollback();
				error_log('Pass booking failed: ' . $e->getMessage());
				$error = 'Booking failed. Please try again.';
			}
		} else {
			header('Location: index.php');
			die("Sorry! Please enter all your details properly.");
		}
	}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Pass Confirmation</title>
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
			<a href="./index.php" class="btn btn-primary mt-3 d-inline-flex align-items-center justify-content-center">
				<svg width="24" height="24" fill-rule="evenodd" clip-rule="evenodd" fill="#fff"><path d="M2.117 12l7.527 6.235-.644.765-9-7.521 9-7.479.645.764-7.529 6.236h21.884v1h-21.883z"/></svg>
				&nbsp;&nbsp;Back
			</a>
			<h1 class="text-center my-3">Pass</h1>
			<div class="jumbotron text-light <?php echo $queryResult ? 'bg-success' : 'bg-danger' ?>">
				<div class="text-center">
					<img class="mx-auto" src="<?php echo $queryResult ? './assets/success.gif' : './assets/fail.gif' ?>" alt="">
					<h2 class="mt-4">
						<?php echo $queryResult ? 'Pass Booking Success' : 'Pass Booking Failed' ?>
					</h2>
				</div>
				<div class="my-2 text-center">
					<?php if ($queryResult) { ?>
						<a href="pass.php?id=<?php echo e(urlencode($ticketNo)) ?>" class="btn btn-primary mt-4">Show Pass</a>
					<?php } else { ?>
						<p class="mt-4"><?php echo e($error) ?></p>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>

	<script src="js/jquery.min.js"></script>
	<script src="js/bootstrap.min.js"></script>
	<script src="js/main.js"></script>
</body>
</html>