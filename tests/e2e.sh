#!/usr/bin/env bash
# End-to-end tests. Starts a separate copy of the app with Docker Compose (its
# own database with the demo data, and a stand-in for the Razorpay API), runs
# real HTTP requests against it, then removes it.
#
#   tests/e2e.sh              run the tests
#   KEEP=1 tests/e2e.sh       leave the test stack running afterwards
#   TEST_PORT=8091 tests/e2e.sh
set -u
cd "$(dirname "$0")/.."

PORT=${TEST_PORT:-8090}
BASE="http://localhost:$PORT"
SECRET=e2e_signing_secret # matches tests/compose.yml
COMPOSE=(docker compose -p railmumbai-test -f docker-compose.yml -f tests/compose.yml)
OUT=$(mktemp -d)
PASS=0
FAIL=0

cleanup() {
	rm -rf "$OUT"
	[ "${KEEP:-}" = 1 ] || "${COMPOSE[@]}" down -v --remove-orphans >/dev/null 2>&1
}
trap cleanup EXIT

echo "Starting the test stack on $BASE ..."
"${COMPOSE[@]}" down -v --remove-orphans >/dev/null 2>&1
APP_PORT=$PORT "${COMPOSE[@]}" up -d --build --wait >/dev/null 2>"$OUT/up.log" || { cat "$OUT/up.log"; exit 1; }

check() { # name, result of a test command (0 = pass)
	if [ "$2" -eq 0 ]; then PASS=$((PASS + 1)); echo "PASS  $1"; else FAIL=$((FAIL + 1)); echo "FAIL  $1"; fi
}
has() { grep -q -- "$2" "$1"; }
sql() { "${COMPOSE[@]}" exec -T db mysql -urailway -peasypassword railway -N -e "$1" 2>/dev/null </dev/null; }
# Mumbai time, the app's time zone. Works with BSD (macOS) and GNU date.
when() { TZ=Asia/Kolkata date -v"$1" '+%Y-%m-%dT%H:%M' 2>/dev/null || TZ=Asia/Kolkata date -d "${2}" '+%Y-%m-%dT%H:%M'; }

# fetch <cookie jar> <name> <path> [curl args...]: body in $OUT/<name>, headers in $OUT/<name>.h
fetch() { local jar=$1 name=$2 path=$3; shift 3; curl -s -c "$OUT/$jar" -b "$OUT/$jar" -D "$OUT/$name.h" -o "$OUT/$name" "$@" "$BASE/$path"; }
token() { fetch "$1" tok "$2"; grep -o 'name="csrf_token" value="[a-f0-9]*"' "$OUT/tok" | head -1 | sed 's/.*value="//; s/"//'; }
status() { head -1 "$OUT/$1.h" | awk '{print $2}'; }
location() { grep -i '^location:' "$OUT/$1.h" | tr -d '\r' | awk '{print $2}'; }
header() { grep -i "^$2:" "$OUT/$1.h" | tr -d '\r' | cut -d' ' -f2-; }
flat() { tr -d '\n\t' < "$OUT/$1"; }
sid() { awk '$6=="PHPSESSID"{print $7}' "$OUT/$1"; }
json() { grep -o "\"$2\":\"\?[^,\"}]*" "$OUT/$1" | head -1 | sed 's/.*:"\{0,1\}//'; }

login() { # jar, username or phone, password
	local t; t=$(token "$1" "")
	fetch "$1" "login_$1" "" --data-urlencode "csrf_token=$t" --data-urlencode "uidorPhone=$2" --data-urlencode "password=$3"
}

TOMORROW=$(when +1d '+1 day')
TOO_LATE=$(when +10d '+10 days')
TOO_EARLY=$(when -1H '-1 hour')
TICKET_FIELDS=(--data-urlencode "kind=ticket" --data-urlencode "source=CSMT" --data-urlencode "destination=Thane" --data-urlencode "via=none"
	--data-urlencode "type=1" --data-urlencode "class=2" --data-urlencode "number=2" --data-urlencode "boarding_time=$TOMORROW")
