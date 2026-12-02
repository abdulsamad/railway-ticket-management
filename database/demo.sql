-- Demo passengers and bookings for trying RailMumbai, loaded after railway.sql
-- (docker compose does this for you). Dates are relative to when the file is
-- loaded, so the dashboard always shows recent activity. Every demo passenger's
-- password is "easypassword". Fares follow the rules in includes/railway.php.

SET time_zone = '+05:30';

INSERT INTO users (uid, phone, password, trn_date) VALUES
('priya', '9820012345', '$2y$10$JAziZvFVUxzBeKPXq5A5UOkozTEH3fpy0H2dBo19XH0BjaLTYslIq', NOW() - INTERVAL 61 DAY),
('rahul', '9930054321', '$2y$10$JAziZvFVUxzBeKPXq5A5UOkozTEH3fpy0H2dBo19XH0BjaLTYslIq', NOW() - INTERVAL 48 DAY),
('sneha', '9867011223', '$2y$10$JAziZvFVUxzBeKPXq5A5UOkozTEH3fpy0H2dBo19XH0BjaLTYslIq', NOW() - INTERVAL 33 DAY),
('arjun', '9769088776', '$2y$10$JAziZvFVUxzBeKPXq5A5UOkozTEH3fpy0H2dBo19XH0BjaLTYslIq', NOW() - INTERVAL 12 DAY);

-- Journey tickets: booked this many minutes ago, boarding this many minutes after booking.
CREATE TEMPORARY TABLE demo_tickets (
	uid VARCHAR(50), source VARCHAR(50), destination VARCHAR(50), via VARCHAR(20), class INT, type CHAR(1),
	passengers INT, fare INT, booked_minutes_ago INT, boards_after_minutes INT, code CHAR(8)
);
INSERT INTO demo_tickets VALUES
('test', 'CSMT', 'Thane', 'none', 2, '1', 2, 30, 25, 25, 'A3F19C2E'),
('priya', 'Thane', 'CSMT', 'none', 1, '1', 1, 140, 70, 20, 'F06B2D48'),
('arjun', 'Vashi', 'CSMT', 'none', 2, '1', 1, 15, 125, 15, '1C7E9B03'),
('rahul', 'Bandra', 'Churchgate', 'Dadar', 2, '2', 2, 40, 190, 20, '9D41C67A'),
('sneha', 'Andheri', 'Dadar', 'none', 2, '1', 1, 10, 320, 15, '4B8E0A71'),
('priya', 'Thane', 'CSMT', 'none', 1, '1', 1, 140, 1460, 20, 'E2C5A914'),
('rahul', 'Borivali', 'Churchgate', 'none', 2, '1', 1, 15, 2905, 10, '6A0F3DB2'),
('test', 'Dadar', 'Andheri', 'none', 1, '2', 1, 200, 4350, 28, '7B0D55E1'),
('sneha', 'Ghatkopar', 'Andheri', 'none', 2, '1', 1, 15, 5790, 20, 'C3D27F58'),
('arjun', 'Panvel', 'CSMT', 'none', 2, '1', 1, 20, 8660, 30, '0E94B6AD'),
('test', 'Churchgate', 'Borivali', 'none', 2, '1', 1, 15, 11545, 25, 'C94A07B3'),
('priya', 'Thane', 'CSMT', 'none', 1, '2', 1, 280, 14410, 25, '5F2E8C16'),
('test', 'Vashi', 'Kurla', 'Sanpada', 2, '2', 3, 60, 20160, 22, '58E2AF90'),
('test', 'Kurla', 'Thane', 'none', 2, '1', 1, 10, 28830, 15, 'D17A4E20'),
('rahul', 'Andheri', 'Churchgate', 'none', 1, '1', 1, 140, 36000, 20, '2B6C9F84'),
('arjun', 'Kalyan', 'CSMT', 'none', 2, '2', 1, 50, 50400, 35, '8F31D0C7');

CREATE TEMPORARY TABLE demo_ticket_rows AS
SELECT d.*, NOW() - INTERVAL booked_minutes_ago MINUTE AS booked FROM demo_tickets d;

-- Boarding times are whole minutes, as the booking form offers them.
INSERT INTO ticketgeneration (ticket_no, uid, source, destination, via, class, type, no_of_ticket, fare, boarding_time, booking_time, payment_id)
SELECT CONCAT('RM', DATE_FORMAT(booked, '%Y%m%d%H%i%s'), code), uid, source, destination, via, class, type, passengers, fare,
	DATE_FORMAT(booked + INTERVAL boards_after_minutes MINUTE, '%Y-%m-%d %H:%i:00'), booked, CONCAT('pay_demo', code)
FROM demo_ticket_rows;

-- Season passes: booked this many minutes ago; duration 1 is monthly, 2 quarterly.
-- Like pass_valid_to() in includes/railway.php, a pass ends the day before the
-- same date one or three months on.
CREATE TEMPORARY TABLE demo_passes (
	uid VARCHAR(50), source VARCHAR(50), destination VARCHAR(50), via VARCHAR(20), class INT, duration INT,
	fare INT, booked_minutes_ago INT, code CHAR(8)
);
INSERT INTO demo_passes VALUES
('arjun', 'Panvel', 'Vashi', 'none', 2, 1, 210, 140, 'B5D8E2F1'),
('test', 'Thane', 'CSMT', 'none', 2, 1, 210, 24480, '65C3E9A1'),
('rahul', 'Borivali', 'Churchgate', 'none', 2, 1, 210, 37440, '3A9C71E6'),
('priya', 'Vashi', 'Dadar', 'Sanpada', 2, 2, 565, 61920, '3E8A6F12'),
('sneha', 'Dadar', 'Andheri', 'none', 1, 1, 500, 57600, 'A7D4C0B9'),
('test', 'Andheri', 'Churchgate', 'Dadar', 1, 2, 1890, 221760, 'B27F04DC');

CREATE TEMPORARY TABLE demo_pass_rows AS
SELECT d.*, NOW() - INTERVAL booked_minutes_ago MINUTE AS booked,
	DATE(NOW() - INTERVAL booked_minutes_ago MINUTE) + INTERVAL IF(duration = 1, 1, 3) MONTH - INTERVAL 1 DAY AS ends
FROM demo_passes d;

INSERT INTO passgeneration (ticket_no, uid, source, destination, via, class, duration, valid_from, valid_to, fare, booking_time, payment_id)
SELECT CONCAT('RM', DATE_FORMAT(booked, '%Y%m%d%H%i%s'), code), uid, source, destination, via, class, duration,
	booked, ends, fare, booked, CONCAT('pay_demo', code)
FROM demo_pass_rows;

DROP TEMPORARY TABLE demo_tickets, demo_ticket_rows, demo_passes, demo_pass_rows;
