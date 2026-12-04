#!/bin/sh
# Only run against the local seeded foundation.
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

login() {
    email=$1
    jar=$2
    check 200 -c "$jar" "$base/login.php"
    login_token=$(token)
    [ -n "$login_token" ]
    check 303 -c "$jar" -b "$jar" "$base/login.php" \
        --data-urlencode "email=$email" \
        --data-urlencode 'password=DriveGoDemo2026!' \
        --data-urlencode "csrf_token=$login_token"
    grep -i '^location: /index.php' "$headers" >/dev/null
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

visit 501 /api/cars.php
grep '"code":"not_implemented"' "$body" >/dev/null
visit 501 /api/availability.php
visit 401 /api/admin/reports.php
check 401 -X POST -H 'Content-Type: application/json' --data '{}' "$base/api/bookings.php"

check 200 -c "$scratch/wrong" "$base/login.php"
check 422 -b "$scratch/wrong" "$base/login.php" --data-urlencode "csrf_token=$(token)" \
    --data-urlencode 'email=alice@example.test' --data-urlencode 'password=incorrect-demo-password'
check 303 -b "$scratch/wrong" "$base/profile.php"

login alice@example.test "$scratch/alice"
check 403 -b "$scratch/alice" "$base/admin/index.php"
check 403 -b "$scratch/alice" "$base/api/admin/reports.php"
check 403 -b "$scratch/alice" -X POST -H 'Content-Type: application/json' --data '{}' "$base/api/bookings.php"
grep '"code":"invalid_csrf"' "$body" >/dev/null
check 403 -b "$scratch/alice" -X POST "$base/logout.php"
check 405 -b "$scratch/alice" "$base/logout.php"
check 200 -b "$scratch/alice" "$base/profile.php"
logout_token=$(token)
[ -n "$logout_token" ]
check 303 -c "$scratch/alice" -b "$scratch/alice" "$base/logout.php" --data-urlencode "csrf_token=$logout_token"
check 303 -b "$scratch/alice" "$base/profile.php"

login admin@example.test "$scratch/admin"
check 200 -b "$scratch/admin" "$base/admin/index.php"
check 200 -b "$scratch/admin" "$base/profile.php"
check 403 -b "$scratch/admin" "$base/booking.php?car_id=1"

if grep -R -nE 'localStorage|sessionStorage' public app; then
    echo 'Unexpected browser storage reference.' >&2
    exit 1
fi
echo 'PASS foundation routes, fixtures, session guards, CSRF, logout and stubs'