PASS_FIELDS=(--data-urlencode "kind=pass" --data-urlencode "source=Andheri" --data-urlencode "destination=Churchgate" --data-urlencode "via=Dadar"
	--data-urlencode "class=1" --data-urlencode "duration=2")

# order <jar> [fields...]: creates a Razorpay order through order; sets ORDER_ID and AMOUNT.
order() {
	local jar=$1; shift
	local t; t=$(token "$jar" user)
	fetch "$jar" order order --data-urlencode "csrf_token=$t" "$@"
	ORDER_ID=$(json order order_id)
	AMOUNT=$(json order amount)
}
# sign <order id> <payment id>: the signature Razorpay Checkout would return.
sign() { printf '%s|%s' "$1" "$2" | openssl dgst -sha256 -hmac "$SECRET" | awk '{print $NF}'; }
new_payment() { PAYMENT="pay_$(openssl rand -hex 7)"; SIGNATURE=$(sign "$ORDER_ID" "$PAYMENT"); }
# pay <jar> <name> <page> [fields...]: posts what Checkout sends after paying ORDER_ID.
pay() {
	local jar=$1 name=$2 page=$3; shift 3
	fetch "$jar" "$name" "$page" --data-urlencode "razorpay_order_id=$ORDER_ID" --data-urlencode "razorpay_payment_id=$PAYMENT" \
		--data-urlencode "razorpay_signature=$SIGNATURE" "$@"
}
count() { sql "SELECT COUNT(*) FROM $1"; }

echo "== Sign in"
login a "1234567890" "wrong-password"
check "wrong password is rejected" "$(has "$OUT/login_a" "Check them and try again"; echo $?)"
t=$(token adm admin/)
fetch adm adm_bad admin/ --data-urlencode "csrf_token=$t" --data-urlencode "adminUidorPhone=8928561564" --data-urlencode "password=wrong"
check "admin wrong password is rejected" "$(has "$OUT/adm_bad" "Check them and try again"; echo $?)"
login a "' OR '1'='1" "' OR '1'='1"
check "SQL injection in sign-in is rejected" "$(has "$OUT/login_a" "Check them and try again"; echo $?)"
fetch a nocsrf "" --data-urlencode "uidorPhone=test" --data-urlencode "password=easypassword"
check "sign-in without CSRF token is rejected" "$(has "$OUT/nocsrf" "session expired"; echo $?)"
fetch fresh signin ""
check "session cookie is HttpOnly and SameSite=Lax" "$(header signin set-cookie | grep -qi 'httponly' && header signin set-cookie | grep -qi 'samesite=lax'; echo $?)"
check "sign-in page says username, not UID" "$(has "$OUT/signin" "Username or phone" && ! has "$OUT/signin" "UID"; echo $?)"
before=$(sid a)
login a "test" "easypassword"
check "username and password sign in" "$([ "$(status login_a)" = 302 ] && [ "$(location login_a)" = user ]; echo $?)"
check "session id changes on sign-in" "$([ -n "$before" ] && [ "$before" != "$(sid a)" ]; echo $?)"
login p "1234567890" "easypassword"
check "phone and password sign in" "$([ "$(status login_p)" = 302 ]; echo $?)"

echo "== Pages that need sign-in"
for page in user transactions fare order bookticket bookpass "ticket?id=x" "pass?id=x"; do
	fetch anon anon_page "$page"
	check "$page sends signed-out visitors to sign in" "$([ "$(status anon_page)" = 302 ] && [ "$(location anon_page)" = ./ ]; echo $?)"
done
fetch anon self 'index.php/%22%3E%3Cscript%3Ealert(1)%3C/script%3E'
check "path info is not reflected into the page" "$(! has "$OUT/self" "<script>alert(1)"; echo $?)"

