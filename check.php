<?php
	require __DIR__ . '/includes/app.php';
	require __DIR__ . '/includes/bookings.php';

	// Anyone can check a ticket or pass here, signed in or not, like a PNR status
	// check. That's safe because ticket numbers end in 32 random bits (see
	// new_ticket_number()), so they can't be guessed, and the page shows only
	// what is printed on the ticket itself: never who booked it, what they paid
	// or how.
	$number = strtoupper(substr(get_string('no'), 0, 64));
	$found = $number === '' ? null : find_booking($conn, $number);
	$signedIn = isset($_SESSION['uid']);
?>
<?php page_start('Check a ticket', ['nav' => $signedIn ? 'user' : null]); ?>
	<div class="container page verify">
		<div class="page-head">
			<div>
				<h1 class="page-title">Check a ticket</h1>
				<p class="page-lede">
					See whether a journey ticket or season pass is valid, using the number under its QR code.
					<?php if (!$signedIn) { ?><a href="./">Sign in</a> to see all your tickets.<?php } ?>
				</p>
			</div>
		</div>

		<?php check_form('check', $number); ?>
		<?php booking_verdict($number, $found, false); ?>
	</div>
<?php page_end(['scripts' => ['js/scan.js']]); ?>
