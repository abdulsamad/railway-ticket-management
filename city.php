<?php
// The railway this app sells tickets for. Everything that belongs to one city
// is here: change these values to run the app for another city's trains.
//
// If you change station names, the demo bookings in database/demo.sql won't
// match your network any more. Skip that file, or edit its stations too. The
// photo behind the sign-in and booking pages is assets/hero.jpg (Mumbai's CSMT
// station): swap in one of your city, keeping the file name.

return [
	// The app's name: in the app bar, page titles, tickets and Razorpay Checkout.
	'name' => 'RailMumbai',

	// The yellow signboard on the sign-in pages also shows the name in the local
	// language, like Mumbai's station boards. 'lang' is its language code (mr is
	// Marathi). Set 'text' to '' to show the name in English only.
	'local_name' => ['text' => 'रेल मुंबई', 'lang' => 'mr'],

	// The line under the signboard.
	'tagline' => 'Mumbai local tickets and season passes',

	// Boarding times, validity and the admin figures use this time zone.
	// Names: https://www.php.net/manual/en/timezones.php
	'timezone' => 'Asia/Kolkata',

	// Ticket and pass numbers start with these letters, then the booking time
	// and 8 random characters: RM20261202184500A3F19C2E.
	'ticket_prefix' => 'RM',

	// Every line with its stations in order and each station's distance in km
	// from the line's first station. A station listed on two lines, spelled the
	// same, is where passengers change trains. Fares follow the shortest route.
	'lines' => [
		'Western' => [
			'Churchgate' => 0, 'Marine Lines' => 1.3, 'Charni Road' => 2.2, 'Grant Road' => 3.3,
			'Mumbai Central' => 4.3, 'Lower Parel' => 7.6, 'Dadar' => 10.2, 'Mahim' => 12.1,
			'Bandra' => 14.7, 'Khar Road' => 16.0, 'Santacruz' => 17.4, 'Vile Parle' => 19.2,
			'Andheri' => 21.8, 'Jogeshwari' => 23.6, 'Goregaon' => 26.8, 'Malad' => 30.0,
			'Kandivali' => 31.8, 'Borivali' => 34.0, 'Dahisar' => 36.6, 'Mira Road' => 40.0,
			'Bhayandar' => 43.6, 'Vasai Road' => 51.8, 'Virar' => 59.9,
		],
		'Central' => [
			'CSMT' => 0, 'Masjid' => 1.2, 'Byculla' => 4.6, 'Parel' => 7.6, 'Dadar' => 9.0,
			'Matunga' => 10.2, 'Sion' => 12.4, 'Kurla' => 15.3, 'Ghatkopar' => 19.4,
			'Vikhroli' => 22.9, 'Bhandup' => 26.6, 'Mulund' => 30.6, 'Thane' => 33.6,
			'Dombivli' => 48.4, 'Kalyan' => 53.9,
		],
		'Harbour' => [
			'CSMT' => 0, 'Masjid' => 1.2, 'Wadala Road' => 8.6, 'Kurla' => 15.3, 'Chembur' => 18.0,
			'Mankhurd' => 21.8, 'Vashi' => 28.3, 'Sanpada' => 29.8, 'Nerul' => 34.2,
			'Belapur CBD' => 38.2, 'Panvel' => 49.2,
		],
		'Harbour, Bandra branch' => ['Wadala Road' => 0, 'Mahim' => 4.5],
		'Trans-Harbour' => ['Thane' => 0, 'Airoli' => 5.5, 'Sanpada' => 16.5],
	],

	// Stations a passenger can choose to travel through, for journeys with more
	// than one way to go. Each must be a station from 'lines'.
	'via' => ['Thane', 'Vashi', 'Sanpada', 'Dadar'],

	// Fares are in rupees and set by distance band: up to 10 km, up to 20 km, and
	// so on, then one more band for anything longer than the last limit.
	'fare_bands_km' => [10, 20, 35, 50, 65],

	// Ticket classes. Each lists, for every distance band above plus the longer
	// one, a one-way fare for one passenger and the price of a monthly pass. A
	// return ticket costs two one-way fares. The number in front of a class is
	// what bookings store, so keep it once the class has been booked.
	'classes' => [
		1 => [
			'name' => 'First Class',
			'ticket' => [50, 100, 140, 185, 215, 255],
			'monthly_pass' => [330, 500, 700, 880, 1015, 1165],
		],
		2 => [
			'name' => 'Second Class',
			'ticket' => [5, 10, 15, 20, 25, 30],
			'monthly_pass' => [100, 150, 210, 260, 300, 345],
		],
	],

	// The class the booking forms start on.
	'default_class' => 2,

	// A quarterly pass costs this many monthly passes, rounded to the nearest 5.
	'quarterly_pass_months' => 2.7,
];
