<?php
// Stations, fares and how long a ticket or pass stays valid, for the network
// in city.php (loaded as CITY by app.php). Fares follow the shape of Mumbai's
// suburban distance bands but are illustrative, not official fares.

// How far ahead a journey ticket can be booked, how early before its boarding
// time it can be used, and how late after it a single journey ticket still can.
const BOOKING_WINDOW_DAYS = 7;
const EARLY_BOARDING_MINUTES = 60;
const SINGLE_JOURNEY_HOURS = 3;

// Catches a city.php slip, like a missing fare or a misspelled via station,
// with a message that says what to fix, instead of a wrong fare later.
function check_city(): void
{
	$bands = count(CITY['fare_bands_km']) + 1;
	foreach (CITY['classes'] as $id => $class) {
		foreach (['ticket', 'monthly_pass'] as $fares) {
			if (count($class[$fares]) !== $bands) {
				throw new LogicException("city.php: class $id needs $bands '$fares' fares, one for each distance band and one for longer journeys.");
			}
		}
	}
	foreach (CITY['via'] as $station) {
		if (!in_array($station, stations(), true)) {
			throw new LogicException("city.php: via station '$station' isn't on any line.");
		}
	}
	if (!isset(CITY['classes'][CITY['default_class']])) {
		throw new LogicException("city.php: default_class must be one of the classes.");
	}
}

// Every station on the network, A-Z.
function stations(): array
{
	static $list = null;
	if ($list === null) {
		$list = array_values(array_unique(array_merge(...array_map('array_keys', array_values(CITY['lines'])))));
		sort($list, SORT_NATURAL | SORT_FLAG_CASE);
	}
	return $list;
}

// Source and destination must be two different stations on the network.
function valid_route(string $source, string $destination): bool
{
	$all = stations();
	return in_array($source, $all, true) && in_array($destination, $all, true) && $source !== $destination;
}

// A via value is a station from CITY['via'], or 'none' for the direct route.
function valid_via(string $via): bool
{
	return $via === 'none' || in_array($via, CITY['via'], true);
}

// The station a journey goes through, or null for a direct journey.
function via_station(string $via): ?string
{
	return $via === 'none' ? null : $via;
}

// A class is the number of one of CITY['classes'], as a form sends it.
function valid_class(string $class): bool
{
	return ctype_digit($class) && isset(CITY['classes'][(int) $class]);
}

// Shortest distance in km between two stations (Dijkstra over the line graph).
function shortest_km(string $from, string $to): float
{
	static $graph = null;
	if ($graph === null) {
		$graph = [];
		foreach (CITY['lines'] as $line) {
			$previous = null;
			foreach ($line as $station => $km) {
				if ($previous !== null) {
					[$prevStation, $prevKm] = $previous;
					$graph[$station][$prevStation] = $graph[$prevStation][$station] = $km - $prevKm;
				}
				$previous = [$station, $km];
			}
		}
	}

	$distance = array_fill_keys(array_keys($graph), INF);
	$distance[$from] = 0.0;
	$done = [];
	while (true) {
		$current = null;
		foreach ($distance as $station => $km) {
			if (!isset($done[$station]) && $km < INF && ($current === null || $km < $distance[$current])) {
				$current = $station;
			}
		}
		if ($current === null || $current === $to) {
			break;
		}
		$done[$current] = true;
		foreach ($graph[$current] as $next => $km) {
			$distance[$next] = min($distance[$next], $distance[$current] + $km);
		}
	}
	return $distance[$to];
}

// Journey distance in whole km, through the via station when there is one.
function journey_km(string $source, string $destination, string $via): int
{
	$through = via_station($via);
	$km = $through === null
		? shortest_km($source, $destination)
		: shortest_km($source, $through) + shortest_km($through, $destination);
	// Distances have one decimal; adding floats can leave 35.000000000000014.
	return max(1, (int) ceil(round($km, 1)));
}

// Which of CITY['fare_bands_km'] a journey falls in: 0 for the shortest band,
// and one past the last limit for anything longer.
function fare_band(int $km): int
{
	foreach (CITY['fare_bands_km'] as $band => $limit) {
		if ($km <= $limit) {
			return $band;
		}
	}
	return count(CITY['fare_bands_km']);
}

// One passenger, one way.
function single_fare(int $km, int $class): int
{
	return CITY['classes'][$class]['ticket'][fare_band($km)];
}

function ticket_fare(int $km, int $class, string $type, int $passengers): int
{
	return single_fare($km, $class) * ($type === '2' ? 2 : 1) * $passengers;
}

function pass_fare(int $km, int $class, int $duration): int
{
	$monthly = CITY['classes'][$class]['monthly_pass'][fare_band($km)];
	return $duration === 1 ? $monthly : (int) (round($monthly * CITY['quarterly_pass_months'] / 5) * 5);
}

// Reads a form field as a string. Arrays and missing fields become ''.
function input_string(array $input, string $key): string
{
	$value = $input[$key] ?? '';
	return is_string($value) ? trim($value) : '';
}

