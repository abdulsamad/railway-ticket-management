<?php
// Ticket and pass tables shared by the passenger's "My tickets" page and the
// admin pages, and the ticket check shared by admin/verify.php and check.php.
// $admin adds who booked and paid, and links from the admin folder.

// Journey tickets and season passes as two tabs, for "My tickets".
function bookings_tabs(mysqli_result $tickets, mysqli_result $passes): void
{
	?>
	<div class="surface booking-tabs">
		<ul class="nav tabs" role="tablist">
			<li class="nav-item flex-fill" role="presentation">
				<button class="nav-link active w-100" id="tickets-tab" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#tickets-panel" aria-controls="tickets-panel" aria-selected="true">
					<?php echo icon('ticket') ?><span>Journey tickets</span><span class="count"><?php echo $tickets->num_rows ?></span>
				</button>
			</li>
			<li class="nav-item flex-fill" role="presentation">
				<button class="nav-link w-100" id="passes-tab" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#passes-panel" aria-controls="passes-panel" aria-selected="false">
					<?php echo icon('pass') ?><span>Season passes</span><span class="count"><?php echo $passes->num_rows ?></span>
				</button>
			</li>
		</ul>
		<div class="tab-content">
			<div class="tab-pane fade show active" id="tickets-panel" role="tabpanel" aria-labelledby="tickets-tab" tabindex="0">
				<?php if ($tickets->num_rows === 0) {
					empty_bookings('ticket', 'You have no journey tickets yet. Book one and it will be listed here.', 'user#ticket', 'Book a ticket');
				} else {
					ticket_table($tickets, false, 'tickets-tab');
				} ?>
			</div>
			<div class="tab-pane fade" id="passes-panel" role="tabpanel" aria-labelledby="passes-tab" tabindex="0">
				<?php if ($passes->num_rows === 0) {
					empty_bookings('pass', 'You have no season passes yet. Buy a monthly or quarterly pass for your daily route.', 'user#pass', 'Buy a season pass');
				} else {
					pass_table($passes, false, 'passes-tab');
				} ?>
			</div>
		</div>
	</div>
	<?php
}

function ticket_table(mysqli_result $rows, bool $admin, string $labelledBy): void
{
	$base = $admin ? '../' : '';
	?>
	<div class="table-wrap" role="region" aria-labelledby="<?php echo $labelledBy ?>" tabindex="0">
		<table class="bookings">
			<thead>
				<tr>
					<th scope="col">Ticket</th>
					<th scope="col">Status</th>
					<?php if ($admin) { ?><th scope="col">Passenger</th><?php } ?>
					<th scope="col">Route</th>
					<th scope="col">Class</th>
					<th scope="col">Journey</th>
					<th scope="col" class="num">Passengers</th>
					<th scope="col" class="num">Fare</th>
					<th scope="col">Boarding</th>
					<th scope="col" class="col-booked">Booked</th>
				</tr>
			</thead>
			<tbody>
				<?php while ($row = $rows->fetch_assoc()) { ?>
				<tr>
					<th scope="row" data-label="Ticket"><a class="ticket-link" href="<?php echo $base ?>ticket?id=<?php echo e(urlencode($row['ticket_no'])) ?>"><?php echo e($row['ticket_no']) ?></a></th>
					<td data-label="Status" class="cell-status"><?php echo status_chip('ticket', $row) ?></td>
					<?php if ($admin) { ?><td data-label="Passenger"><a href="dashboard?user=<?php echo e(urlencode($row['uid'])) ?>"><?php echo e($row['uid']) ?></a></td><?php } ?>
					<td data-label="Route" class="cell-route"><?php echo route_cell($row['source'], $row['destination'], $row['type'] == 2, $row['via']) ?></td>
					<td data-label="Class"><?php echo class_label($row['class']) ?></td>
					<td data-label="Journey"><?php echo type_label($row['type']) ?></td>
					<td data-label="Passengers" class="num"><?php echo e($row['no_of_ticket']) ?></td>
					<td data-label="Fare" class="num"><?php echo rupees($row['fare']) ?></td>
					<td data-label="Boarding"><?php echo when($row['boarding_time']) ?></td>
					<td data-label="Booked" class="col-booked"><?php echo when($row['booking_time'], false) ?></td>
				</tr>
				<?php } ?>
			</tbody>
		</table>
	</div>
	<?php
}

