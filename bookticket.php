<?php
	require __DIR__ . '/includes/app.php';

	$uid = require_user();
	$row = null;
	$error = '';

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		// Razorpay Checkout posts here after a payment (js/booking.js).
		$booking = verify_payment('ticket', $RazorpayKeyId, $RazorpayKeySecret);
		if (!$booking) {
			$error = 'Payment could not be verified.';
		} else {
			// Everything below comes from the order order.php priced, not from the form.
			$ticketNo = new_ticket_number();
			try {
				$conn->execute_query(
					'INSERT INTO ticketgeneration (ticket_no, uid, source, destination, via, class, type, no_of_ticket, fare, boarding_time, booking_time, payment_id)
					VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
					[
						$ticketNo, $uid, $booking['source'], $booking['destination'], $booking['via'], $booking['class'], $booking['type'],
						$booking['number'], $booking['fare'], date('Y-m-d H:i:s', strtotime($booking['boarding_time'])), date('Y-m-d H:i:s'),
						$booking['payment_id'],
					]
				);
				// The order is used up: one payment buys one booking. Then show the
				// ticket on a page of its own, so a refresh doesn't post the payment again.
				forget_order($booking['order_id']);
				redirect('bookticket?no=' . urlencode($ticketNo), 303);
			} catch (mysqli_sql_exception $e) {
				if ($e->getCode() === 1062) {
					forget_order($booking['order_id']);
					$error = 'This payment has already been used for a booking.';
				} else {
					error_log('Ticket booking failed: ' . $e->getMessage());
					$error = 'Booking failed. Please try again.';
				}
			}
		}
	} else {
		// The page a booking lands on.
		$row = fetch_booking($conn, 'ticketgeneration', get_string('no'));
		if (!$row) {
			redirect('transactions');
		}
	}
?>
<?php page_start($row ? 'Ticket booked' : 'Booking failed', ['nav' => 'user', 'active' => 'book']); ?>
	<div class="container page">
		<div class="result">
			<?php if ($row) { ?>
			<div class="atvm" aria-hidden="true">
				<div class="atvm-screen">Printing your ticket...</div>
				<div class="atvm-slot"></div>
			</div>
			<div class="atvm-out" aria-hidden="true">
				<div class="mini-ticket">
					<span class="mini-route"><?php echo e($row['source']) ?> <?php echo icon($row['type'] === '2' ? 'swap' : 'arrow_forward') ?> <?php echo e($row['destination']) ?></span>
					<p class="ticket-number"><?php echo e($row['ticket_no']) ?></p>
				</div>
			</div>
			<h1>Ticket booked</h1>
			<p class="result-lede">
				<?php echo class_label($row['class']) ?>, <?php echo type_label($row['type']) ?> from <?php echo e($row['source']) ?> to <?php echo e($row['destination']) ?><?php echo $row['via'] !== 'none' ? ' via ' . e(via_label($row['via'])) : '' ?>
				for <?php echo $row['no_of_ticket'] == 1 ? '1 passenger' : e($row['no_of_ticket']) . ' passengers' ?>. Boarding <?php echo when($row['boarding_time']) ?>.
			</p>
			<div class="result-actions">
				<a class="btn btn-go" href="ticket?id=<?php echo e(urlencode($row['ticket_no'])) ?>"><?php echo icon('qr') ?>Show ticket</a>
				<a class="btn btn-quiet" href="transactions"><?php echo icon('history') ?>My tickets</a>
			</div>
			<?php } else { ?>
			<div class="signal" aria-hidden="true">
				<span class="lamp lamp-red"></span>
				<span class="lamp"></span>
			</div>
			<h1>Booking failed</h1>
			<p class="result-lede"><?php echo e($error) ?> No ticket was booked.</p>
			<div class="result-actions">
				<a class="btn btn-go" href="user#ticket"><?php echo icon('arrow_back') ?>Back to booking</a>
				<a class="btn btn-quiet" href="transactions"><?php echo icon('history') ?>My tickets</a>
			</div>
			<?php } ?>
		</div>
	</div>
<?php page_end(); ?>