// A priced journey ticket from booking form fields, or an error message.
// Fare quotes skip the boarding time check because the fare doesn't depend on it.
function ticket_request(array $input, bool $checkBoarding = true): array|string
{
	$source = input_string($input, 'source');
	$destination = input_string($input, 'destination');
	$via = input_string($input, 'via');
	$type = input_string($input, 'type');
	$class = input_string($input, 'class');
	$passengers = input_string($input, 'number');
	$number = ctype_digit($passengers) && (int) $passengers >= 1 && (int) $passengers <= 10 ? (int) $passengers : false;
	$boardingTime = input_string($input, 'boarding_time');

	if (!valid_route($source, $destination)) {
		return 'Choose two different stations for From and To.';
	}
	if ($number === false) {
		return 'Choose 1 to 10 passengers.';
	}
	if (!valid_via($via) || !in_array($type, ['1', '2'], true) || !valid_class($class)) {
		return 'Check the journey details and try again.';
	}
	if ($checkBoarding) {
		$boarding = DateTime::createFromFormat('!Y-m-d\TH:i', $boardingTime);
		if (!$boarding || $boarding->format('Y-m-d\TH:i') !== $boardingTime) {
			return 'Choose a boarding date and time.';
		}
		// A few minutes of grace for the time spent filling in the form.
		$when = $boarding->getTimestamp();
		if ($when < time() - 15 * 60 || $when > time() + BOOKING_WINDOW_DAYS * 86400) {
			return 'Choose a boarding time between now and ' . BOOKING_WINDOW_DAYS . ' days from now.';
		}
	}

	$km = journey_km($source, $destination, $via);
	return [
		'source' => $source,
		'destination' => $destination,
		'via' => $via,
		'class' => (int) $class,
		'type' => $type,
		'number' => $number,
		'boarding_time' => $boardingTime,
		'km' => $km,
		'fare' => ticket_fare($km, (int) $class, $type, $number),
	];
}

// A priced season pass from booking form fields, or an error message.
function pass_request(array $input): array|string
{
	$source = input_string($input, 'source');
	$destination = input_string($input, 'destination');
	$via = input_string($input, 'via');
	$class = input_string($input, 'class');
	$duration = input_string($input, 'duration');

	if (!valid_route($source, $destination)) {
		return 'Choose two different stations for From and To.';
	}
	if (!valid_via($via) || !valid_class($class) || !in_array($duration, ['1', '2'], true)) {
		return 'Check the pass details and try again.';
	}

	$km = journey_km($source, $destination, $via);
	return [
		'source' => $source,
		'destination' => $destination,
		'via' => $via,
		'class' => (int) $class,
		'duration' => (int) $duration,
		'km' => $km,
		'fare' => pass_fare($km, (int) $class, (int) $duration),
	];
}

// The moment a journey ticket can first be used: EARLY_BOARDING_MINUTES before
// its boarding time, so a passenger can catch an earlier train.
function ticket_valid_from(array $row): int
{
	return strtotime($row['boarding_time']) - EARLY_BOARDING_MINUTES * 60;
}

// The moment a ticket stops being valid: SINGLE_JOURNEY_HOURS after boarding,
// or midnight after the boarding day for a return journey.
function ticket_valid_until(array $row): int
{
	$boarding = strtotime($row['boarding_time']);
	return $row['type'] == 2 ? strtotime('tomorrow', $boarding) : $boarding + SINGLE_JOURNEY_HOURS * 3600;
}

// The last day of a pass starting on $from: the day before the same date one or
// three months on, like a railway season ticket (2 Dec to 1 Jan). A start date
// the end month doesn't have, such as 31 Jan, counts from that month's last day.
function pass_valid_to(int $from, int $duration): string
{
	$start = new DateTimeImmutable(date('Y-m-d', $from));
	$end = $start->modify('first day of this month')->modify($duration === 1 ? '+1 month' : '+3 months');
	$day = min((int) $start->format('j'), (int) $end->format('t'));
	return $end->setDate((int) $end->format('Y'), (int) $end->format('n'), $day)->modify('-1 day')->format('Y-m-d');
}

// A pass is valid through the whole of its last day.
function pass_valid_until(array $row): int
{
	return strtotime('tomorrow', strtotime($row['valid_to']));
}

// Status of a ticket or pass row: [state, label], where state is upcoming
// (a ticket whose boarding time is still a while away), valid, ending (a pass
// in its last week) or expired.
function booking_status(string $kind, array $row, ?int $now = null): array
{
	$now ??= time();
	$until = $kind === 'pass' ? pass_valid_until($row) : ticket_valid_until($row);
	if ($until <= $now) {
		return ['expired', 'Expired'];
	}
	if ($kind === 'ticket') {
		return $now < ticket_valid_from($row) ? ['upcoming', 'Upcoming'] : ['valid', 'Valid'];
	}
	$days = (int) ceil(($until - $now) / 86400);
	if ($days <= 7) {
		return ['ending', $days === 1 ? 'Last day' : "Ends in $days days"];
	}
	return ['valid', 'Valid'];
}
