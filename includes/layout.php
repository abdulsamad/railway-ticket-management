<?php
// Shared page chrome: document head, app bar, footer and icons.
// Options for page_start() and page_end():
//   base   - path back to the site root: '' for root pages, '../' for admin pages
//   nav    - 'user', 'admin' or null (signed-out pages)
//   active - which nav link is the current page
//   head   - extra markup for <head>
//   scripts - extra script paths, relative to the site root

// Material Symbols paths (Apache 2.0), 24x24 viewBox.
const ICONS = [
	'train' => 'M12 2c-4 0-8 .5-8 4v9.5C4 17.43 5.57 19 7.5 19L6 20.5v.5h2.23l2-2H14l2 2h2v-.5L16.5 19c1.93 0 3.5-1.57 3.5-3.5V6c0-3.5-3.58-4-8-4zM7.5 17c-.83 0-1.5-.67-1.5-1.5S6.67 14 7.5 14s1.5.67 1.5 1.5S8.33 17 7.5 17zm3.5-7H6V6h5v4zm2 0V6h5v4h-5zm3.5 7c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z',
	'ticket' => 'M22 10V6c0-1.11-.9-2-2-2H4c-1.1 0-1.99.89-1.99 2v4c1.1 0 1.99.9 1.99 2s-.89 2-2 2v4c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2v-4c-1.1 0-2-.9-2-2s.9-2 2-2zm-9 7.5h-2v-2h2v2zm0-4.5h-2v-2h2v2zm0-4.5h-2v-2h2v2z',
	'pass' => 'M20 2H4c-1.11 0-2 .89-2 2v11c0 1.11.89 2 2 2h4v5l4-2 4 2v-5h4c1.11 0 2-.89 2-2V4c0-1.11-.89-2-2-2zm0 13H4v-2h16v2zm0-5H4V4h16v6z',
	'history' => 'M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z',
	'logout' => 'M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z',
	'login' => 'M11 7 9.6 8.4l2.6 2.6H2v2h10.2l-2.6 2.6L11 17l5-5-5-5zm9 12h-8v2h8c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-8v2h8v14z',
	'person_add' => 'M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z',
	'arrow_back' => 'M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z',
	'arrow_forward' => 'M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z',
	'swap' => 'M6.99 11 3 15l3.99 4v-3H14v-2H6.99v-3zM21 9l-3.99-4v3H10v2h7.01v3L21 9z',
	'download' => 'M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z',
	'check' => 'M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z',
	'close' => 'M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z',
	'schedule' => 'M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z',
	'qr' => 'M3 11h8V3H3v8zm2-6h4v4H5V5zM3 21h8v-8H3v8zm2-6h4v4H5v-4zM13 3v8h8V3h-8zm6 6h-4V5h4v4zM19 19h2v2h-2zM13 13h2v2h-2zM15 15h2v2h-2zM13 17h2v2h-2zM15 19h2v2h-2zM17 17h2v2h-2zM17 13h2v2h-2zM19 15h2v2h-2z',
	'dashboard' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z',
	'visibility' => 'M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z',
	'menu' => 'M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z',
	'search' => 'M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z',
	'group' => 'M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z',
	'verified' => 'M12 1 3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z',
	'scan' => 'M9.5 6.5v3h-3v-3h3M11 5H5v6h6V5zm-1.5 9.5v3h-3v-3h3M11 13H5v6h6v-6zm6.5-6.5v3h-3v-3h3M19 5h-6v6h6V5zm-6 8h1.5v1.5H13V13zm1.5 1.5H16V16h-1.5v-1.5zM16 13h1.5v1.5H16V13zm-3 3h1.5v1.5H13V16zm1.5 1.5H16V19h-1.5v-1.5zM16 16h1.5v1.5H16V16zm1.5-1.5H19V16h-1.5v-1.5zm0 3H19V19h-1.5v-1.5zM22 7h-2V4h-3V2h5v5zm0 15v-5h-2v3h-3v2h5zM2 22h5v-2H4v-3H2v5zM2 2v5h2V4h3V2H2z',
	'check_circle' => 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z',
	'cancel' => 'M12 2C6.47 2 2 6.47 2 12s4.47 10 10 10 10-4.47 10-10S17.53 2 12 2zm5 13.59L15.59 17 12 13.41 8.41 17 7 15.59 10.59 12 7 8.41 8.41 7 12 10.59 15.59 7 17 8.41 13.41 12 17 15.59z',
	'chevron_left' => 'M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z',
	'chevron_right' => 'M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z',
	'camera' => 'M12 15.2a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4zM9 2 7.17 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2h-3.17L15 2H9zm3 15c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5z',
];

// Returns an inline, decorative SVG icon. Pair it with visible text or an aria-label.
function icon(string $name, string $class = ''): string
{
	return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . ICONS[$name] . '"/></svg>';
}

