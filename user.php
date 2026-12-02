<?php
	require __DIR__ . '/includes/app.php';

	require_user();

	// Boarding time: a day and a quarter hour, from the current quarter hour
	// (ticket_request() allows that much grace) to BOOKING_WINDOW_DAYS ahead,
	// prefilled with the next quarter hour at least 10 minutes away. js/booking.js
	// joins the two dropdowns into the boarding_time field the server checks.
	$now = time();
	$boardingMin = date('Y-m-d\TH:i', intdiv($now, 900) * 900);
	$boardingMax = date('Y-m-d\TH:i', $now + BOOKING_WINDOW_DAYS * 86400);
	$boardingDefault = (int) (ceil(($now + 600) / 900) * 900);
	$boardingDays = [];
	for ($i = 0; $i <= BOOKING_WINDOW_DAYS; $i++) {
		$day = strtotime("today +$i day", $now);
		$boardingDays[date('Y-m-d', $day)] = (['Today', 'Tomorrow'][$i] ?? date('D', $day)) . ', ' . date('j M', $day);
	}
	$boardingTimes = [];
	for ($minutes = 0; $minutes < 24 * 60; $minutes += 15) {
		$boardingTimes[sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60)] = date('g:i a', mktime(0, $minutes, 0, 1, 1, 2000));
	}

	page_start('Book tickets', [
		'nav' => 'user',
		'active' => 'book',
		'head' => '<script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>',
	]);