echo "== Registration"
t=$(token r register)
fetch r reg_ok register --data-urlencode "csrf_token=$t" --data-urlencode "uid=alice" --data-urlencode "phone=5550001111" --data-urlencode "password=alicepass"
check "new passenger can register and is signed in straight away" "$([ "$(status reg_ok)" = 302 ] && [ "$(location reg_ok)" = "user?welcome=1" ]; echo $?)"
check "password is stored with password_hash" "$([ "$(sql "SELECT LEFT(password,4) FROM users WHERE uid='alice'")" = '$2y$' ]; echo $?)"
fetch r reg_dup register --data-urlencode "csrf_token=$t" --data-urlencode "uid=bob" --data-urlencode "phone=5550001111" --data-urlencode "password=bobpassword"
check "a registered phone number is rejected" "$(has "$OUT/reg_dup" "already registered"; echo $?)"
fetch r reg_cross register --data-urlencode "csrf_token=$t" --data-urlencode "uid=1234567890" --data-urlencode "phone=5550002222" --data-urlencode "password=crosspassword"
check "a username equal to someone's phone is rejected" "$(has "$OUT/reg_cross" "username is taken"; echo $?)"
fetch r reg_bad register --data-urlencode "csrf_token=$t" --data-urlencode "uid=<script>" --data-urlencode "phone=5550003333" --data-urlencode "password=scriptpassword"
check "an invalid username is rejected and not echoed" "$(has "$OUT/reg_bad" "Choose a username" && ! has "$OUT/reg_bad" "<script>"; echo $?)"
fetch r reg_short register --data-urlencode "csrf_token=$t" --data-urlencode "uid=shorty" --data-urlencode "phone=5550004444" --data-urlencode "password=short"
check "a password under 8 characters is rejected" "$(has "$OUT/reg_short" "8 to 72 characters" && [ "$(sql "SELECT COUNT(*) FROM users WHERE uid='shorty'")" = 0 ]; echo $?)"
fetch r reg_nul register --data-urlencode "csrf_token=$t" --data-urlencode "uid=nully" --data-urlencode "phone=5550005555" --data "password=abcd%00efghij"
check "a password with a NUL byte gets a message, not a crash" "$([ "$(status reg_nul)" = 200 ] && has "$OUT/reg_nul" "8 to 72 characters"; echo $?)"
login b "alice" "alicepass"
check "registered passenger can sign in" "$([ "$(status login_b)" = 302 ]; echo $?)"

echo "== Fares"
fetch a q1 "fare?kind=ticket&source=CSMT&destination=Thane&via=none&type=1&class=2&number=2"
check "CSMT to Thane, second class, 2 passengers is Rs 30" "$([ "$(json q1 fare)" = 30 ]; echo $?)"
fetch a q2 "fare?kind=ticket&source=CSMT&destination=Thane&via=Vashi&type=1&class=2&number=2"
check "going via Vashi is longer, so it costs more (Rs 40)" "$([ "$(json q2 fare)" = 40 ]; echo $?)"
fetch a q3 "fare?kind=ticket&source=CSMT&destination=Thane&via=none&type=2&class=1&number=1"
check "first class return is twice the single fare (Rs 280)" "$([ "$(json q3 fare)" = 280 ]; echo $?)"
fetch a q4 "fare?kind=pass&source=Thane&destination=CSMT&via=none&class=2&duration=2"
check "quarterly pass is 2.7 monthly passes, rounded to Rs 5 (Rs 565)" "$([ "$(json q4 fare)" = 565 ]; echo $?)"
fetch a q6 "fare?kind=ticket&source=Belapur%20CBD&destination=Khar%20Road&via=none&type=1&class=2&number=1"
check "a route of exactly 35 km stays in the 35 km slab (Rs 15)" "$([ "$(json q6 fare)" = 15 ]; echo $?)"
fetch a q7 "fare?kind=ticket&source=CSMT&destination=Thane&via=none&type=1&class=2&number=05"
check "a passenger count of 05 is read as 5" "$([ "$(json q7 fare)" = 75 ]; echo $?)"
fetch a q8 "fare?kind=ticket&source=CSMT&destination=Thane&via=none&type=1&class=2&number=11"
check "too many passengers gets a message that says so" "$([ "$(status q8)" = 422 ] && has "$OUT/q8" "1 to 10 passengers"; echo $?)"
fetch a q9 "fare?kind=ticket&source=CSMT&destination=Thane&via=none&type=1&class=2&number=1&boarding_time=$(echo "$TOMORROW" | sed 's/:/%3A/')"
check "the fare note says when the ticket can be used" "$(has "$OUT/q9" "Valid .* to "; echo $?)"
fetch a q10 "fare?kind=pass&source=Thane&destination=CSMT&via=none&class=2&duration=1"
check "the pass fare note says when the pass ends" "$(has "$OUT/q10" "Valid until"; echo $?)"
fetch a q5 "fare?kind=ticket&source=Nowhere&destination=Thane&via=none&type=1&class=2&number=1"
check "a station outside the network gets no fare" "$([ "$(status q5)" = 422 ]; echo $?)"