function pass_table(mysqli_result $rows, bool $admin, string $labelledBy): void
{
	$base = $admin ? '../' : '';
	?>
	<div class="table-wrap" role="region" aria-labelledby="<?php echo $labelledBy ?>" tabindex="0">
		<table class="bookings">
			<thead>
				<tr>
					<th scope="col">Pass</th>
					<th scope="col">Status</th>
					<?php if ($admin) { ?><th scope="col">Passenger</th><?php } ?>
					<th scope="col">Route</th>
					<th scope="col">Class</th>
					<th scope="col">Duration</th>
					<th scope="col" class="num">Fare</th>
					<th scope="col">Valid until</th>
					<th scope="col" class="col-booked">Booked</th>
				</tr>
			</thead>
			<tbody>
				<?php while ($row = $rows->fetch_assoc()) { ?>
				<tr>
					<th scope="row" data-label="Pass"><a class="ticket-link" href="<?php echo $base ?>pass?id=<?php echo e(urlencode($row['ticket_no'])) ?>"><?php echo e($row['ticket_no']) ?></a></th>
					<td data-label="Status" class="cell-status"><?php echo status_chip('pass', $row) ?></td>
					<?php if ($admin) { ?><td data-label="Passenger"><a href="dashboard?view=passes&amp;user=<?php echo e(urlencode($row['uid'])) ?>"><?php echo e($row['uid']) ?></a></td><?php } ?>
					<td data-label="Route" class="cell-route"><?php echo route_cell($row['source'], $row['destination'], true, $row['via']) ?></td>
					<td data-label="Class"><?php echo class_label($row['class']) ?></td>
					<td data-label="Duration"><?php echo duration_label($row['duration']) ?></td>
					<td data-label="Fare" class="num"><?php echo rupees($row['fare']) ?></td>
					<td data-label="Valid until"><?php echo when($row['valid_to'], false) ?></td>
					<td data-label="Booked" class="col-booked"><?php echo when($row['booking_time'], false) ?></td>
				</tr>
				<?php } ?>
			</tbody>
		</table>
	</div>
	<?php
}

// "CSMT -> Thane" with an arrow icon; a two-way arrow for returns and passes.
// A route through a via station says so underneath.
function route_cell(string $from, string $to, bool $bothWays, string $via = 'none'): string
{
	return '<span class="route-cell">' . e($from)
		. '<span class="visually-hidden">' . ($bothWays ? ' and ' : ' to ') . '</span>'
		. icon($bothWays ? 'swap' : 'arrow_forward') . e($to) . '</span>'
		. ($via !== 'none' ? '<span class="route-via">via ' . e(via_label($via)) . '</span>' : '');
}

function empty_bookings(string $iconName, string $message, string $href = '', string $action = ''): void
{
	?>
	<div class="empty">
		<?php echo icon($iconName) ?>
		<p><?php echo $message ?></p>
		<?php if ($href !== '') { ?>
		<a class="btn btn-go" href="<?php echo $href ?>"><?php echo icon($iconName) ?><?php echo $action ?></a>
		<?php } ?>
	</div>
	<?php
}

// Previous and next links for a paged list. $query holds the page's other
// GET parameters so filters survive paging; $anchor scrolls back to the list.
function pager(int $page, int $perPage, int $total, array $query, string $anchor = ''): void
{
	$pages = max(1, (int) ceil($total / $perPage));
	if ($pages === 1) {
		return;
	}
	$first = ($page - 1) * $perPage + 1;
	$last = min($total, $page * $perPage);
	$link = fn (int $to) => '?' . e(http_build_query($query + ['page' => $to])) . $anchor;
	?>
	<nav class="pager" aria-label="Pages">
		<p><?php echo $first ?>-<?php echo $last ?> of <?php echo $total ?></p>
		<div>
			<?php if ($page > 1) { ?>
			<a class="btn btn-quiet" href="<?php echo $link($page - 1) ?>" rel="prev"><?php echo icon('chevron_left') ?>Newer</a>
			<?php } ?>
			<?php if ($page < $pages) { ?>
			<a class="btn btn-quiet" href="<?php echo $link($page + 1) ?>" rel="next">Older<?php echo icon('chevron_right') ?></a>
			<?php } ?>
		</div>
	</nav>
	<?php
}

// The number box (and QR scanner, where the browser has one) for checking a
// ticket. $verb names the button: staff verify, passengers check.
function check_form(string $action, string $number, string $verb = 'Check'): void
{
	?>
	<form class="surface verify-form" method="get" action="<?php echo $action ?>" data-verify-form>
		<div class="form-floating">
			<input type="text" class="form-control ticket-input" id="number" name="no" placeholder="Ticket or pass number" value="<?php echo e($number) ?>" autocomplete="off" autocapitalize="characters" spellcheck="false" required>
			<label for="number">Ticket or pass number</label>
		</div>
		<button type="submit" class="btn btn-go"><?php echo icon('verified') ?><?php echo $verb ?></button>
		<button type="button" class="btn btn-quiet" data-scan hidden><?php echo icon('camera') ?>Scan QR code</button>
	</form>

	<dialog class="scanner" data-scanner aria-labelledby="scanner-title">
		<h2 class="panel-title" id="scanner-title">Scan QR code</h2>
		<div class="scanner-view">
			<video muted playsinline></video>
			<span class="scanner-frame" aria-hidden="true"></span>
		</div>
		<p class="scanner-status" data-scan-status role="status">Point the camera at the ticket's QR code.</p>
		<form method="dialog">
			<button class="btn btn-quiet w-100">Cancel</button>
		</form>
	</dialog>
	<?php
}

