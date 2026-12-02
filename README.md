<div align="center">

<img src="./assets/favicon.svg" alt="RailMumbai logo" width="88" height="88">

# RailMumbai

**Mumbai local train tickets and season passes, booked online.**

Book a suburban ("local") train ticket or season pass, pay with [Razorpay](https://razorpay.com) and show its QR code at the station.<br>
Staff get a dashboard to see bookings, verify tickets and export reports. Built with PHP and MySQL.

[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![MySQL 8.4](https://img.shields.io/badge/MySQL-8.4_LTS-4479A1?logo=mysql&logoColor=white)](https://dev.mysql.com/doc/refman/8.4/en/)
[![Bootstrap 5.3](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![Docker](https://img.shields.io/badge/Docker-one_command-2496ED?logo=docker&logoColor=white)](#quick-start-with-docker-easiest)
[![License: MIT](https://img.shields.io/badge/License-MIT-2e7d32)](./LICENSE)

[Quick start](#quick-start-with-docker-easiest) | [Features](#what-you-can-do) | [Use it for another city](#use-it-for-another-city) | [Screenshots](#screenshots)

</div>

> **Looking for the original 2021 project?** It is on the [`archive` branch](https://github.com/abdulsamad/railway-ticket-management/tree/archive) (v1).
>
> This `main` branch is the **improved version, reworked with AI**. It fixes the original's security holes, adds a new design, distance-based fares, an admin dashboard, a public ticket check, a one-command Docker setup and automated tests.

![Booking a ticket on RailMumbai](./screenshots/RailMumbai.png)

## Contents

- [What you can do](#what-you-can-do)
- [Quick start with Docker (easiest)](#quick-start-with-docker-easiest)
- [Turn on payments](#turn-on-payments)
- [Run it without Docker](#run-it-without-docker)
- [Use it for another city](#use-it-for-another-city)
- [Demo accounts](#demo-accounts)
- [How it works](#how-it-works)
- [Project structure](#project-structure)
- [Tests](#tests)
- [Troubleshooting](#troubleshooting)
- [Screenshots](#screenshots)

## What you can do

**Passengers**

- Create an account and sign in with a username or phone number.
- Book a journey ticket: pick stations from a searchable list, single or return, first or second class, 1 to 10 passengers, and a boarding day and time up to 7 days ahead. The fare updates as you choose.
- Book a monthly or quarterly season pass.
- Pay through Razorpay Checkout (test mode, so no real money moves).
- See every ticket and pass in **My tickets**, with a status (Upcoming, Valid, Ends in 3 days, Expired). Open one to show its QR code, or download the whole ticket as an image.
- **Check a ticket** without signing in: type the number under any QR code to see if it is valid.

**Admins** (staff)

- **Dashboard:** today's bookings, this month's revenue, active passes and registered passengers on a station-board display, plus the busiest routes of the last 30 days.
- Search and filter all bookings by ticket number, passenger, station or date. The list is paged, and you can **export it as a CSV** file for Excel.
- **Verify a ticket** by typing its number or scanning its QR code with the camera. You get a green, amber or red signal: valid, not valid yet or ending soon, or expired.
- **Passengers:** everyone registered, with how many tickets and passes they bought and how much they spent.

**Built with** PHP 8.3+ (tested on 8.6), MySQL 8.4 LTS, Bootstrap 5.3 and plain JavaScript. There is no build step, and no npm or Composer is needed. The QR code library ([phpqrcode](https://sourceforge.net/projects/phpqrcode/)) and [razorpay-php](https://github.com/razorpay/razorpay-php) are included in the repository.

## Quick start with Docker (easiest)

Docker runs the app and its database for you, so you don't need to install PHP or MySQL.

1. Install [Docker Desktop](https://www.docker.com/products/docker-desktop/) and start it.
2. Download this project:

   ```bash
   git clone https://github.com/abdulsamad/railway-ticket-management.git
   cd railway-ticket-management
   ```

   (No Git? Use **Code > Download ZIP** on GitHub, unzip it, and open a terminal in that folder.)

3. Start everything:

   ```bash
   docker compose up --build
   ```

   The first run downloads PHP and MySQL, which takes a few minutes. It's ready when the messages stop scrolling.

4. Open **http://localhost:8080** and sign in with one of the [demo accounts](#demo-accounts).

The database starts with demo passengers and bookings, so the dashboard has something to show. Their dates are relative to when you first start the app.

| To do this                      | Run                                                        |
| ------------------------------- | ---------------------------------------------------------- |
| Stop the app                    | `Ctrl+C` in that terminal, or `docker compose down`        |
| Start it again later            | `docker compose up`                                        |
| Start over with fresh demo data | `docker compose down -v`, then `docker compose up --build` |

## Turn on payments

Everything works without payment keys except the **Pay** button, which says "Payments aren't set up yet". To take test payments:

1. Create a free account at [razorpay.com](https://razorpay.com). You don't need to finish business verification for test mode.
2. In the Razorpay Dashboard, switch to **Test Mode**, open **Account & Settings > API Keys**, and generate a key. You get a **Key Id** (starting `rzp_test_`) and a **Key Secret**.
3. Copy the example settings file and add both keys:

   ```bash
   cp .env.example .env
   ```

   ```ini
   RAZORPAY_KEY_ID=rzp_test_xxxxxxxxxxxxxx
   RAZORPAY_KEY_SECRET=your_key_secret
   ```

4. Restart the app: `docker compose up -d`.

In test mode, pay with Razorpay's [test cards and UPI IDs](https://razorpay.com/docs/payments/payments/test-card-details/). No real money is charged. Keep `.env` private: it is listed in `.gitignore`, so Git won't upload it.

## Run it without Docker

Use this if you already have XAMPP, MAMP or Laragon (Apache, PHP and MySQL in one installer).

**You need:** PHP 8.3 or newer with the `mysqli` and `gd` extensions, MySQL 8.4, and Apache with `mod_rewrite`, which these installers turn on by default. Older MySQL versions and MariaDB may work, but they aren't tested.

1. Put the project folder in your web folder: `htdocs` for XAMPP and MAMP, `www` for Laragon.
2. Create the database and a user for it (in phpMyAdmin's SQL tab, or the `mysql` command line):

   ```sql
   CREATE DATABASE railway;
   CREATE USER 'railway'@'localhost' IDENTIFIED BY 'easypassword';
   GRANT ALL PRIVILEGES ON railway.* TO 'railway'@'localhost';
   ```

3. Import the tables, then (optionally) the demo data:

   ```bash
   mysql -u railway -p railway < railway.sql
   mysql -u railway -p railway < database/demo.sql
   ```

   In phpMyAdmin, select the `railway` database and use **Import** for each file, in that order.

4. Copy the settings file, the same one Docker uses:

   ```bash
   cp .env.example .env
   ```

   Its database settings already match step 2. If you chose a different name, user or password, change them in `.env`, and add your Razorpay test keys (see [Turn on payments](#turn-on-payments)).

5. Open the folder in your browser, for example **http://localhost/railway-ticket-management/**.

The `.htaccess` file gives pages their short addresses (`/user` runs `user.php`) and keeps everything that isn't a page private, including `.env`. Apache reads it automatically. PHP's built-in server (`php -S`) ignores it, so use Apache.

Already have a database from the 2021 version? Import `railway.sql` into a new, empty database. The tables changed, and old MD5 passwords no longer work.

## Use it for another city

Everything about Mumbai lives in one file, **`city.php`**, with comments on each setting:

- the app's name, the local-language line on the signboard and the tagline under it
- the time zone and the letters ticket numbers start with
- the lines, each with its stations in order and their distances in km
- the stations passengers can choose to travel "via"
- the ticket classes with their fares by distance, and the default class

Change those values and the booking forms, fares, tickets, admin pages and Razorpay Checkout all follow. Fares are in rupees, because Razorpay charges in INR here.

A few things sit outside `city.php`:

- `database/demo.sql` books trips between Mumbai stations. Skip it, or change its stations to yours.
- The photo behind the sign-in and booking pages is `assets/hero.jpg`. Replace it with one of your city, keeping the file name.
- Each booking stores its class number, so don't renumber a class after people have booked it.
- The rules for when a ticket is valid are in `includes/railway.php` (see [When a ticket or pass is valid](#when-a-ticket-or-pass-is-valid)).

## Demo accounts

| Who                             | Sign in at                   | Username                           | Password       |
| ------------------------------- | ---------------------------- | ---------------------------------- | -------------- |
| Passenger                       | http://localhost:8080        | `test`                             | `easypassword` |
| Demo passengers (with bookings) | http://localhost:8080        | `priya`, `rahul`, `sneha`, `arjun` | `easypassword` |
| Admin                           | http://localhost:8080/admin/ | `admin`                            | `admin`        |

These passwords are for the demo only. Change them before putting the app anywhere public.

## How it works

### Booking and paying

The browser never decides the price. The server prices every booking, and books only what was actually paid for.

```mermaid
sequenceDiagram
    participant B as Browser
    participant A as RailMumbai (PHP)
    participant R as Razorpay
    B->>A: fare.php: live fare while you choose
    B->>A: order.php: you press Pay
    A->>R: create an order for the server's price
    A-->>B: order id for Checkout
    B->>R: Checkout: you pay
    R-->>B: payment id and signature
    B->>A: bookticket.php or bookpass.php
    A->>A: check the signature, book exactly what was priced
    A-->>B: your ticket, with its QR code
```

Each payment can buy only one booking, because the payment id is stored with a unique key. Refreshing the "Ticket booked" page never books or charges again.

### Fares

Fares are **illustrative**, modelled on Mumbai suburban fares but not official ones. The app knows the stations of the Western, Central, Harbour and Trans-Harbour lines with approximate distances, all set in [`city.php`](#use-it-for-another-city). It finds the shortest route, or the route through your chosen "via" station, and rounds the distance up to whole km.

| Distance    | Second class | First class | Monthly pass, second | Monthly pass, first |
| ----------- | ------------ | ----------- | -------------------- | ------------------- |
| up to 10 km | ₹5           | ₹50         | ₹100                 | ₹330                |
| up to 20 km | ₹10          | ₹100        | ₹150                 | ₹500                |
| up to 35 km | ₹15          | ₹140        | ₹210                 | ₹700                |
| up to 50 km | ₹20          | ₹185        | ₹260                 | ₹880                |
| up to 65 km | ₹25          | ₹215        | ₹300                 | ₹1,015              |
| more        | ₹30          | ₹255        | ₹345                 | ₹1,165              |

Ticket fares are per passenger, one way; a return ticket costs double. A quarterly pass costs 2.7 monthly passes, rounded to ₹5. Second class is the default on both booking forms.

### When a ticket or pass is valid

- **Single journey ticket:** from 1 hour before its boarding time until 3 hours after it.
- **Return ticket:** from 1 hour before boarding until midnight at the end of the boarding day.
- **Season pass:** from the moment it is booked until the day before the same date one month (or three months) later. For example, a monthly pass bought on 2 December ends on 1 January.

### The public ticket check

The **Check a ticket** page (`/check`) works without signing in, like a PNR status check. Anyone with a ticket number sees what is printed on the ticket anyway: the route, class, times and whether it is valid. It never shows who booked the ticket, the fare or the payment. Ticket numbers end in 8 random characters (32 bits), so they can't be guessed.

### Database

```mermaid
erDiagram
    users ||--o{ ticketgeneration : books
    users ||--o{ passgeneration : books
    users {
        int id PK
        varchar uid UK "username"
        varchar phone UK
        varchar password "password_hash()"
        datetime trn_date "registered"
    }
    ticketgeneration {
        varchar ticket_no PK "also in the QR code"
        varchar uid FK
        varchar source
        varchar destination
        varchar via
        tinyint class "a class number in city.php"
        char type "1 single, 2 return"
        tinyint no_of_ticket "passengers"
        int fare "rupees"
        datetime boarding_time
        datetime booking_time
        varchar payment_id UK "Razorpay"
    }
    passgeneration {
        varchar ticket_no PK "also in the QR code"
        varchar uid FK
        varchar source
        varchar destination
        varchar via
        tinyint class "a class number in city.php"
        tinyint duration "1 monthly, 2 quarterly"
        datetime valid_from
        date valid_to "last valid day"
        int fare "rupees"
        datetime booking_time
        varchar payment_id UK "Razorpay"
    }
    admin {
        int id PK
        varchar uid UK
        varchar phone UK
        varchar password "password_hash()"
        datetime trn_date
    }
```

### Security

- Passwords are stored with `password_hash()` (bcrypt). Every database query uses prepared statements.
- Every form has a CSRF token, and sign-out is a POST.
- Session cookies are `HttpOnly` and `SameSite=Lax`, and the session id changes at sign-in.
- All output is HTML-escaped. CSV exports neutralise spreadsheet formulas.
- Passengers can only open their own tickets. Admin pages check for an admin session.
- Payments are verified with Razorpay's signature, priced on the server, and usable once.
- The Docker image uses PHP's production settings, so errors are logged, not shown to visitors.
- `.htaccess` serves only the pages, CSS, JavaScript and images. `.env`, `city.php`, the PHP includes, libraries, SQL files and tests all answer "not found", on Docker and XAMPP alike.

**Known limits** (fine for a demo, worth fixing before real use):

- There is no limit on sign-in attempts.
- If a passenger closes the browser between paying and being sent back, the payment isn't booked. A real deployment would also listen to Razorpay's `payment.captured` webhook.
- The default admin password is `admin`.

## Project structure

Pages are served without `.php`: `/user` runs `user.php`, and `/` runs `index.php`. Old `.php` links redirect to the short address.

```text
city.php                       Everything about the city: name, lines, stations, classes, fares
.env.example                   Settings template (database, Razorpay keys, port): copy to .env
.htaccess                      Short page addresses, and keeps non-public files private
index.php, register.php        Sign in and create an account
user.php                       Book a journey ticket or a season pass
fare.php                       Live fare quote for the booking form (JSON)
order.php                      Prices the booking and creates the Razorpay order
bookticket.php, bookpass.php   After payment: verify it and book
ticket.php, pass.php           One ticket or pass, with its QR code
transactions.php               My tickets
check.php                      Public ticket check (no sign-in)
logout.php                     Sign out
admin/                         Admin sign-in, dashboard, verify, passengers, CSV export
includes/
  app.php                      Database, session, sign-in and payment helpers
  config.php                   Reads the settings from .env or the environment
  railway.php                  Routes, fares and validity rules
  layout.php                   Page layout, navigation, icons, small display helpers
  bookings.php                 Booking tables and the ticket check result
  admin.php                    Admin queries: filters, dashboard figures, passengers
js/                            Booking form, dropdowns, QR scanner, ticket download
css/style.css                  The design, on top of Bootstrap 5.3
railway.sql                    Database tables
database/demo.sql              Demo passengers and bookings
docker-compose.yml, docker/    The Docker setup
tests/                         End-to-end tests
phpqrcode/, razorpay-php/      Bundled libraries
```

## Tests

`tests/e2e.sh` starts a separate copy of the app in Docker on port 8090. It uses its own database and a stand-in for Razorpay, so no real payment is ever made. It then checks the whole app over HTTP, about 120 checks in all:

- sign-in, registration and fares
- payments, including forged, replayed and reused ones
- who can see which ticket
- every admin page, the CSV export and the public check
- short addresses, redirects from old `.php` links, and that private files aren't served
- that no page shows a PHP warning

```bash
tests/e2e.sh                 # run the tests, then remove the test copy
KEEP=1 tests/e2e.sh          # leave it running on http://localhost:8090 afterwards
```

It needs Docker, `curl` and `openssl`, and runs on macOS or Linux (on Windows, use WSL).

## Troubleshooting

- **"Port 8080 is already in use":** another program is using that port. Add `APP_PORT=8081` to `.env` (copy `.env.example` first), run `docker compose up` again, and open http://localhost:8081.
- **"Payments aren't set up yet":** add your Razorpay test keys. See [Turn on payments](#turn-on-payments).
- **XAMPP or MAMP shows "Not Found" for every page except the sign-in page:** Apache isn't reading `.htaccess`. Turn on `mod_rewrite` and set `AllowOverride All` for your web folder in Apache's config (XAMPP: `httpd.conf`), then restart Apache.
- **"Database connection failed":** the database settings in `.env` don't match the database you created. With Docker, run `docker compose down -v` and start again after changing them.
- **Sign-in says the details don't match, though they're right:** the database may be from an old version. Run `docker compose down -v`, then `docker compose up --build`.
- **"Scan QR code" doesn't appear on the verify page:** camera scanning uses the browser's built-in QR reader. That reader is in Chrome and Edge on Android, macOS and ChromeOS, and the page must be on `localhost` or `https`. Elsewhere, type the number instead.

## Screenshots

![Booking, a ticket and My tickets on a phone](./screenshots/RailMumbai-Mobile.png)

|                                                                           |                                                                  |
| ------------------------------------------------------------------------- | ---------------------------------------------------------------- |
| ![Sign in](./screenshots/RailMumbai-LogIn.png)                            | ![Create account](./screenshots/RailMumbai-Registration.png)     |
| ![A journey ticket with its QR code](./screenshots/RailMumbai-Ticket.png) | ![My tickets](./screenshots/RailMumbai-User-Transaction.png)     |
| ![Public ticket check](./screenshots/RailMumbai-Check.png)                | ![Admin sign in](./screenshots/RailMumbai-Admin-LogIn.png)       |
| ![Admin dashboard](./screenshots/RailMumbai-Admin-Dashboard.png)          | ![Verifying a ticket](./screenshots/RailMumbai-Admin-Verify.png) |

## License

[MIT](./LICENSE). The original project is from 2021, on the [`archive` branch](https://github.com/abdulsamad/railway-ticket-management/tree/archive). This version was reworked with AI assistance in 2026.