fetch anon signedout_fare "fare?kind=ticket&source=CSMT&destination=Thane&via=none&type=1&class=2&number=1" -H "Accept: application/json"
check "a signed-out fare request gets a 401 to explain, not the sign-in page" "$([ "$(status signedout_fare)" = 401 ] && has "$OUT/signedout_fare" "Sign in again"; echo $?)"

echo "== Payment orders"
fetch a nocsrf_order order "${TICKET_FIELDS[@]}"
check "order without CSRF token is refused" "$([ "$(status nocsrf_order)" = 403 ]; echo $?)"
order a "${TICKET_FIELDS[@]}" --data-urlencode "source=Nowhere"
check "order for a station outside the list is refused" "$([ "$(status order)" = 422 ] && [ -z "$ORDER_ID" ]; echo $?)"
order a "${TICKET_FIELDS[@]}" --data-urlencode "destination=CSMT"
check "order with the same From and To is refused" "$([ "$(status order)" = 422 ]; echo $?)"
order a "${TICKET_FIELDS[@]}" --data-urlencode "boarding_time=$TOO_LATE"
check "order boarding more than 7 days ahead is refused" "$([ "$(status order)" = 422 ] && has "$OUT/order" "days from now"; echo $?)"
order a "${TICKET_FIELDS[@]}" --data-urlencode "boarding_time=$TOO_EARLY"
check "order boarding in the past is refused" "$([ "$(status order)" = 422 ]; echo $?)"
order a "${TICKET_FIELDS[@]}" --data-urlencode "fare=1" --data-urlencode "amount=100"
check "order is priced by the server, whatever the form sends (Rs 30)" "$([ "$(status order)" = 200 ] && [ "$AMOUNT" = 3000 ] && [ -n "$ORDER_ID" ]; echo $?)"

