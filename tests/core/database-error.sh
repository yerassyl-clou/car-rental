#!/bin/sh
# Запускать против отдельного локального PHP с заведомо недоступной тестовой БД.
set -eu
base=${1:-http://localhost:18081}
case "$base" in
    http://localhost:* | http://127.0.0.1:*) ;;
    *) echo 'Use a local test server.' >&2; exit 2 ;;
esac

scratch=$(mktemp -d)
trap 'rm -rf "$scratch"' EXIT

# Берём действующий CSRF, чтобы запрос дошёл до подключения к MySQL.
curl -fsS -c "$scratch/cookies" "$base/login.php" -o "$scratch/form"
token=$(sed -n 's/^.*name="csrf_token" value="\([^"]*\)".*$/\1/p' "$scratch/form" | head -1)
test -n "$token"
http_code=$(curl -sS -w '%{http_code}' -b "$scratch/cookies" -o "$scratch/result" "$base/login.php" \
    --data-urlencode "csrf_token=$token" --data-urlencode 'email=alice@example.test' \
    --data-urlencode 'password=DriveGoDemo2026!')
test "$http_code" = 500
grep -q 'The request could not be completed. Try again later.' "$scratch/result"
if grep -qiE 'SQLSTATE|PDOException|stack trace|DriveGoDemo2026' "$scratch/result"; then
    echo 'FAIL connection details are visible in HTML' >&2
    exit 1
fi
echo 'PASS T16 unavailable MySQL returns a generic HTTP 500'
