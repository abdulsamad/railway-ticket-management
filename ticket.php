<?php
	require __DIR__ . '/includes/app.php';

	$id = $_GET['id'] ?? '';
	$row = fetch_booking($conn, 'ticketgeneration', is_string($id) ? $id : '');

	if ($row) {
		$qr = qr_data_uri($row['ticket_no']);
	}
?>
<?php
	// fetch_booking() has already sent anonymous visitors to the login page.
	$admin = isset($_SESSION['admin_uid']);
	page_start($row ? 'Ticket ' . $row['ticket_no'] : 'Ticket not found', ['nav' => $admin ? 'admin' : 'user', 'active' => $admin ? 'dashboard' : 'tickets']);

	if ($row) {
		// What js/download.js draws into the downloadable ticket image.
		$download = [
			'kind' => 'ticket',
			'number' => $row['ticket_no'],
			'title' => class_label($row['class']) . ', ' . type_label($row['type']),
			'from' => ['From', $row['source']],
			'to' => ['To', $row['destination']],
			'brand' => CITY['name'],
			'brandIcon' => ICONS['train'],
			'routeIcon' => ICONS[$row['type'] == 2 ? 'swap' : 'arrow_forward'],
			'facts' => [
				['Boarding', when($row['boarding_time'])],
				['Via', via_label($row['via'])],
				['Passengers', (string) $row['no_of_ticket']],
				['Fare', rupees($row['fare'])],
				['Booked', when($row['booking_time'])],
			],
			'qr' => $qr,
		];
		if ($admin) {
			$download['facts'][] = ['Booked by', $row['uid']];
		}
	}
?>
	<div class="container page">
		<a class="back-link" href="<?php echo $admin ? 'admin/dashboard' : 'transactions' ?>"><?php echo icon('arrow_back') ?><?php echo $admin ? 'All bookings' : 'My tickets' ?></a>
		<?php if ($row) { ?>
		<h1 class="visually-hidden">Journey ticket <?php echo e($row['ticket_no']) ?></h1>
		<?php [$state] = booking_status('ticket', $row); ?>
		<article class="ticket<?php echo $state === 'expired' ? ' is-expired' : '' ?>">
			<div class="ticket-main">
				<div class="ticket-head">
					<span class="ticket-brand"><?php echo icon('train') ?><?php echo e(CITY['name']) ?></span>
					<span class="ticket-kind"><?php echo class_label($row['class']) ?>, <?php echo type_label($row['type']) ?></span>
				</div>
				<div class="ticket-route">
					<div class="station">
						<span class="station-label">From</span>
						<span class="station-name"><?php echo e($row['source']) ?></span>
					</div>
					<?php echo icon($row['type'] == 2 ? 'swap' : 'arrow_forward') ?>
					<div class="station">
						<span class="station-label">To</span>
						<span class="station-name"><?php echo e($row['destination']) ?></span>
					</div>
				</div>
				<dl class="facts">
					<div><dt>Boarding</dt><dd><?php echo when($row['boarding_time']) ?></dd></div>
					<div><dt>Via</dt><dd><?php echo e(via_label($row['via'])) ?></dd></div>
					<div><dt>Passengers</dt><dd><?php echo e($row['no_of_ticket']) ?></dd></div>
					<div><dt>Fare</dt><dd><?php echo rupees($row['fare']) ?></dd></div>
					<div><dt>Booked</dt><dd><?php echo when($row['booking_time']) ?></dd></div>
					<div><dt>Valid</dt><dd><?php echo time_span(ticket_valid_from($row), ticket_valid_until($row)) ?></dd></div>
					<div><dt>Status</dt><dd><?php echo status_chip('ticket', $row) ?></dd></div>
					<?php if ($admin) { ?>
					<div><dt>Booked by</dt><dd><?php echo e($row['uid']) ?></dd></div>
					<?php if ($row['payment_id']) { ?>
					<div><dt>Payment</dt><dd class="payment-id"><?php echo e($row['payment_id']) ?></dd></div>
					<?php } ?>
					<?php } ?>
				</dl>
			</div>
			<div class="ticket-stub">
				<img class="qr" src="<?php echo $qr ?>" width="160" height="160" alt="QR code for ticket <?php echo e($row['ticket_no']) ?>">
				<p class="ticket-number"><?php echo e($row['ticket_no']) ?></p>
			</div>
		</article>
		<div class="ticket-actions">
			<a class="btn btn-go" href="<?php echo $qr ?>" download="<?php echo e(CITY['name']) ?>-ticket-<?php echo e($row['ticket_no']) ?>.png" data-ticket-download><?php echo icon('download') ?>Download ticket</a>
		</div>
		<script type="application/json" id="ticket-data"><?php echo json_encode($download, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
		<?php } else { ?>
		<div class="surface empty">
			<?php echo icon('ticket') ?>
			<h1 class="page-title">We couldn't find that ticket</h1>
			<p>Check the link, or open the ticket from <?php echo $admin ? 'the bookings list' : 'My tickets' ?>.</p>
			<a class="btn btn-go" href="<?php echo $admin ? 'admin/dashboard' : 'transactions' ?>"><?php echo $admin ? 'All bookings' : 'My tickets' ?></a>
		</div>
		<?php } ?>
	</div>
<?php page_end(['scripts' => ['js/download.js']]); ?>