echo "== Ticket booking"
XSS="<script>alert('x')</script>"
n0=$(count ticketgeneration)
fetch a free bookticket "${TICKET_FIELDS[@]}"
check "booking without payment fails" "$(has "$OUT/free" "Payment could not be verified" && [ "$(count ticketgeneration)" = "$n0" ]; echo $?)"
new_payment
fetch a forged bookticket --data-urlencode "razorpay_order_id=$ORDER_ID" --data-urlencode "razorpay_payment_id=$PAYMENT" --data-urlencode "razorpay_signature=deadbeef"
check "booking with a forged signature fails" "$(has "$OUT/forged" "Payment could not be verified" && [ "$(count ticketgeneration)" = "$n0" ]; echo $?)"
p0=$(count passgeneration)
pay a wrongkind bookpass
check "a ticket payment can't book a season pass" "$(has "$OUT/wrongkind" "Payment could not be verified" && [ "$(count passgeneration)" = "$p0" ]; echo $?)"
pay a paid bookticket --data-urlencode "source=Virar" --data-urlencode "number=10"
check "paid booking succeeds and moves on to a page of its own" "$([ "$(status paid)" = 303 ] && [ "$(count ticketgeneration)" = "$((n0 + 1))" ]; echo $?)"
TICKET=$(location paid | grep -o 'RM[0-9A-F]*')
fetch a booked "$(location paid)"
check "the booked page shows the ticket, and reloading it is harmless" "$(has "$OUT/booked" "Ticket booked" && has "$OUT/booked" "ticket?id=$TICKET" && [ "$(count ticketgeneration)" = "$((n0 + 1))" ]; echo $?)"
check "ticket number is RM + timestamp + random suffix" "$(echo "$TICKET" | grep -Eq '^RM[0-9]{14}[0-9A-F]{8}$'; echo $?)"
check "the booking is what was paid for, not what the form says now" "$([ "$(sql "SELECT CONCAT(source, '>', destination, ':', no_of_ticket, ':', fare) FROM ticketgeneration WHERE ticket_no='$TICKET'")" = "CSMT>Thane:2:30" ]; echo $?)"
check "payment id is stored with the ticket" "$([ "$(sql "SELECT payment_id FROM ticketgeneration WHERE ticket_no='$TICKET'")" = "$PAYMENT" ]; echo $?)"
check "ticket belongs to the signed-in passenger" "$([ "$(sql "SELECT uid FROM ticketgeneration WHERE ticket_no='$TICKET'")" = test ]; echo $?)"
check "boarding time is stored as a date and time" "$([ "$(sql "SELECT boarding_time FROM ticketgeneration WHERE ticket_no='$TICKET'")" = "$(echo "$TOMORROW" | tr T ' '):00" ]; echo $?)"
pay a replay bookticket
check "replaying the same payment fails" "$(has "$OUT/replay" "Payment could not be verified" && [ "$(count ticketgeneration)" = "$((n0 + 1))" ]; echo $?)"
order a "${TICKET_FIELDS[@]}"
SIGNATURE=$(sign "$ORDER_ID" "$PAYMENT")
pay a reuse bookticket
check "one payment id can't pay for two bookings" "$(has "$OUT/reuse" "already been used" && [ "$(count ticketgeneration)" = "$((n0 + 1))" ]; echo $?)"
order a "${TICKET_FIELDS[@]}" --data-urlencode "via=Vashi"
FIRST_TAB=$ORDER_ID
order a "${PASS_FIELDS[@]}"
ORDER_ID=$FIRST_TAB
new_payment
pay a twotabs bookticket
VIATICKET=$(location twotabs | grep -o 'RM[0-9A-F]*')
check "a payment still books after another tab started a payment of its own" "$([ "$(status twotabs)" = 303 ] && [ -n "$VIATICKET" ]; echo $?)"
check "the via station is stored with the ticket" "$([ "$(sql "SELECT via FROM ticketgeneration WHERE ticket_no='$VIATICKET'")" = Vashi ]; echo $?)"
# The form only offers listed stations, so put markup into the stored row to test output escaping.
sql "UPDATE ticketgeneration SET destination='$(printf '%s' "$XSS" | sed "s/'/''/g")' WHERE ticket_no='$TICKET'"

echo "== Viewing tickets"
fetch a own "ticket?id=$TICKET"
check "owner can view the ticket and its QR code" "$(has "$OUT/own" "$TICKET" && has "$OUT/own" 'class="qr" src="data:image/png;base64,'; echo $?)"
check "a ticket for tomorrow shows as upcoming" "$(has "$OUT/own" 'status-upcoming'; echo $?)"
check "stored markup is escaped on the ticket page" "$(! has "$OUT/own" "$XSS" && has "$OUT/own" "&lt;script&gt;"; echo $?)"
fetch p byphone "ticket?id=$TICKET"
check "same passenger signed in by phone sees the ticket" "$(has "$OUT/byphone" "$TICKET"; echo $?)"
fetch b other "ticket?id=$TICKET"
check "another passenger can't view the ticket" "$(has "$OUT/other" "find that ticket" && ! has "$OUT/other" "$TICKET"; echo $?)"
fetch a sqli "ticket?id=%27%20OR%20%271%27%3D%271"
check "SQL injection on the ticket page finds nothing" "$(has "$OUT/sqli" "find that ticket"; echo $?)"
fetch a tx transactions
check "My tickets lists the ticket with escaped fields" "$(has "$OUT/tx" "$TICKET" && ! has "$OUT/tx" "$XSS"; echo $?)"
fetch b tx_other transactions
check "another passenger's list doesn't include it" "$(! has "$OUT/tx_other" "$TICKET"; echo $?)"