?>
	<section class="hero">
		<div class="container">
			<h1 class="visually-hidden">Book a journey ticket or season pass</h1>
			<?php echo signboard(CITY['tagline']) ?>
			<p class="hero-lede">Book before you reach the station and skip the ticket window queue.</p>
		</div>
	</section>

	<section class="booking container" aria-label="Book">
		<?php if (isset($_GET['welcome'])) { ?>
		<div class="notice notice-success welcome" role="status"><?php echo icon('check') ?><span>Your account is ready. Book your first ticket or season pass below.</span></div>
		<?php } ?>
		<div class="booking-card">
			<ul class="nav tabs" role="tablist">
				<li class="nav-item flex-fill" role="presentation">
					<button class="nav-link active w-100" id="ticket-tab" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#ticket-form" data-hash-tab="ticket" aria-controls="ticket-form" aria-selected="true">
						<?php echo icon('ticket') ?><span>Journey ticket</span>
					</button>
				</li>
				<li class="nav-item flex-fill" role="presentation">
					<button class="nav-link w-100" id="pass-tab" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#pass-form" data-hash-tab="pass" aria-controls="pass-form" aria-selected="false">
						<?php echo icon('pass') ?><span>Season pass</span>
					</button>
				</li>
			</ul>

			<div class="tab-content">
				<div class="tab-pane fade show active" id="ticket-form" role="tabpanel" aria-labelledby="ticket-tab" tabindex="0">
					<form action="bookticket" method="POST" class="booking-form" data-booking>
						<input type="hidden" name="kind" value="ticket">
						<?php echo csrf_field() ?>
						<input type="hidden" name="razorpay_order_id">
						<input type="hidden" name="razorpay_payment_id">
						<input type="hidden" name="razorpay_signature">

						<div class="route">
							<?php station_select('source', 'source', 'From', 'destination') ?>
							<button type="button" class="swap" data-swap="source,destination" aria-label="Swap From and To"><?php echo icon('swap') ?></button>
							<?php station_select('destination', 'destination', 'To', 'source') ?>
						</div>

						<div class="row g-3 mt-2">
							<div class="col-sm-6">
								<fieldset class="choice">
									<legend>Journey</legend>
									<div class="segmented">
										<input type="radio" class="btn-check" name="type" id="journey-single" value="1" checked>
										<label class="btn" for="journey-single">Single Journey</label>
										<input type="radio" class="btn-check" name="type" id="journey-return" value="2">
										<label class="btn" for="journey-return">Return Journey</label>
									</div>
								</fieldset>
							</div>
							<div class="col-sm-6">
								<fieldset class="choice">
									<legend>Class</legend>
									<div class="segmented">
										<?php class_choices('class'); ?>
									</div>
								</fieldset>
							</div>
							<div class="col-6 col-md-3">
								<div class="form-floating">
									<input type="number" class="form-control" id="number" name="number" placeholder="Passengers" value="1" min="1" max="10" inputmode="numeric" required aria-describedby="number-hint">
									<label for="number">Passengers</label>
								</div>
								<p class="field-hint" id="number-hint">Up to 10 on one ticket.</p>
							</div>
							<div class="col-6 col-md-3">
								<div class="form-floating">
									<select class="form-select" id="via" name="via" required data-picker aria-describedby="via-hint">
										<?php via_options(); ?>
									</select>
									<label for="via">Via</label>
								</div>
								<p class="field-hint" id="via-hint">Direct takes the shortest route.</p>
							</div>
							<div class="col-7 col-md-3">
								<div class="form-floating">
									<select class="form-select" id="boarding-day" data-picker data-boarding-day>
										<?php foreach ($boardingDays as $value => $label) { ?>
										<option value="<?php echo $value ?>"<?php echo $value === date('Y-m-d', $boardingDefault) ? ' selected' : '' ?>><?php echo $label ?></option>
										<?php } ?>
									</select>
									<label for="boarding-day">Boarding day</label>
								</div>
							</div>
							<div class="col-5 col-md-3">
								<div class="form-floating">
									<select class="form-select" id="boarding-clock" data-picker data-boarding-clock>
										<?php foreach ($boardingTimes as $value => $label) { ?>
										<option value="<?php echo $value ?>"<?php echo $value === date('H:i', $boardingDefault) ? ' selected' : '' ?>><?php echo $label ?></option>
										<?php } ?>
									</select>
									<label for="boarding-clock">Time</label>
								</div>
							</div>
							<input type="hidden" name="boarding_time" value="<?php echo date('Y-m-d\TH:i', $boardingDefault) ?>" data-min="<?php echo $boardingMin ?>" data-max="<?php echo $boardingMax ?>">
						</div>

						<?php booking_pay('ticket') ?>
					</form>
				</div>

				<div class="tab-pane fade" id="pass-form" role="tabpanel" aria-labelledby="pass-tab" tabindex="0">
					<form action="bookpass" method="POST" class="booking-form" data-booking>
						<input type="hidden" name="kind" value="pass">
						<?php echo csrf_field() ?>
						<input type="hidden" name="razorpay_order_id">
						<input type="hidden" name="razorpay_payment_id">
						<input type="hidden" name="razorpay_signature">

						<div class="route">
							<?php station_select('pass-source', 'source', 'From', 'pass-destination') ?>
							<button type="button" class="swap" data-swap="pass-source,pass-destination" aria-label="Swap From and To"><?php echo icon('swap') ?></button>
							<?php station_select('pass-destination', 'destination', 'To', 'pass-source') ?>
						</div>

						<div class="row g-3 mt-2">
							<div class="col-sm-6">
								<fieldset class="choice">
									<legend>Duration</legend>
									<div class="segmented">
										<input type="radio" class="btn-check" name="duration" id="monthly" value="1" checked>
										<label class="btn" for="monthly">Monthly</label>
										<input type="radio" class="btn-check" name="duration" id="quarterly" value="2">
										<label class="btn" for="quarterly">Quarterly</label>
									</div>
								</fieldset>
							</div>
							<div class="col-sm-6">
								<fieldset class="choice">
									<legend>Class</legend>
									<div class="segmented">
										<?php class_choices('pass-class'); ?>
									</div>
								</fieldset>
							</div>
							<div class="col-sm-6">
								<div class="form-floating">
									<select class="form-select" id="pass-via" name="via" required data-picker aria-describedby="pass-via-hint">
										<?php via_options(); ?>
									</select>
									<label for="pass-via">Via</label>
								</div>
								<p class="field-hint" id="pass-via-hint">Direct takes the shortest route.</p>
							</div>
						</div>

						<?php booking_pay('pass') ?>
					</form>
				</div>
			</div>
		</div>

	</section>

	<section class="features container" aria-labelledby="features-title">
		<h2 id="features-title">Why book with <?php echo e(CITY['name']) ?></h2>
		<div class="row g-4">
			<div class="col-md-4">
				<div class="feature">
					<span class="feature-icon"><?php echo icon('schedule') ?></span>
					<div>
						<h3>Book on the way</h3>
						<p>Buy your ticket up to 10 minutes before departure and head straight to the platform.</p>
					</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="feature">
					<span class="feature-icon"><?php echo icon('qr') ?></span>
					<div>
						<h3>QR code on your phone</h3>
						<p>Every ticket and pass has a QR code you can show or download. No paper needed.</p>
					</div>
				</div>
			</div>
			<div class="col-md-4">
				<div class="feature">
					<span class="feature-icon"><?php echo icon('history') ?></span>
					<div>
						<h3>All bookings in one place</h3>
						<p>My tickets keeps every journey ticket and season pass you've bought.</p>
					</div>
				</div>
			</div>
		</div>
	</section>
<?php page_end(['scripts' => ['js/picker.js', 'js/booking.js']]); ?>