// The yellow station-board brand mark: the app's name in the local language,
// then in English, like Mumbai station boards (CITY['local_name']).
function signboard(string $caption = '', string $size = ''): string
{
	[$local, $lang] = [CITY['local_name']['text'], CITY['local_name']['lang']];
	$html = '<div class="signboard ' . e($size) . '">'
		. ($local !== '' ? '<span class="signboard-local" lang="' . e($lang) . '">' . e($local) . '</span>' : '')
		. '<span class="signboard-name">' . e(CITY['name']) . '</span>';
	if ($caption !== '') {
		$html .= '<span class="signboard-caption">' . e($caption) . '</span>';
	}
	return $html . '</div>';
}

function rupees($amount): string
{
	return '₹' . number_format((float) $amount);
}

// A fare quote explained, with when the ticket or pass could be used, for
// example "About 34 km. ₹15 a passenger. Valid 2 Dec, 5:30 pm to 9:30 pm."
function fare_note(array $request): string
{
	$through = via_station($request['via']);
	$note = 'About ' . $request['km'] . ' km' . ($through ? ' via ' . $through : '') . '.';
	if (!isset($request['type'])) {
		return $note . ' Valid until ' . when(pass_valid_to(time(), $request['duration']), false) . '.';
	}
	$note .= ' ' . rupees(single_fare($request['km'], $request['class'])) . ' a passenger' . ($request['type'] === '2' ? ' each way.' : '.');
	if (($request['boarding_time'] ?? '') !== '') {
		$row = ['boarding_time' => $request['boarding_time'], 'type' => $request['type']];
		$note .= ' Valid ' . time_span(ticket_valid_from($row), ticket_valid_until($row)) . '.';
	}
	return $note;
}

// When a ticket can be used, for example "2 Dec, 5:30 pm to 9:30 pm", or
// "2 Dec, 5:30 pm to midnight" for a return ticket.
function time_span(int $from, int $until): string
{
	$lastDay = date('j M', $until - 1);
	$end = date('H:i', $until) === '00:00' ? 'midnight' : date('g:i a', $until);
	return date('j M, g:i a', $from) . ' to ' . ($lastDay === date('j M', $from) ? '' : $lastDay . ', ') . $end;
}

// Formats a stored date or datetime, for example "2 Dec 2026, 6:45 pm".
function when(string $value, bool $withTime = true): string
{
	$time = strtotime($value);
	if ($time === false) {
		return e($value);
	}
	return date($withTime ? 'j M Y, g:i a' : 'j M Y', $time);
}

function class_label($class): string
{
	return CITY['classes'][(int) $class]['name'] ?? 'Class ' . $class;
}

function type_label($type): string
{
	return $type == 1 ? 'Single Journey' : 'Return Journey';
}

function duration_label($duration): string
{
	return $duration == 1 ? 'Monthly' : 'Quarterly';
}

// A ticket or pass status as a small coloured label, from booking_status().
function status_chip(string $kind, array $row): string
{
	[$state, $label] = booking_status($kind, $row);
	return '<span class="status status-' . $state . '">' . $label . '</span>';
}

// A QR code holding $text, as a PNG data URI for an <img>. phpqrcode can only
// write a file, so it draws into a private temporary file that is deleted
// straight away: no ticket's QR code is ever left in a web folder.
function qr_data_uri(string $text): string
{
	require_once __DIR__ . '/../phpqrcode/qrlib.php';
	$file = tempnam(sys_get_temp_dir(), 'qr');
	try {
		QRcode::png($text, $file, 'L', 10, 2);
		return 'data:image/png;base64,' . base64_encode(file_get_contents($file));
	} finally {
		unlink($file);
	}
}

// Display name for a via value: the station, or Direct.
function via_label(string $via): string
{
	return $via === 'none' ? 'Direct' : $via;
}

// The Via options of a booking form: Direct, then CITY['via'].
function via_options(): void
{
	foreach (['none', ...CITY['via']] as $via) {
		echo '<option value="' . e($via) . '">' . e(via_label($via)) . '</option>';
	}
}

// The Class choice of a booking form, one button per CITY['classes'], starting
// on the default class. $id makes the input ids unique on the page.
function class_choices(string $id): void
{
	foreach (CITY['classes'] as $number => $class) {
		$checked = $number === CITY['default_class'] ? ' checked' : '';
		echo '<input type="radio" class="btn-check" name="class" id="' . $id . '-' . $number . '" value="' . $number . '"' . $checked . '>'
			. '<label class="btn" for="' . $id . '-' . $number . '">' . e($class['name']) . '</label>';
	}
}

// A From or To select over every station, shown as a searchable dropdown by
// js/picker.js. The empty first option makes "required" work. $other is the id
// of the paired From or To select, whose station this list then can't offer.
function station_select(string $id, string $name, string $label, string $other = ''): void
{
	?>
	<div class="form-floating">
		<select class="form-select" id="<?php echo $id ?>" name="<?php echo $name ?>" required data-picker data-picker-search="Search stations"<?php echo $other !== '' ? ' data-picker-other="' . $other . '"' : '' ?>>
			<option value="" selected disabled>Choose a station</option>
			<?php foreach (stations() as $station) { ?>
			<option value="<?php echo e($station) ?>"><?php echo e($station) ?></option>
			<?php } ?>
		</select>
		<label for="<?php echo $id ?>"><?php echo $label ?></label>
	</div>
	<?php
}

