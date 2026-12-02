<?php
	require __DIR__ . '/../includes/app.php';
	require __DIR__ . '/../includes/bookings.php';
	require __DIR__ . '/../includes/admin.php';

	require_admin();

	$stats = dashboard_stats($conn);
	$routes = busiest_routes($conn);
	$busiest = $routes ? max(array_column($routes, 'bookings')) : 0;

	$filters = booking_filters();
	$view = $filters['view'];
	$counts = [
		'tickets' => count_bookings($conn, 'tickets', $filters),
		'passes' => count_bookings($conn, 'passes', $filters),
	];
	$page = current_page($counts[$view]);
	$rows = fetch_bookings($conn, $filters, PER_PAGE, ($page - 1) * PER_PAGE);
	$filtered = array_diff_key(filter_query($filters), ['view' => true]) !== [];
	// Link to the list without one filter, for its chip's remove button.
	$without = fn (string $key) => '?' . e(http_build_query(filter_query([$key => ''] + $filters))) . '#bookings-title';

	// Query string for a view with the current filters. Links and forms that
	// change the list jump back down to it (#bookings-title).
	$viewLink = fn (string $to) => '?' . e(http_build_query(['view' => $to] + filter_query($filters))) . '#bookings-title';
	$noun = $view === 'tickets' ? 'journey ticket' : 'season pass';
