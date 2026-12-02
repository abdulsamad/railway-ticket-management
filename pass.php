<?php
	require __DIR__ . '/includes/app.php';

	$id = $_GET['id'] ?? '';
	$row = fetch_booking($conn, 'passgeneration', is_string($id) ? $id : '');

	if ($row) {
		$qr = qr_data_uri($row['ticket_no']);
	}
?>
<?php
	// fetch_booking() has already sent anonymous visitors to the login page.
	$admin = isset($_SESSION['admin_uid']);
	page_start($row ? 'Pass ' . $row['ticket_no'] : 'Pass not found', ['nav' => $admin ? 'admin' : 'user', 'active' => $admin ? 'dashboard' : 'tickets']);

	if ($row) {
		$validFrom = strtotime($row['valid_from']);
		$validEnd = pass_valid_until($row);
		$secondsLeft = max(0, $validEnd - time());
		$daysLeft = (int) ceil($secondsLeft / 86400);
		$percentLeft = round($secondsLeft / max(1, $validEnd - $validFrom) * 100);

		// What js/download.js draws into the downloadable pass image.
		$download = [
			'kind' => 'pass',
			'number' => $row['ticket_no'],
			'title' => duration_label($row['duration']) . ' Season Pass',
			'from' => ['Between', $row['source']],
			'to' => ['and', $row['destination']],
			'brand' => CITY['name'],
			'brandIcon' => ICONS['train'],
			'routeIcon' => ICONS['swap'],
			'facts' => [
				['Class', class_label($row['class'])],
				['Via', via_label($row['via'])],
				['Valid from', when($row['valid_from'], false)],
				['Valid until', when($row['valid_to'], false)],
				['Fare', rupees($row['fare'])],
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
		<h1 class="visually-hidden">Season pass <?php echo e($row['ticket_no']) ?></h1>
		<?php [$state] = booking_status('pass', $row); ?>
		<article class="pass-card<?php echo $state === 'expired' ? ' is-expired' : '' ?>">
			<div class="pass-band">
				<span><?php echo icon('train') ?><?php echo e(CITY['name']) ?></span>
				<span><?php echo duration_label($row['duration']) ?> Season Pass</span>
				<?php echo status_chip('pass', $row) ?>
			</div>
			<div class="pass-body">
				<div>
					<div class="ticket-route">
						<div class="station">
							<span class="station-label">Between</span>
							<span class="station-name"><?php echo e($row['source']) ?></span>
						</div>
						<?php echo icon('swap') ?>
						<div class="station">
							<span class="station-label">and</span>
							<span class="station-name"><?php echo e($row['destination']) ?></span>
						</div>
					</div>
					<dl class="facts">
						<div><dt>Class</dt><dd><?php echo class_label($row['class']) ?></dd></div>
						<div><dt>Via</dt><dd><?php echo e(via_label($row['via'])) ?></dd></div>
						<div><dt>Fare</dt><dd><?php echo rupees($row['fare']) ?></dd></div>
						<?php if ($admin) { ?>
						<div><dt>Booked by</dt><dd><?php echo e($row['uid']) ?></dd></div>
						<?php if ($row['payment_id']) { ?>
						<div><dt>Payment</dt><dd class="payment-id"><?php echo e($row['payment_id']) ?></dd></div>
						<?php } ?>
						<?php } ?>
					</dl>
				</div>
				<img class="qr" src="<?php echo $qr ?>" width="128" height="128" alt="QR code for pass <?php echo e($row['ticket_no']) ?>">
			</div>
			<div class="pass-validity">
				<div class="validity-dates">
					<span>From <strong><?php echo when($row['valid_from'], false) ?></strong></span>
					<span>Valid until <strong><?php echo when($row['valid_to'], false) ?></strong></span>
				</div>
				<div class="validity-bar" aria-hidden="true"><span style="width: <?php echo $percentLeft ?>%"></span></div>
				<p class="validity-left"><?php echo $daysLeft === 0 ? 'Expired' : ($daysLeft === 1 ? '1 day left' : $daysLeft . ' days left') ?></p>
				<p class="ticket-number mt-3"><?php echo e($row['ticket_no']) ?></p>
			</div>
		</article>
		<div class="ticket-actions">
			<a class="btn btn-go" href="<?php echo $qr ?>" download="<?php echo e(CITY['name']) ?>-pass-<?php echo e($row['ticket_no']) ?>.png" data-ticket-download><?php echo icon('download') ?>Download pass</a>
		</div>
		<script type="application/json" id="ticket-data"><?php echo json_encode($download, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
		<?php } else { ?>
		<div class="surface empty">
			<?php echo icon('pass') ?>
			<h1 class="page-title">We couldn't find that pass</h1>
			<p>Check the link, or open the pass from <?php echo $admin ? 'the bookings list' : 'My tickets' ?>.</p>
			<a class="btn btn-go" href="<?php echo $admin ? 'admin/dashboard' : 'transactions' ?>"><?php echo $admin ? 'All bookings' : 'My tickets' ?></a>
		</div>
		<?php } ?>
	</div>
<?php page_end(['scripts' => ['js/download.js']]); ?>
