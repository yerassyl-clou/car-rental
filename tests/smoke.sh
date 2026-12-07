#!/bin/sh
# Запускаем на отдельной локальной БД с seed.
set -eu

base=${1:-http://localhost:8080}
case "$base" in
    http://localhost:* | http://127.0.0.1:*) ;;
    *) echo 'Pass a local PHP server URL.' >&2; exit 2 ;;
esac

scratch=$(mktemp -d)
trap 'rm -rf "$scratch"' EXIT
body=$scratch/body
headers=$scratch/headers

check() {
    expected=$1
    shift
    actual=$(curl -sS -D "$headers" -o "$body" -w '%{http_code}' "$@")
    if [ "$actual" != "$expected" ]; then
        echo "Expected $expected, got $actual from $*" | sed 's/ --data.*$//' >&2
        exit 1
    fi
}

token() {
    sed -n 's/^.*name="csrf_token" value="\([^"]*\)".*$/\1/p' "$body" | head -1
}

visit() {
    check "$1" "$base$2"
}

session_id() {
    awk '$6 == "drivego_session" {print $7}' "$1"
}

login() {
    email=$1
    jar=$2
    check 200 -c "$jar" "$base/login.php"
    login_token=$(token)
    guest_session=$(session_id "$jar")
    [ -n "$login_token" ]
    [ -n "$guest_session" ]
    check 303 -c "$jar" -b "$jar" "$base/login.php" \
        --data-urlencode "email=$email" \
        --data-urlencode 'password=DriveGoDemo2026!' \
        --data-urlencode "csrf_token=$login_token"
    grep -i '^location: /index.php' "$headers" >/dev/null
    user_session=$(session_id "$jar")
    [ -n "$user_session" ]
    [ "$user_session" != "$guest_session" ]
}

for route in / /index.php /cars.php /about.php /contact.php /login.php /register.php /assets/css/style.css /assets/images/camry.jpg /assets/images/logo.svg; do
    visit 200 "$route"
done
for route in /index.html /js/auth.js /app/config.local.php /database/schema.sql; do
    visit 404 "$route"
done
for route in /profile.php /admin/index.php '/booking.php?car_id=1' '/confirmation.php?id=1'; do
    visit 303 "$route"
    grep -i '^location: /login.php' "$headers" >/dev/null
done

# Проверяем JSON envelope и конкретные данные seed, включая ошибки.
json_response() {
    grep -qi '^Content-Type: application/json' "$headers"
    php -r '
        $result = json_decode(file_get_contents($argv[1]), false, 512, JSON_THROW_ON_ERROR);
        $kind = $argv[2];
        $valid = isset($result->ok)
            && property_exists($result, "data")
            && property_exists($result, "error");
        if ($valid && $result->ok === true && $result->error === null) {
            $data = $result->data;
            $valid = match ($kind) {
                "catalog" => is_array($data->items ?? null) && ($data->total ?? null) === 100,
                "availability" => ($data->car_id ?? null) === 1
                    && ($data->days ?? null) === 1 && is_bool($data->available ?? null),
                "reports" => is_array($data->popular ?? null) && $data->popular !== []
                    && is_array($data->revenue ?? null) && is_array($data->ratings ?? null)
                    && is_array($data->max_bookings ?? null),
                default => false,
            };
        } elseif ($valid && $result->ok === false && $result->data === null) {
            $valid = ($result->error->code ?? null) === $kind
                && is_string($result->error->message ?? null)
                && is_object($result->error->fields ?? null);
        } else {
            $valid = false;
        }
        if (!$valid) {
            fwrite(STDERR, "Unexpected JSON response for $kind." . PHP_EOL);
            exit(1);
        }
    ' "$body" "$1"
}

dates=$(php -r '
    $today = new DateTimeImmutable("today", new DateTimeZone("Asia/Almaty"));
    echo "pickup_date=" . $today->format("Y-m-d")
        . "&return_date=" . $today->modify("+1 day")->format("Y-m-d");
')
visit 200 /api/cars.php
json_response catalog
visit 200 "/api/availability.php?car_id=1&$dates"
json_response availability
visit 422 '/api/availability.php?car_id=1'
json_response validation_error
visit 401 /api/admin/reports.php
json_response authentication_required
check 401 -X POST -H 'Content-Type: application/json' --data '{}' "$base/api/bookings.php"
json_response authentication_required

check 200 -c "$scratch/wrong" "$base/login.php"
check 422 -b "$scratch/wrong" "$base/login.php" --data-urlencode "csrf_token=$(token)" \
    --data-urlencode 'email=alice@example.test' --data-urlencode 'password=incorrect-demo-password'
check 303 -b "$scratch/wrong" "$base/profile.php"

login alice@example.test "$scratch/alice"
check 200 -b "$scratch/alice" "$base/index.php"
grep -q 'href="/profile.php"' "$body"
grep -q 'Log out' "$body"
check 403 -b "$scratch/alice" "$base/admin/index.php"
check 403 -b "$scratch/alice" "$base/api/admin/reports.php"
json_response forbidden
check 403 -b "$scratch/alice" -X POST -H 'Content-Type: application/json' --data '{}' "$base/api/bookings.php"
json_response invalid_csrf
check 403 -b "$scratch/alice" -X POST "$base/logout.php"
check 405 -b "$scratch/alice" "$base/logout.php"
check 200 -b "$scratch/alice" "$base/profile.php"
logout_token=$(token)
[ -n "$logout_token" ]
check 303 -c "$scratch/alice" -b "$scratch/alice" "$base/logout.php" --data-urlencode "csrf_token=$logout_token"
check 303 -b "$scratch/alice" "$base/profile.php"

login admin@example.test "$scratch/admin"
check 200 -b "$scratch/admin" "$base/admin/index.php"
period=$(php -r '
    $today = new DateTimeImmutable("today", new DateTimeZone("Asia/Almaty"));
    echo "from=" . $today->modify("-45 days")->format("Y-m-d")
        . "&to=" . $today->modify("+7 days")->format("Y-m-d");
')
check 200 -b "$scratch/admin" "$base/api/admin/reports.php?$period"
json_response reports
check 200 -b "$scratch/admin" "$base/profile.php"
check 403 -b "$scratch/admin" "$base/booking.php?car_id=1"

if grep -R -nE 'localStorage|sessionStorage' public app; then
    echo 'Unexpected browser storage reference.' >&2
    exit 1
fi
echo 'PASS routes, seed, session guards, CSRF, logout and live JSON APIs'