// Whether a ticket or pass is valid, for the number that was checked. $found is
// find_booking()'s result. Without $admin it shows only what is printed on the
// ticket: never who booked it, what they paid or how.
function booking_verdict(string $number, ?array $found, bool $admin): void
{
	if ($number === '') {
		return;
	}
	if (!$found) {
		?>
		<section class="verdict verdict-none" aria-labelledby="verdict-title">
			<div class="verdict-head">
				<?php echo icon('search') ?>
				<div>
					<h2 class="verdict-state" id="verdict-title" tabindex="-1">Not found</h2>
					<p>No ticket or pass has the number <span class="ticket-number"><?php echo e($number) ?></span>. Check the number and try again.</p>
				</div>
			</div>
		</section>
		<?php
		return;
	}
	[$kind, $row] = $found;
	[$state, $label] = booking_status($kind, $row);
	$until = $kind === 'pass' ? pass_valid_until($row) : ticket_valid_until($row);
	?>
	<section class="verdict verdict-<?php echo $state ?>" aria-labelledby="verdict-title">
		<div class="verdict-head">
			<span class="signal-lamp" aria-hidden="true"></span>
			<div>
				<h2 class="verdict-state" id="verdict-title" tabindex="-1"><?php echo ['expired' => 'Expired', 'upcoming' => 'Not valid yet'][$state] ?? 'Valid' ?></h2>
				<p>
					<?php if ($kind === 'pass' && $state === 'expired') { ?>
					This pass has expired. Its last day was <?php echo date('j M Y', $until - 1) ?>.
					<?php } elseif ($kind === 'pass') { ?>
					Valid through <?php echo date('j M Y', $until - 1) ?><?php echo $state === 'ending' ? ' (' . strtolower($label) . ')' : '' ?>.
					<?php } elseif ($state === 'expired') { ?>
					This ticket expired on <?php echo date('j M Y, g:i a', $until) ?>.
					<?php } elseif ($state === 'upcoming') { ?>
					It can be used from <?php echo date('j M Y, g:i a', ticket_valid_from($row)) ?>, an hour before its boarding time.
					<?php } else { ?>
					Valid until <?php echo date('j M Y, g:i a', $until) ?>.
					<?php } ?>
				</p>
			</div>
		</div>
		<dl class="facts verdict-facts">
			<div><dt><?php echo $kind === 'pass' ? 'Season pass' : 'Journey ticket' ?></dt><dd class="ticket-number"><?php echo e($row['ticket_no']) ?></dd></div>
			<div><dt>From</dt><dd><?php echo e($row['source']) ?></dd></div>
			<div><dt>To</dt><dd><?php echo e($row['destination']) ?></dd></div>
			<div><dt>Via</dt><dd><?php echo e(via_label($row['via'])) ?></dd></div>
			<?php if ($kind === 'ticket') { ?>
			<div><dt>Ticket</dt><dd><?php echo class_label($row['class']) ?>, <?php echo type_label($row['type']) ?></dd></div>
			<div><dt>Passengers</dt><dd><?php echo e($row['no_of_ticket']) ?></dd></div>
			<div><dt>Boarding</dt><dd><?php echo when($row['boarding_time']) ?></dd></div>
			<?php } else { ?>
			<div><dt>Pass</dt><dd><?php echo class_label($row['class']) ?>, <?php echo duration_label($row['duration']) ?></dd></div>
			<div><dt>Valid from</dt><dd><?php echo when($row['valid_from'], false) ?></dd></div>
			<?php } ?>
			<?php if ($admin) { ?>
			<div><dt>Passenger</dt><dd><?php echo e($row['uid']) ?></dd></div>
			<div><dt>Paid</dt><dd><?php echo rupees($row['fare']) ?></dd></div>
			<?php } ?>
		</dl>
		<?php if ($admin) { ?>
		<a class="btn btn-quiet" href="../<?php echo $kind ?>?id=<?php echo e(urlencode($row['ticket_no'])) ?>"><?php echo icon($kind === 'pass' ? 'pass' : 'ticket') ?>Open <?php echo $kind === 'pass' ? 'pass' : 'ticket' ?></a>
		<?php } ?>
	</section>
	<?php
}
