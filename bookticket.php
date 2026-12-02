<?php
	require __DIR__ . '/includes/app.php';

	$uid = require_user();

	$source = trim(post_string('source'));
	$destination = trim(post_string('destination'));
	$via = post_string('via');
	$type = post_string('type');
	$class = post_string('class');
	$number = filter_var(post_string('number'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
	$boardingTime = post_string('boarding_time');
	$boardingDate = DateTime::createFromFormat('!Y-m-d\TH:i', $boardingTime);

	$queryResult = false;
	$error = '';

	if (!valid_place($source) || !valid_place($destination) || !in_array($via, VIA_STATIONS, true)
		|| !in_array($type, ['1', '2'], true) || !in_array($class, ['1', '2'], true) || $number === false
		|| !$boardingDate || $boardingDate->format('Y-m-d\TH:i') !== $boardingTime) {
		$error = 'Please enter all your journey details properly.';
	} elseif (!verify_payment($RazorpayKeyId, $RazorpayKeySecret)) {
		$error = 'Payment could not be verified.';
	} else {
		$ticketNo = new_ticket_number();
		$classNo = (int) $class;
		$amount = (int) $_SESSION['amount'];
		$bookingTime = date('Y-m-d H:i:s');

		try {
			$conn->begin_transaction();

			$stmt = $conn->prepare('INSERT INTO ticketgeneration (ticket_no, uid, source, destination, class, type, no_of_ticket, fare, boarding_time, booking_time, barcode) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
			$stmt->bind_param('ssssisiisss', $ticketNo, $uid, $source, $destination, $classNo, $type, $number, $amount, $boardingTime, $bookingTime, $ticketNo);
			$stmt->execute();

			$stmt = $conn->prepare('INSERT INTO ticketbooking (uid, source, destination, via, class, type, no_of_ticket, fare, boarding_time, booking_time, barcode) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
			$stmt->bind_param('ssssisiisss', $uid, $source, $destination, $via, $classNo, $type, $number, $amount, $boardingTime, $bookingTime, $ticketNo);
			$stmt->execute();

			$conn->commit();

			// The order is used up: the same payment cannot book again.
			unset($_SESSION['razorpay_order_id'], $_SESSION['amount']);
			$queryResult = true;
		} catch (mysqli_sql_exception $e) {
			$conn->rollback();
			error_log('Ticket booking failed: ' . $e->getMessage());
			$error = 'Booking failed. Please try again.';
		}
	}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Ticket Confirmation</title>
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
			<h1 class="text-center my-3">Ticket</h1>
			<div class="jumbotron text-light <?php echo $queryResult ? 'bg-success' : 'bg-danger' ?>">
				<div class="text-center">
					<img class="mx-auto" src="<?php echo $queryResult ? './assets/success.gif' : './assets/fail.gif' ?>" alt="">
					<h2 class="mt-4">
						<?php echo $queryResult ? 'Ticket Booking Success' : 'Ticket Booking Failed' ?>
					</h2>
				</div>
				<div class="my-2 text-center">
					<?php if ($queryResult) { ?>
						<a href="ticket.php?id=<?php echo e(urlencode($ticketNo)) ?>" class="btn btn-primary mt-4">Show Ticket</a>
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