echo "== Public ticket check"
fetch anon pub "check?no=$(echo "$TICKET" | tr 'A-Z' 'a-z')"
check "anyone can check a ticket without signing in" "$([ "$(status pub)" = 200 ] && has "$OUT/pub" "verdict-upcoming" && has "$OUT/pub" "$TICKET"; echo $?)"
PAYID=$(sql "SELECT payment_id FROM ticketgeneration WHERE ticket_no='$TICKET'")
check "public check hides who booked, the fare and the payment" "$(! has "$OUT/pub" "<dt>Passenger</dt>" && ! has "$OUT/pub" "<dt>Paid</dt>" && ! has "$OUT/pub" "$PAYID" && ! has "$OUT/pub" "ticket?id="; echo $?)"
check "public check escapes stored markup" "$(! has "$OUT/pub" "$XSS" && has "$OUT/pub" "&lt;script&gt;"; echo $?)"
fetch anon pub_none "check?no=RM000"
check "public check says when no ticket has that number" "$(has "$OUT/pub_none" "Not found"; echo $?)"
check "sign-in page links to the ticket check" "$(has "$OUT/signin" 'href="check"'; echo $?)"

echo "== Season pass booking"
order a "${PASS_FIELDS[@]}"
check "pass order is priced by distance via Dadar (Rs 1,890)" "$([ "$AMOUNT" = 189000 ]; echo $?)"
new_payment
pay a passbook bookpass
PASSNO=$(location passbook | grep -o 'RM[0-9A-F]*')
fetch a passbooked "$(location passbook)"
check "paid pass booking succeeds" "$([ "$(status passbook)" = 303 ] && has "$OUT/passbooked" "Pass booked"; echo $?)"
check "a quarterly pass ends the day before the same date 3 months on" "$([ "$(sql "SELECT valid_to FROM passgeneration WHERE ticket_no='$PASSNO'")" = "$(sql "SELECT DATE(valid_from) + INTERVAL 3 MONTH - INTERVAL 1 DAY FROM passgeneration WHERE ticket_no='$PASSNO'")" ]; echo $?)"
check "pass is stored with its fare and payment id" "$([ "$(sql "SELECT CONCAT(fare, ':', payment_id) FROM passgeneration WHERE ticket_no='$PASSNO'")" = "1890:$PAYMENT" ]; echo $?)"
fetch a passview "pass?id=$PASSNO"
check "pass page shows duration and validity" "$(has "$OUT/passview" "Quarterly" && has "$OUT/passview" "Valid until"; echo $?)"
fetch a passqli "pass?id=%27%20OR%20%271%27%3D%271"
check "SQL injection on the pass page finds nothing" "$(has "$OUT/passqli" "find that pass"; echo $?)"
fetch a passfree bookpass "${PASS_FIELDS[@]}"
check "pass booking without payment fails" "$(has "$OUT/passfree" "Payment could not be verified"; echo $?)"