// Fare readout and pay button under a booking form. js/booking.js shows the fare
// as the passenger chooses; order.php prices the booking again before payment.
function booking_pay(string $kind): void
{
	?>
	<div class="booking-pay">
		<p class="fare">
			<span>Fare</span>
			<output class="fare-amount is-empty" data-fare aria-live="polite">Choose a route</output>
			<span class="fare-note" data-fare-note></span>
		</p>
		<button type="submit" class="btn btn-go" data-pay><?php echo icon($kind) ?><span data-pay-label>Pay and book</span></button>
		<p class="notice notice-error pay-error" role="alert" data-pay-error hidden><?php echo icon('close') ?><span data-pay-error-text></span></p>
	</div>
	<?php
}

function page_start(string $title, array $options = []): void
{
	$base = $options['base'] ?? '';
	$nav = $options['nav'] ?? null;
	$active = $options['active'] ?? '';
	$home = match ($nav) {
		'admin' => $base . 'admin/dashboard',
		'user' => $base . 'user',
		default => $base ?: './',
	};
	// Link paths are relative to the site root and get $base in front.
	$links = [];
	if ($nav === 'user') {
		$links = [
			'book' => ['user#ticket', 'ticket', 'Book ticket'],
			'pass' => ['user#pass', 'pass', 'Season pass'],
			'tickets' => ['transactions', 'history', 'My tickets'],
			'logout' => ['logout', 'logout', 'Sign out'],
		];
	} elseif ($nav === 'admin') {
		$links = [
			'dashboard' => ['admin/dashboard', 'dashboard', 'Dashboard'],
			'verify' => ['admin/verify', 'verified', 'Verify ticket'],
			'passengers' => ['admin/passengers', 'group', 'Passengers'],
			'logout' => ['logout', 'logout', 'Sign out'],
		];
	}
	?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#0f1a33">
	<title><?php echo e($title) ?> | <?php echo e(CITY['name']) ?></title>
	<link rel="icon" href="<?php echo $base ?>assets/favicon.png" sizes="240x240">
	<link rel="icon" href="<?php echo $base ?>assets/favicon.svg" type="image/svg+xml">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Roboto+Condensed:wght@600;700&family=Roboto+Mono:wght@500&display=swap">
	<link rel="stylesheet" href="<?php echo $base ?>css/bootstrap.min.css">
	<link rel="stylesheet" href="<?php echo $base ?>css/style.css">
	<?php echo $options['head'] ?? '' ?>
</head>
<body>
	<a class="skip-link" href="#main">Skip to content</a>
	<header class="app-bar">
		<nav class="navbar navbar-expand-md container" data-bs-theme="dark" aria-label="Main">
			<a class="brand" href="<?php echo $home ?>">
				<span class="brand-mark" aria-hidden="true"><?php echo icon('train') ?></span>
				<span><?php echo e(CITY['name']) ?></span>
			</a>
			<?php if ($links) { ?>
			<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#app-nav" aria-controls="app-nav" aria-expanded="false" aria-label="Menu">
				<?php echo icon('menu', 'toggler-open') ?><?php echo icon('close', 'toggler-close') ?>
			</button>
			<div class="collapse navbar-collapse" id="app-nav">
				<ul class="navbar-nav ms-auto">
					<?php foreach ($links as $key => [$href, $iconName, $label]) { ?>
					<li class="nav-item">
						<?php if ($key === 'logout') { ?>
						<form method="post" action="<?php echo $base . $href ?>">
							<?php echo csrf_field() ?>
							<button type="submit" class="nav-link"><?php echo icon($iconName) ?><span><?php echo $label ?></span></button>
						</form>
						<?php } else { ?>
						<a class="nav-link" href="<?php echo $base . $href ?>"<?php echo $key === $active ? ' aria-current="page"' : '' ?>>
							<?php echo icon($iconName) ?><span><?php echo $label ?></span>
						</a>
						<?php } ?>
					</li>
					<?php } ?>
				</ul>
			</div>
			<?php } ?>
		</nav>
	</header>
	<main id="main" tabindex="-1">
	<?php
}

function page_end(array $options = []): void
{
	$base = $options['base'] ?? '';
	$scripts = array_merge(['js/bootstrap.bundle.min.js', 'js/main.js'], $options['scripts'] ?? []);
	?>
	</main>
	<footer class="site-footer">
		<div class="container">Demo booking site. Payments run through Razorpay test mode.</div>
	</footer>
	<?php foreach ($scripts as $script) { ?>
	<script src="<?php echo $base . $script ?>"></script>
	<?php } ?>
</body>
</html>
	<?php
}
