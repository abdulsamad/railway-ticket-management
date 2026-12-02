<?php
	require __DIR__ . '/../includes/app.php';
	require __DIR__ . '/../includes/bookings.php';
	require __DIR__ . '/../includes/admin.php';

	require_admin();

	$search = substr(get_string('q'), 0, 50);
	$total = count_passengers($conn, $search);
	$page = current_page($total);
	$passengers = fetch_passengers($conn, $search, ($page - 1) * PER_PAGE);
?>
<?php page_start('Passengers', ['base' => '../', 'nav' => 'admin', 'active' => 'passengers']); ?>
	<div class="container page">
		<div class="page-head">
			<div>
				<h1 class="page-title">Passengers</h1>
				<p class="page-lede">Everyone with an account on <?php echo e(CITY['name']) ?>, newest first. Open a passenger to see their bookings.</p>
			</div>
		</div>

		<form class="filters filters-compact surface" method="get" action="passengers" role="search" aria-label="Find a passenger">
			<div class="form-floating filter-search">
				<input type="search" class="form-control" id="passenger-q" name="q" placeholder="Username or phone" value="<?php echo e($search) ?>" autocapitalize="none" spellcheck="false">
				<label for="passenger-q">Username or phone</label>
			</div>
			<div class="filter-actions">
				<button type="submit" class="btn btn-go"><?php echo icon('search') ?>Search</button>
				<?php if ($search !== '') { ?>
				<a class="btn btn-quiet" href="passengers">Clear</a>
				<?php } ?>
			</div>
		</form>

		<div class="surface booking-tabs">
			<?php if (!$passengers) {
				empty_bookings('group', $search === '' ? 'Nobody has registered yet.' : 'No passenger matches "' . e($search) . '".');
			} else { ?>
			<div class="table-wrap" role="region" aria-label="Passengers" tabindex="0">
				<table class="bookings">
					<thead>
						<tr>
							<th scope="col">Username</th>
							<th scope="col">Phone</th>
							<th scope="col">Joined</th>
							<th scope="col" class="num">Tickets</th>
							<th scope="col" class="num">Passes</th>
							<th scope="col" class="num">Spent</th>
							<th scope="col">Last booking</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($passengers as $passenger) { ?>
						<tr>
							<th scope="row" data-label="Username"><a href="dashboard?user=<?php echo e(urlencode($passenger['uid'])) ?>"><?php echo e($passenger['uid']) ?></a></th>
							<td data-label="Phone"><?php echo e($passenger['phone']) ?></td>
							<td data-label="Joined"><?php echo when($passenger['trn_date'], false) ?></td>
							<td data-label="Tickets" class="num"><?php echo $passenger['tickets'] ?></td>
							<td data-label="Passes" class="num"><?php echo $passenger['passes'] ?></td>
							<td data-label="Spent" class="num"><?php echo rupees($passenger['spent']) ?></td>
							<td data-label="Last booking"><?php echo $passenger['last_booking'] ? when($passenger['last_booking']) : 'None yet' ?></td>
						</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>
			<?php } ?>
			<div class="list-foot">
				<?php pager($page, PER_PAGE, $total, array_filter(['q' => $search])); ?>
			</div>
		</div>
	</div>
<?php page_end(['base' => '../']); ?>
