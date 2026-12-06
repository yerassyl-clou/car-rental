#!/bin/sh
# Запускать на отдельной локальной БД. Сохраняет четырёх новых учебных клиентов.
set -eu

base=${1:-http://localhost:8080}
case "$base" in
    http://localhost:* | http://127.0.0.1:*) ;;
    *) echo 'Use a local test server.' >&2; exit 2 ;;
esac
cd "$(dirname "$0")/../.."

scratch=$(mktemp -d)
trap 'rm -rf "$scratch"' EXIT
body=$scratch/body
headers=$scratch/headers
prefix=core-$(basename "$scratch" | tr '[:upper:]' '[:lower:]')
password='CorePass1234'
password72=$(printf '%072d' 0)
export TEST_USER_PREFIX="$prefix"

# Проверяем статус запроса. В случае ошибки выводим только метод и путь.
check() {
    expected=$1
    route=$2
    shift 2
    actual=$(curl -sS -D "$headers" -o "$body" -w '%{http_code}' "$base$route" "$@")
    if [ "$actual" != "$expected" ]; then
        echo "FAIL $route expected $expected, received $actual" >&2
        exit 1
    fi
}

token() {
    sed -n 's/^.*name="csrf_token" value="\([^"]*\)".*$/\1/p' "$body" | head -1
}

session_id() {
    awk '$6 == "drivego_session" {print $7}' "$1"
}

# Отправляем обычную HTML-форму, как браузер с отключённым JS.
register() {
    status=$1
    first=$2
    last=$3
    email=$4
    supplied=$5
    confirmation=$6
    shift 6
    check 200 /register.php -c "$scratch/register"
    form_token=$(token)
    test -n "$form_token"
    guest_id=$(session_id "$scratch/register")
    check "$status" /register.php -b "$scratch/register" -c "$scratch/register" \
        --data-urlencode "csrf_token=$form_token" --data-urlencode "first_name=$first" \
        --data-urlencode "last_name=$last" --data-urlencode "email=$email" \
        --data-urlencode "password=$supplied" --data-urlencode "password_confirm=$confirmation" "$@"
    if [ "$status" = 303 ]; then
        grep -iq '^Location: /index.php' "$headers"
        user_id=$(session_id "$scratch/register")
        test -n "$guest_id" && test -n "$user_id" && test "$guest_id" != "$user_id"
        check 200 /profile.php -b "$scratch/register"
        check 303 /profile.php -b "drivego_session=$guest_id"
    fi
}

sh tests/smoke.sh "$base"
count_before=$(php tests/core/users.php count)
check 403 /register.php --data 'first_name=Taylor'
check 403 /login.php --data 'email=alice@example.test'

register 422 '' '' "$prefix-empty@example.test" '' ''
for field in first_name last_name password password_confirm; do
    grep -q "id=\"$field-error\"" "$body"
done
register 422 'Taylor' 'Demo' 'invalid-email' "$password" "$password"
grep -q 'id="email-error"' "$body"
register 409 'Taylor' 'Demo' 'ALICE@example.test' "$password" "$password"
grep -q 'already uses this email' "$body"
register 422 'Taylor' 'Demo' "$prefix-short@example.test" 'CorePass123' 'CorePass123'
grep -q 'id="password-error"' "$body"
register 422 'Taylor' 'Demo' "$prefix-long@example.test" "${password72}0" "${password72}0"
grep -q 'id="password-error"' "$body"
register 422 'Taylor' 'Demo' "$prefix-mismatch@example.test" "$password" 'OtherPass123'
grep -q 'id="password_confirm-error"' "$body"
register 422 'Taylor' 'Demo' "$prefix-null@example.test" "$password" "$password" \
    --data "password=${password}%00"
grep -q 'id="password-error"' "$body"

# HTML показывает обычные символы как текст, включая кавычки и угловые скобки.
register 422 "O'Neil" 'A&B <b>' 'invalid-email' "$password" "$password"
grep -q 'O&#039;Neil' "$body"
grep -q 'A&amp;B &lt;b&gt;' "$body"
test "$(php tests/core/users.php count)" = "$count_before"

# Отправленное поле role игнорируется. Два одинаковых пароля дают разные хеши.
register 303 "O'Neil" 'A&B' "$prefix-a@example.test" "$password" "$password" --data 'role=admin'
check 403 /admin/index.php -b "$scratch/register"
register 303 'Taylor' 'Demo' "$prefix-b@example.test" "$password" "$password"
register 303 'Long' 'Password' "$prefix-72@example.test" "$password72" "$password72"
register 303 'Spaces' 'Password' "$prefix-spaces@example.test" " $password " " $password "
php tests/core/users.php
test "$(php tests/core/users.php count)" -eq "$((count_before + 4))"

# Проверяем общую ошибку входа и то, что bcrypt не принимает более длинный пароль.
check 200 /login.php -c "$scratch/login"
grep -iq 'Set-Cookie:.*drivego_session=.*HttpOnly.*SameSite=Lax' "$headers"
guest_id=$(session_id "$scratch/login")
form_token=$(token)
for email in "$prefix-a@example.test" "$prefix-unknown@example.test"; do
    check 422 /login.php -b "$scratch/login" --data-urlencode "csrf_token=$form_token" \
        --data-urlencode "email=$email" --data-urlencode 'password=wrong-password'
    grep -q 'The email or password is incorrect.' "$body"
done
check 422 /login.php -b "$scratch/login" --data-urlencode "csrf_token=$form_token" \
    --data-urlencode "email=$prefix-72@example.test" --data-urlencode "password=${password72}0"
check 303 /profile.php -b "$scratch/login"

check 303 /login.php -b "$scratch/login" -c "$scratch/login" --data-urlencode "csrf_token=$form_token" \
    --data-urlencode "email=$prefix-72@example.test" --data-urlencode "password=$password72"
grep -iq '^Location: /index.php' "$headers"
user_id=$(session_id "$scratch/login")
test -n "$guest_id" && test -n "$user_id" && test "$guest_id" != "$user_id"
check 303 /profile.php -b "drivego_session=$guest_id"
check 200 /index.php -b "$scratch/login"
grep -q 'href="/profile.php"' "$body"
grep -q 'Log out' "$body"
logout_token=$(token)
check 403 /logout.php -b "$scratch/login" --data-urlencode "csrf_token=$form_token"
check 303 /logout.php -b "$scratch/login" -c "$scratch/login" --data-urlencode "csrf_token=$logout_token"
grep -iq 'Set-Cookie:.*drivego_session=.*Max-Age=0' "$headers"
test -z "$(session_id "$scratch/login")"
check 303 /profile.php -b "drivego_session=$user_id"
echo 'PASS registration, form validation, bcrypt, session rotation, CSRF and logout'
