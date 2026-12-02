<?php
	require __DIR__ . '/includes/app.php';

	$uid = require_user();
	$row = null;
	$error = '';

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		// Razorpay Checkout posts here after a payment (js/booking.js).
		$booking = verify_payment('pass', $RazorpayKeyId, $RazorpayKeySecret);
		if (!$booking) {
			$error = 'Payment could not be verified.';
		} else {
			// Everything below comes from the order order.php priced, not from the form.
			$ticketNo = new_ticket_number();
			$now = time();
			try {
				$conn->execute_query(
					'INSERT INTO passgeneration (ticket_no, uid, source, destination, via, class, duration, valid_from, valid_to, fare, booking_time, payment_id)
					VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
					[
						$ticketNo, $uid, $booking['source'], $booking['destination'], $booking['via'], $booking['class'], $booking['duration'],
						date('Y-m-d H:i:s', $now), pass_valid_to($now, $booking['duration']), $booking['fare'], date('Y-m-d H:i:s', $now),
						$booking['payment_id'],
					]
				);
				// The order is used up: one payment buys one booking. Then show the
				// pass on a page of its own, so a refresh doesn't post the payment again.
				forget_order($booking['order_id']);
				redirect('bookpass?no=' . urlencode($ticketNo), 303);
			} catch (mysqli_sql_exception $e) {
				if ($e->getCode() === 1062) {
					forget_order($booking['order_id']);
					$error = 'This payment has already been used for a booking.';
				} else {
					error_log('Pass booking failed: ' . $e->getMessage());
					$error = 'Booking failed. Please try again.';
				}
			}
		}
	} else {
		// The page a booking lands on.
		$row = fetch_booking($conn, 'passgeneration', get_string('no'));
		if (!$row) {
			redirect('transactions');
		}
	}
?>
<?php page_start($row ? 'Pass booked' : 'Booking failed', ['nav' => 'user', 'active' => 'pass']); ?>
	<div class="container page">
		<div class="result">
			<?php if ($row) { ?>
			<div class="atvm" aria-hidden="true">
				<div class="atvm-screen">Printing your pass...</div>
				<div class="atvm-slot"></div>
			</div>
			<div class="atvm-out" aria-hidden="true">
				<div class="mini-ticket">
					<span class="mini-route"><?php echo e($row['source']) ?> <?php echo icon('swap') ?> <?php echo e($row['destination']) ?></span>
					<p class="ticket-number"><?php echo e($row['ticket_no']) ?></p>
				</div>
			</div>
			<h1>Pass booked</h1>
			<p class="result-lede">
				<?php echo duration_label($row['duration']) ?> Season Pass between <?php echo e($row['source']) ?> and <?php echo e($row['destination']) ?><?php echo $row['via'] !== 'none' ? ' via ' . e(via_label($row['via'])) : '' ?>,
				valid until <?php echo when($row['valid_to'], false) ?>.
			</p>
			<div class="result-actions">
				<a class="btn btn-go" href="pass?id=<?php echo e(urlencode($row['ticket_no'])) ?>"><?php echo icon('qr') ?>Show pass</a>
				<a class="btn btn-quiet" href="transactions"><?php echo icon('history') ?>My tickets</a>
			</div>
			<?php } else { ?>
			<div class="signal" aria-hidden="true">
				<span class="lamp lamp-red"></span>
				<span class="lamp"></span>
			</div>
			<h1>Booking failed</h1>
			<p class="result-lede"><?php echo e($error) ?> No pass was booked.</p>
			<div class="result-actions">
				<a class="btn btn-go" href="user#pass"><?php echo icon('arrow_back') ?>Back to booking</a>
				<a class="btn btn-quiet" href="transactions"><?php echo icon('history') ?>My tickets</a>
			</div>
			<?php } ?>
		</div>
	</div>
<?php page_end(); ?>
