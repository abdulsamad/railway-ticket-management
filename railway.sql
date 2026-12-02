-- Database schema for MySQL 8.4 LTS.
--
-- Load it into an empty database:
--   mysql -u railway -p railway < railway.sql
-- database/demo.sql can then add demo passengers and bookings (optional).
-- docker compose loads both for you.
--
-- Times are local time (the timezone in city.php), as the app writes them.

SET NAMES utf8mb4;

-- Passengers. They sign in with their username (uid) or phone number.
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` varchar(50) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'password_hash() result',
  `trn_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'when they registered',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uid` (`uid`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Staff who use the admin pages. Same sign-in rules as passengers.
CREATE TABLE `admin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` varchar(50) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'password_hash() result',
  `trn_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uid` (`uid`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Journey tickets. ticket_no is also what the ticket's QR code holds.
CREATE TABLE `ticketgeneration` (
  `ticket_no` varchar(32) NOT NULL COMMENT 'ticket_prefix from city.php + booking time + 8 random hex characters',
  `uid` varchar(50) NOT NULL COMMENT 'the passenger who booked it',
  `source` varchar(50) NOT NULL,
  `destination` varchar(50) NOT NULL,
  `via` varchar(50) NOT NULL DEFAULT 'none' COMMENT 'a via station from city.php; none is the direct route',
  `class` tinyint NOT NULL COMMENT '1 first class, 2 second class',
  `type` char(1) NOT NULL COMMENT '1 single journey, 2 return journey',
  `no_of_ticket` tinyint NOT NULL COMMENT 'passengers on the ticket',
  `fare` int NOT NULL COMMENT 'rupees paid, for all passengers',
  `boarding_time` datetime NOT NULL,
  `booking_time` datetime NOT NULL,
  `payment_id` varchar(64) DEFAULT NULL COMMENT 'Razorpay payment id; one payment, one booking',
  PRIMARY KEY (`ticket_no`),
  UNIQUE KEY `payment_id` (`payment_id`),
  KEY `uid` (`uid`),
  KEY `booking_time` (`booking_time`),
  CONSTRAINT `ticket_passenger` FOREIGN KEY (`uid`) REFERENCES `users` (`uid`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Season passes. ticket_no is also what the pass's QR code holds.
CREATE TABLE `passgeneration` (
  `ticket_no` varchar(32) NOT NULL COMMENT 'ticket_prefix from city.php + booking time + 8 random hex characters',
  `uid` varchar(50) NOT NULL COMMENT 'the passenger who booked it',
  `source` varchar(50) NOT NULL,
  `destination` varchar(50) NOT NULL,
  `via` varchar(50) NOT NULL DEFAULT 'none' COMMENT 'a via station from city.php; none is the direct route',
  `class` tinyint NOT NULL COMMENT '1 first class, 2 second class',
  `duration` tinyint NOT NULL COMMENT '1 monthly, 2 quarterly',
  `valid_from` datetime NOT NULL,
  `valid_to` date NOT NULL COMMENT 'the last day the pass can be used',
  `fare` int NOT NULL COMMENT 'rupees paid',
  `booking_time` datetime NOT NULL,
  `payment_id` varchar(64) DEFAULT NULL COMMENT 'Razorpay payment id; one payment, one booking',
  PRIMARY KEY (`ticket_no`),
  UNIQUE KEY `payment_id` (`payment_id`),
  KEY `uid` (`uid`),
  KEY `booking_time` (`booking_time`),
  CONSTRAINT `pass_passenger` FOREIGN KEY (`uid`) REFERENCES `users` (`uid`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sign-ins from the README: admin / admin, and test / easypassword.
INSERT INTO `admin` (`uid`, `phone`, `password`, `trn_date`) VALUES
('admin', '8928561564', '$2y$10$TS7BC/lE266pNT1YITMR/OUAq/Ekg8k71pbKY8TMvMfhoTzgcI8le', '2021-04-03 10:59:48');

INSERT INTO `users` (`uid`, `phone`, `password`, `trn_date`) VALUES
('test', '1234567890', '$2y$10$JAziZvFVUxzBeKPXq5A5UOkozTEH3fpy0H2dBo19XH0BjaLTYslIq', '2021-04-07 17:20:36');
