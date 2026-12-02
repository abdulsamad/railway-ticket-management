<?php
// Downloads the dashboard's current bookings list (same view and filters) as CSV.
require __DIR__ . '/../includes/app.php';
require __DIR__ . '/../includes/admin.php';

require_admin();

$filters = booking_filters();
$rows = fetch_bookings($conn, $filters);
$isPass = $filters['view'] === 'passes';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="railmumbai-' . $filters['view'] . '-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

// Spreadsheets run cells that start with these characters as formulas.
function csv_cell($value): string
{
	$value = (string) $value;
	return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

$out = fopen('php://output', 'w');
$write = fn (array $cells) => fputcsv($out, array_map('csv_cell', $cells), ',', '"', '');

if ($isPass) {
	$write(['Pass number', 'Passenger', 'From', 'To', 'Via', 'Class', 'Duration', 'Fare (INR)', 'Valid from', 'Valid until', 'Booked', 'Status', 'Payment ID']);
	while ($row = $rows->fetch_assoc()) {
		$write([
			$row['ticket_no'], $row['uid'], $row['source'], $row['destination'], via_label($row['via']),
			class_label($row['class']), duration_label($row['duration']), $row['fare'],
			$row['valid_from'], $row['valid_to'], $row['booking_time'], booking_status('pass', $row)[1], $row['payment_id'] ?? '',
		]);
	}
} else {
	$write(['Ticket number', 'Passenger', 'From', 'To', 'Via', 'Class', 'Journey', 'Passengers', 'Fare (INR)', 'Boarding', 'Booked', 'Status', 'Payment ID']);
	while ($row = $rows->fetch_assoc()) {
		$write([
			$row['ticket_no'], $row['uid'], $row['source'], $row['destination'], via_label($row['via']),
			class_label($row['class']), type_label($row['type']), $row['no_of_ticket'], $row['fare'],
			$row['boarding_time'], $row['booking_time'], booking_status('ticket', $row)[1], $row['payment_id'] ?? '',
		]);
	}
}
fclose($out);
