<?php
	require __DIR__ . '/../includes/app.php';
	require __DIR__ . '/../includes/bookings.php';

	require_admin();

	// Ticket numbers are upper case; the QR code holds the same number.
	$number = strtoupper(substr(get_string('no'), 0, 64));
	$found = $number === '' ? null : find_booking($conn, $number);
?>
<?php page_start('Verify ticket', ['base' => '../', 'nav' => 'admin', 'active' => 'verify']); ?>
	<div class="container page verify">
		<div class="page-head">
			<div>
				<h1 class="page-title">Verify a ticket</h1>
				<p class="page-lede">Check a journey ticket or season pass by the number under its QR code, or scan the code.</p>
			</div>
		</div>

		<?php check_form('verify', $number, 'Verify'); ?>
		<?php booking_verdict($number, $found, true); ?>
	</div>
<?php page_end(['base' => '../', 'scripts' => ['js/scan.js']]); ?>
