<?php
// Queries behind the admin pages: booking filters, the dashboard summary and
// the passengers list. Every value from the request goes in as a bound parameter.

const PER_PAGE = 15;

// Table for each bookings view. Only these literals are ever put into SQL.
const BOOKING_TABLES = ['tickets' => 'ticketgeneration', 'passes' => 'passgeneration'];

// The bookings list filters from the query string, validated.
function booking_filters(): array
{
	$station = get_string('station');
	$date = function (string $key): string {
		$value = get_string($key);
		$parsed = DateTime::createFromFormat('!Y-m-d', $value);
		return $parsed && $parsed->format('Y-m-d') === $value ? $value : '';
	};
	// A route is two stations, "CSMT|Thane", matched in either direction.
	$route = explode('|', get_string('route'));
	return [
		'view' => get_string('view') === 'passes' ? 'passes' : 'tickets',
		'q' => substr(get_string('q'), 0, 50),
		'user' => substr(get_string('user'), 0, 50),
		'station' => in_array($station, stations(), true) ? $station : '',
		'route' => count($route) === 2 && valid_route($route[0], $route[1]) ? implode('|', $route) : '',
		'from' => $date('from'),
		'to' => $date('to'),
	];
}

// The filters as query string parameters, leaving out empty ones.
function filter_query(array $filters): array
{
	return array_filter($filters, fn ($value) => $value !== '');
}

// WHERE clause and bound parameters for the filters (the view is not a filter).
function filter_sql(array $filters): array
{
	$where = [];
	$params = [];
	if ($filters['q'] !== '') {
		// A ticket number prefix, or a passenger's exact username.
		$where[] = '(ticket_no LIKE ? OR uid = ?)';
		$params[] = addcslashes(strtoupper($filters['q']), '%_\\') . '%';
		$params[] = $filters['q'];
	}
	if ($filters['user'] !== '') {
		// One passenger's bookings, from the links on their name.
		$where[] = 'uid = ?';
		$params[] = $filters['user'];
	}
	if ($filters['route'] !== '') {
		[$a, $b] = explode('|', $filters['route']);
		$where[] = '((source = ? AND destination = ?) OR (source = ? AND destination = ?))';
		array_push($params, $a, $b, $b, $a);
	}
	if ($filters['station'] !== '') {
		$where[] = '(source = ? OR destination = ?)';
		$params[] = $filters['station'];
		$params[] = $filters['station'];
	}
	if ($filters['from'] !== '') {
		$where[] = 'booking_time >= ?';
		$params[] = $filters['from'];
	}
	if ($filters['to'] !== '') {
		$where[] = 'booking_time < ?';
		$params[] = date('Y-m-d', strtotime($filters['to'] . ' +1 day'));
	}
	return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

function count_bookings(mysqli $conn, string $view, array $filters): int
{
	[$where, $params] = filter_sql($filters);
	return (int) $conn->execute_query('SELECT COUNT(*) FROM `' . BOOKING_TABLES[$view] . '`' . $where, $params)->fetch_row()[0];
}

// One page of bookings for the filters, newest first. A null limit returns all of them.
function fetch_bookings(mysqli $conn, array $filters, ?int $limit = null, int $offset = 0): mysqli_result
{
	[$where, $params] = filter_sql($filters);
	$sql = 'SELECT * FROM `' . BOOKING_TABLES[$filters['view']] . '`' . $where . ' ORDER BY booking_time DESC, ticket_no DESC';
	if ($limit !== null) {
		$sql .= ' LIMIT ' . $limit . ' OFFSET ' . $offset;
	}
	return $conn->execute_query($sql, $params);
}

// The current page number from the query string, kept within the pages there are.
function current_page(int $total): int
{
	$page = filter_var(get_string('page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
	return min($page, max(1, (int) ceil($total / PER_PAGE)));
}

// Numbers for the top of the dashboard.
function dashboard_stats(mysqli $conn): array
{
	$today = date('Y-m-d');
	$tomorrow = date('Y-m-d', strtotime('tomorrow'));
	$monthStart = date('Y-m-01');
	$nextMonth = date('Y-m-d', strtotime('first day of next month'));

	$row = $conn->execute_query(
		'SELECT
			(SELECT COUNT(*) FROM ticketgeneration WHERE booking_time >= ? AND booking_time < ?)
				+ (SELECT COUNT(*) FROM passgeneration WHERE booking_time >= ? AND booking_time < ?) AS today,
			(SELECT COALESCE(SUM(fare), 0) FROM ticketgeneration WHERE booking_time >= ? AND booking_time < ?)
				+ (SELECT COALESCE(SUM(fare), 0) FROM passgeneration WHERE booking_time >= ? AND booking_time < ?) AS revenue,
			(SELECT COUNT(*) FROM passgeneration WHERE valid_to >= ?) AS active_passes,
			(SELECT COUNT(*) FROM users) AS passengers',
		[$today, $tomorrow, $today, $tomorrow, $monthStart, $nextMonth, $monthStart, $nextMonth, $today]
	)->fetch_assoc();
	return array_map('intval', $row);
}

// Most booked station pairs (either direction) over the last $days days.
function busiest_routes(mysqli $conn, int $days = 30, int $limit = 5): array
{
	$since = date('Y-m-d', strtotime("-$days days"));
	return $conn->execute_query(
		'SELECT LEAST(source, destination) AS a, GREATEST(source, destination) AS b, COUNT(*) AS bookings
		FROM (
			SELECT source, destination FROM ticketgeneration WHERE booking_time >= ?
			UNION ALL
			SELECT source, destination FROM passgeneration WHERE booking_time >= ?
		) AS recent
		GROUP BY a, b
		ORDER BY bookings DESC, a, b
		LIMIT ' . $limit,
		[$since, $since]
	)->fetch_all(MYSQLI_ASSOC);
}

// SQL for passengers matching a username or phone prefix, with their booking totals.
function passengers_sql(string $search): array
{
	$where = '';
	$params = [];
	if ($search !== '') {
		$where = ' WHERE u.uid LIKE ? OR u.phone LIKE ?';
		$prefix = addcslashes($search, '%_\\') . '%';
		$params = [$prefix, $prefix];
	}
	return [$where, $params];
}

function count_passengers(mysqli $conn, string $search): int
{
	[$where, $params] = passengers_sql($search);
	return (int) $conn->execute_query('SELECT COUNT(*) FROM users u' . $where, $params)->fetch_row()[0];
}

function fetch_passengers(mysqli $conn, string $search, int $offset): array
{
	[$where, $params] = passengers_sql($search);
	return $conn->execute_query(
		'SELECT u.uid, u.phone, u.trn_date,
			COALESCE(t.bookings, 0) AS tickets,
			COALESCE(p.bookings, 0) AS passes,
			COALESCE(t.spent, 0) + COALESCE(p.spent, 0) AS spent,
			GREATEST(COALESCE(t.last, p.last), COALESCE(p.last, t.last)) AS last_booking
		FROM users u
		LEFT JOIN (SELECT uid, COUNT(*) AS bookings, SUM(fare) AS spent, MAX(booking_time) AS last FROM ticketgeneration GROUP BY uid) AS t ON t.uid = u.uid
		LEFT JOIN (SELECT uid, COUNT(*) AS bookings, SUM(fare) AS spent, MAX(booking_time) AS last FROM passgeneration GROUP BY uid) AS p ON p.uid = u.uid'
		. $where . '
		ORDER BY u.trn_date DESC, u.uid
		LIMIT ' . PER_PAGE . ' OFFSET ' . $offset,
		$params
	)->fetch_all(MYSQLI_ASSOC);
}