?>
<?php page_start('Dashboard', ['base' => '../', 'nav' => 'admin', 'active' => 'dashboard']); ?>
	<div class="container page">
		<div class="page-head">
			<div>
				<h1 class="page-title">Dashboard</h1>
				<p class="page-lede"><?php echo date('l, j F Y') ?></p>
			</div>
		</div>

		<section class="board" aria-label="Today at a glance">
			<div class="board-cell">
				<span class="board-label">Bookings today</span>
				<span class="board-value"><?php echo number_format($stats['today']) ?></span>
			</div>
			<div class="board-cell">
				<span class="board-label">Revenue in <?php echo date('F') ?></span>
				<span class="board-value"><?php echo rupees($stats['revenue']) ?></span>
			</div>
			<div class="board-cell">
				<span class="board-label">Active season passes</span>
				<span class="board-value"><?php echo number_format($stats['active_passes']) ?></span>
			</div>
			<div class="board-cell">
				<span class="board-label">Registered passengers</span>
				<span class="board-value"><?php echo number_format($stats['passengers']) ?></span>
			</div>
		</section>

		<div class="row g-4 mb-4">
			<div class="col-lg-7">
				<section class="surface panel" aria-labelledby="routes-title">
					<h2 class="panel-title" id="routes-title">Busiest routes</h2>
					<p class="panel-lede">Tickets and passes booked in the last 30 days, both directions together.</p>
					<?php if ($routes) { ?>
					<ol class="route-bars">
						<?php foreach ($routes as $route) { ?>
						<li>
							<a class="route-name" href="?route=<?php echo e(urlencode($route['a'] . '|' . $route['b'])) ?>#bookings-title"><?php echo e($route['a']) ?><?php echo icon('swap') ?><?php echo e($route['b']) ?></a>
							<span class="route-bar" aria-hidden="true"><span style="width: <?php echo round($route['bookings'] / $busiest * 100) ?>%"></span></span>
							<span class="route-count"><?php echo $route['bookings'] ?> <span class="visually-hidden">bookings</span></span>
						</li>
						<?php } ?>
					</ol>
					<?php } else { ?>
					<p class="panel-empty">No bookings in the last 30 days.</p>
					<?php } ?>
				</section>
			</div>
			<div class="col-lg-5">
				<section class="surface panel" aria-labelledby="check-title">
					<h2 class="panel-title" id="check-title">Verify a ticket</h2>
					<p class="panel-lede">Type the number printed under a ticket's QR code, or <a href="verify">scan the code</a>.</p>
					<form action="verify" method="get" class="stack">
						<div class="form-floating">
							<input type="text" class="form-control ticket-input" id="quick-number" name="no" placeholder="Ticket or pass number" autocomplete="off" autocapitalize="characters" spellcheck="false" required>
							<label for="quick-number">Ticket or pass number</label>
						</div>
						<button type="submit" class="btn btn-quiet"><?php echo icon('verified') ?>Verify</button>
					</form>
				</section>
			</div>
		</div>

		<section aria-labelledby="bookings-title">
			<div class="section-head">
				<h2 class="section-title" id="bookings-title">Bookings</h2>
				<?php if ($counts[$view] > 0) { ?>
				<a class="btn btn-quiet" href="export?<?php echo e(http_build_query(filter_query($filters))) ?>"><?php echo icon('download') ?>Export <?php echo $counts[$view] ?> <?php echo $noun . ($counts[$view] === 1 ? '' : ($view === 'tickets' ? 's' : 'es')) ?> (CSV)</a>
				<?php } ?>
			</div>
			<?php if ($filters['user'] !== '' || $filters['route'] !== '') { ?>
			<ul class="filter-chips" aria-label="Showing only">
				<?php if ($filters['user'] !== '') { ?>
				<li><a class="chip" href="<?php echo $without('user') ?>">Passenger <strong><?php echo e($filters['user']) ?></strong><?php echo icon('close') ?><span class="visually-hidden">Remove</span></a></li>
				<?php } ?>
				<?php if ($filters['route'] !== '') { [$routeA, $routeB] = explode('|', $filters['route']); ?>
				<li><a class="chip" href="<?php echo $without('route') ?>">Route <strong><?php echo e($routeA) ?><span class="visually-hidden"> and </span><?php echo icon('swap') ?><?php echo e($routeB) ?></strong><?php echo icon('close') ?><span class="visually-hidden">Remove</span></a></li>
				<?php } ?>
			</ul>
			<?php } ?>
			<form class="filters surface" method="get" action="dashboard#bookings-title" role="search" aria-label="Filter bookings">
				<input type="hidden" name="view" value="<?php echo $view ?>">
				<?php foreach (['user', 'route'] as $key) { ?>
				<?php if ($filters[$key] !== '') { ?>
				<input type="hidden" name="<?php echo $key ?>" value="<?php echo e($filters[$key]) ?>">
				<?php } ?>
				<?php } ?>
				<div class="form-floating filter-search">
					<input type="search" class="form-control" id="filter-q" name="q" placeholder="Ticket number or username" value="<?php echo e($filters['q']) ?>" autocapitalize="none" spellcheck="false">
					<label for="filter-q">Ticket number or username</label>
				</div>
				<div class="form-floating">
					<select class="form-select" id="filter-station" name="station" data-picker data-picker-search="Search stations">
						<option value="">Any station</option>
						<?php foreach (stations() as $station) { ?>
						<option value="<?php echo e($station) ?>"<?php echo $station === $filters['station'] ? ' selected' : '' ?>><?php echo e($station) ?></option>
						<?php } ?>
					</select>
					<label for="filter-station">Station</label>
				</div>
				<div class="form-floating">
					<input type="date" class="form-control" id="filter-from" name="from" placeholder="Booked from" value="<?php echo e($filters['from']) ?>">
					<label for="filter-from">Booked from</label>
				</div>
				<div class="form-floating">
					<input type="date" class="form-control" id="filter-to" name="to" placeholder="Booked to" value="<?php echo e($filters['to']) ?>">
					<label for="filter-to">Booked to</label>
				</div>
				<div class="filter-actions">
					<button type="submit" class="btn btn-go"><?php echo icon('search') ?>Search</button>
					<?php if ($filtered) { ?>
					<a class="btn btn-quiet" href="?view=<?php echo $view ?>#bookings-title">Clear</a>
					<?php } ?>
				</div>
			</form>

			<div class="surface booking-tabs">
				<nav class="nav tabs" aria-label="Booking type">
					<a class="nav-link<?php echo $view === 'tickets' ? ' active' : '' ?>" id="tickets-tab" href="<?php echo $viewLink('tickets') ?>"<?php echo $view === 'tickets' ? ' aria-current="page"' : '' ?>>
						<?php echo icon('ticket') ?><span>Journey tickets</span><span class="count"><?php echo $counts['tickets'] ?></span>
					</a>
					<a class="nav-link<?php echo $view === 'passes' ? ' active' : '' ?>" id="passes-tab" href="<?php echo $viewLink('passes') ?>"<?php echo $view === 'passes' ? ' aria-current="page"' : '' ?>>
						<?php echo icon('pass') ?><span>Season passes</span><span class="count"><?php echo $counts['passes'] ?></span>
					</a>
				</nav>
				<?php if ($counts[$view] === 0) {
					empty_bookings($view === 'tickets' ? 'ticket' : 'pass', $filtered
						? 'No ' . ($view === 'tickets' ? 'journey tickets' : 'season passes') . ' match these filters.'
						: 'No ' . ($view === 'tickets' ? 'journey tickets' : 'season passes') . ' have been booked yet.');
				} elseif ($view === 'tickets') {
					ticket_table($rows, true, 'tickets-tab');
				} else {
					pass_table($rows, true, 'passes-tab');
				} ?>
				<div class="list-foot">
					<?php pager($page, PER_PAGE, $counts[$view], filter_query($filters), '#bookings-title'); ?>
				</div>
			</div>
		</section>
	</div>
<?php page_end(['base' => '../', 'scripts' => ['js/picker.js']]); ?>