echo "== Admin"
t=$(token adm admin/)
fetch adm adm_ok admin/ --data-urlencode "csrf_token=$t" --data-urlencode "adminUidorPhone=admin" --data-urlencode "password=admin"
check "admin signs in" "$([ "$(status adm_ok)" = 302 ] && [ "$(location adm_ok)" = dashboard ]; echo $?)"
fetch adm dash admin/dashboard
check "dashboard lists the new ticket with markup escaped" "$(has "$OUT/dash" "$TICKET" && ! has "$OUT/dash" "$XSS" && has "$OUT/dash" "&lt;script&gt;"; echo $?)"
check "dashboard shows the number of registered passengers" "$(flat dash | grep -q "Registered passengers</span><span class=\"board-value\">$(count users)<"; echo $?)"
check "dashboard shows the busiest routes" "$(flat dash | grep -q 'route-name[^>]*>CSMT<svg'; echo $?)"
check "dashboard pages the list (15 a page)" "$(has "$OUT/dash" 'rel="next"' && [ "$(grep -c 'class="ticket-link"' "$OUT/dash")" = 15 ]; echo $?)"
fetch adm dash2 "admin/dashboard?page=2"
check "page 2 continues the list" "$(has "$OUT/dash2" 'rel="prev"' && has "$OUT/dash2" "16-$(count ticketgeneration) of $(count ticketgeneration)"; echo $?)"
fetch adm kalyan "admin/dashboard?station=Kalyan"
check "station filter shows only that station's bookings" "$([ "$(grep -c 'class="ticket-link"' "$OUT/kalyan")" = "$(sql "SELECT COUNT(*) FROM ticketgeneration WHERE 'Kalyan' IN (source, destination)")" ] && ! has "$OUT/kalyan" "$TICKET"; echo $?)"
fetch adm priya "admin/dashboard?q=priya"
check "search by username shows only that passenger" "$(has "$OUT/priya" '>priya<' && ! has "$OUT/priya" '>rahul<'; echo $?)"
fetch adm byuser "admin/dashboard?user=test"
check "a passenger link shows exactly that passenger's tickets" "$([ "$(grep -c 'class="ticket-link"' "$OUT/byuser")" = "$(sql "SELECT LEAST(COUNT(*), 15) FROM ticketgeneration WHERE uid='test'")" ] && has "$OUT/byuser" 'class="chip"'; echo $?)"
fetch adm byuser_rm "admin/dashboard?user=rm2"
check "a username that looks like a ticket number matches no tickets" "$(has "$OUT/byuser_rm" "match these filters"; echo $?)"
fetch adm byroute "admin/dashboard?route=Thane%7CCSMT"
check "a route link shows that route in both directions" "$([ "$(grep -c 'class="ticket-link"' "$OUT/byroute")" = "$(sql "SELECT COUNT(*) FROM ticketgeneration WHERE (source, destination) IN (('CSMT','Thane'),('Thane','CSMT'))")" ]; echo $?)"
fetch adm bad "admin/dashboard?station=Nowhere&from=yesterday&q=%25"
check "invalid filters are ignored, not errors" "$([ "$(status bad)" = 200 ] && has "$OUT/bad" "match these filters"; echo $?)"
fetch adm csv "admin/export?station=Kalyan"
check "export downloads CSV for the current filters" "$(header csv content-type | grep -q 'text/csv' && [ "$(($(wc -l < "$OUT/csv") - 1))" = "$(grep -c 'class="ticket-link"' "$OUT/kalyan")" ]; echo $?)"
sql "UPDATE ticketgeneration SET source='=HYPERLINK(\"http://x\")' WHERE ticket_no='$TICKET'"
fetch adm csv2 "admin/export?q=$TICKET"
check "spreadsheet formulas in exported cells are neutralised" "$(has "$OUT/csv2" "'=HYPERLINK"; echo $?)"
fetch adm csv3 "admin/export?view=passes"
check "passes export has a row per pass" "$([ "$(($(wc -l < "$OUT/csv3") - 1))" = "$(count passgeneration)" ]; echo $?)"
fetch adm v_ok "admin/verify?no=$(echo "$TICKET" | tr 'A-Z' 'a-z')"
check "verify says a ticket for tomorrow can't be used yet (lower case number too)" "$(has "$OUT/v_ok" "verdict-upcoming" && has "$OUT/v_ok" "Not valid yet" && has "$OUT/v_ok" "$TICKET"; echo $?)"
NOW_TICKET=$(sql "SELECT ticket_no FROM ticketgeneration WHERE ticket_no LIKE '%A3F19C2E'")
fetch adm v_now "admin/verify?no=$NOW_TICKET"
check "verify finds a ticket boarding now valid" "$(has "$OUT/v_now" "verdict-valid"; echo $?)"
check "verify shows staff who booked it and what they paid" "$(has "$OUT/v_ok" "<dt>Passenger</dt>" && has "$OUT/v_ok" "<dt>Paid</dt>"; echo $?)"
EXPIRED=$(sql "SELECT ticket_no FROM ticketgeneration WHERE ticket_no LIKE '%4B8E0A71'")
fetch adm v_old "admin/verify?no=$EXPIRED"
check "verify flags a ticket past its boarding window as expired" "$(has "$OUT/v_old" "verdict-expired"; echo $?)"
ENDING=$(sql "SELECT ticket_no FROM passgeneration WHERE ticket_no LIKE '%3A9C71E6'")
fetch adm v_pass "admin/verify?no=$ENDING"
check "verify warns about a pass in its last week" "$(has "$OUT/v_pass" "verdict-ending" && has "$OUT/v_pass" "ends in"; echo $?)"
fetch adm v_none "admin/verify?no=RM000"
check "verify says when no ticket has that number" "$(has "$OUT/v_none" "Not found"; echo $?)"
fetch adm v_xss "admin/verify?no=%3Cscript%3E"
check "verify escapes the number it echoes" "$(! has "$OUT/v_xss" "<SCRIPT>"; echo $?)"
fetch adm people admin/passengers
check "passengers page lists everyone with their totals" "$(has "$OUT/people" '>priya<' && has "$OUT/people" '>alice<'; echo $?)"
fetch adm people_q "admin/passengers?q=98200"
check "passengers search by phone" "$(has "$OUT/people_q" '>priya<' && ! has "$OUT/people_q" '>rahul<'; echo $?)"
fetch adm admview "ticket?id=$TICKET"
check "admin can view any ticket, with its payment id" "$(has "$OUT/admview" "$TICKET" && has "$OUT/admview" "payment-id"; echo $?)"
for page in admin/dashboard admin/verify admin/passengers admin/export; do
	fetch a userpage "$page"
	check "$page is admin-only" "$([ "$(status userpage)" = 302 ]; echo $?)"
