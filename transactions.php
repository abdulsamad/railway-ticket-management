<?php
	require __DIR__ . '/includes/app.php';
	require __DIR__ . '/includes/bookings.php';

	$uid = require_user();

	$stmt = $conn->prepare('SELECT * FROM ticketgeneration WHERE uid = ? ORDER BY booking_time DESC');
	$stmt->bind_param('s', $uid);
	$stmt->execute();
	$result = $stmt->get_result();

	$stmt = $conn->prepare('SELECT * FROM passgeneration WHERE uid = ? ORDER BY booking_time DESC');
	$stmt->bind_param('s', $uid);
	$stmt->execute();
	$result1 = $stmt->get_result();
?>
<?php page_start('My tickets', ['nav' => 'user', 'active' => 'tickets']); ?>
	<div class="container page">
		<div class="page-head">
			<div>
				<h1 class="page-title">My tickets</h1>
				<p class="page-lede">Your journey tickets and season passes, newest first. Open one to see its QR code.</p>
			</div>
			<?php if ($result->num_rows + $result1->num_rows > 0) { ?>
			<a class="btn btn-go" href="user#ticket"><?php echo icon('ticket') ?>Book a ticket</a>
			<?php } ?>
		</div>
		<?php bookings_tabs($result, $result1); ?>
	</div>
<?php page_end(); ?>