done

echo "== Sign out"
fetch a logout_get logout
fetch a still user
check "a plain link to logout doesn't sign anyone out" "$([ "$(status still)" = 200 ]; echo $?)"
t=$(token a user)
fetch a logout logout --data-urlencode "csrf_token=$t"
fetch a signedout "$(location logout)"
check "signing out says so" "$(has "$OUT/signedout" "signed out"; echo $?)"
fetch a after user
check "the Sign out button ends the session" "$([ "$(status after)" = 302 ]; echo $?)"

echo "== Server"
fetch anon sqlfile database/demo.sql
fetch anon testfile tests/e2e.sh
check "the SQL files and tests aren't served" "$([ "$(status sqlfile)" = 404 ] && [ "$(status testfile)" = 404 ]; echo $?)"
check "pages can't be framed by other sites" "$(header signin x-frame-options | grep -qi deny; echo $?)"
check "responses don't announce the PHP version" "$(! grep -qi '^x-powered-by' "$OUT/signin.h"; echo $?)"
for path in .env city.php city includes/app.php razorpay-php/Razorpay.php phpqrcode/qrlib.php docker-compose.yml README.md; do
	fetch anon hidden "$path"
	check "$path isn't served" "$([ "$(status hidden)" = 404 ]; echo $?)"
done
fetch anon listing css/
check "folders don't list their files" "$([ "$(status listing)" = 403 ]; echo $?)"
fetch anon old_page "user.php?from=old"
check "an old .php link redirects to the clean address" "$([ "$(status old_page)" = 301 ] && [ "$(location old_page)" = "$BASE/user?from=old" ]; echo $?)"
fetch anon old_index index.php
fetch anon old_admin admin/index.php
check "index.php redirects to its folder" "$([ "$(location old_index)" = "$BASE/" ] && [ "$(location old_admin)" = "$BASE/admin/" ]; echo $?)"
fetch anon old_post check.php -X POST
check "only GET requests are redirected" "$([ "$(status old_post)" = 200 ]; echo $?)"

echo "== PHP errors in any response"
bad=$(grep -l -E "(Warning|Notice|Deprecated|Fatal error|Uncaught)" "$OUT"/* 2>/dev/null | grep -v '\.h$\|up\.log' || true)
check "no PHP warnings, notices or errors in responses" "$([ -z "$bad" ]; echo $?)"
for f in $bad; do echo "  in $(basename "$f"):"; grep -E "(Warning|Notice|Deprecated|Fatal error|Uncaught)" "$f" | head -3; done

echo
echo "Passed: $PASS  Failed: $FAIL"
[ "$FAIL" -eq 0 ]
