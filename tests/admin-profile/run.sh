#!/bin/sh
# Сценарии Sabit: профиль, админка, отчёты (T23, T24, T25, T27 и проверки ролей).
# Запускать только на СВЕЖЕЙ seed-БД: скрипт меняет данные.
#
#   PHP_CLI_SERVER_WORKERS=4 php -S localhost:8080 -t public
#   DB_CMD="mysql -u root drivego_sabit" sh tests/admin-profile/run.sh http://localhost:8080
#
# DB_CMD — команда mysql для проверки строк в БД (тот же сервер, что у PHP).
# PHP_CLI_SERVER_WORKERS нужен для теста двух одновременных запросов.
set -eu

base=${1:-http://localhost:8080}
case "$base" in
    http://localhost:* | http://127.0.0.1:*) ;;
    *) echo 'Pass a local PHP server URL.' >&2; exit 2 ;;
esac
: "${DB_CMD:?Set DB_CMD, for example DB_CMD=\"mysql -u root drivego_sabit\"}"

scratch=$(mktemp -d)
trap 'rm -rf "$scratch"' EXIT
body=$scratch/body
headers=$scratch/headers
passed=0

# Выполняем запрос curl и сравниваем HTTP-статус с ожидаемым.
check() {
    expected=$1
    shift
    actual=$(curl -sS -D "$headers" -o "$body" -w '%{http_code}' "$@")
    if [ "$actual" != "$expected" ]; then
        echo "FAIL: expected $expected, got $actual from $*" >&2
        exit 1
    fi
    passed=$((passed + 1))
}

# Проверяем, что в последнем ответе есть текст.
contains() {
    if ! grep -F -- "$1" "$body" >/dev/null; then
        echo "FAIL: response does not contain: $1" >&2
        exit 1
    fi
    passed=$((passed + 1))
}

# Выполняем SQL и сравниваем одно значение с ожидаемым.
sql_is() {
    expected=$1
    actual=$($DB_CMD -N -e "$2")
    if [ "$actual" != "$expected" ]; then
        echo "FAIL: SQL [$2] returned [$actual], expected [$expected]" >&2
        exit 1
    fi
    passed=$((passed + 1))
}

# Проверяем все строки Q08 по известным значениям seed, включая границу месяца.
check_revenue() {
    php -r '
        [$file, $format, $firstSuvMonth, $secondSuvMonth, $sedanMonth] = array_slice($argv, 1);
        $expected = [
            ["Sedan", $sedanMonth, 1, "76.00"],
            ["SUV", $firstSuvMonth, 1, "225.00"],
            ["SUV", $secondSuvMonth, 1, "150.00"],
        ];
        if ($firstSuvMonth === $secondSuvMonth) {
            $expected = [$expected[0], ["SUV", $firstSuvMonth, 2, "375.00"]];
        }
        $contents = file_get_contents($file);
        if ($format === "json") {
            $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
            $actual = array_map(
                fn(array $row): array => [$row["category"], $row["month"], $row["booking_count"], $row["total"]],
                $data["data"]["revenue"]
            );
        } else {
            preg_match("~<tbody id=\"revenue-body\"[^>]*>(.*?)</tbody>~s", $contents, $table);
            preg_match_all("~<td>([^<]*)</td>~", $table[1] ?? "", $cells);
            $actual = [];
            foreach (array_chunk($cells[1], 4) as $row) {
                [$category, $month, $count, $total] = $row;
                $actual[] = [$category, $month, (int) $count, $total];
            }
        }
        sort($expected);
        sort($actual);
        if ($actual !== $expected) {
            fwrite(STDERR, "FAIL: Q08 ($format) returned " . json_encode($actual) . "\n");
            exit(1);
        }
    ' "$body" "$1" "$first_suv_month" "$second_suv_month" "$sedan_month"
    passed=$((passed + 1))
}

# CSRF-токен из последней загруженной HTML-страницы.
token() {
    sed -n 's/^.*name="csrf_token" value="\([^"]*\)".*$/\1/p' "$body" | head -1
}

# Входим под seed-аккаунтом и сохраняем cookie в файл (второй аргумент — другое имя файла).
login() {
    jar=$scratch/${2:-$1}
    check 200 -c "$jar" "$base/login.php"
    check 303 -c "$jar" -b "$jar" "$base/login.php" \
        --data-urlencode "email=$1@example.test" \
        --data-urlencode 'password=DriveGoDemo2026!' \
        --data-urlencode "csrf_token=$(token)"
}

# POST формы от имени пользователя: сначала GET страницы за свежим токеном.
post_as() {
    user=$1
    status=$2
    path=$3
    shift 3
    check 200 -b "$scratch/$user" "$base$path"
    csrf=$(token)
    check "$status" -b "$scratch/$user" "$base$path" --data-urlencode "csrf_token=$csrf" "$@"
}

today=$($DB_CMD -N -e "SELECT DATE(UTC_TIMESTAMP() + INTERVAL 5 HOUR)")
from=$($DB_CMD -N -e "SELECT DATE('$today') - INTERVAL 45 DAY")
to=$($DB_CMD -N -e "SELECT DATE('$today') + INTERVAL 10 DAY")
sql_is 7 "SELECT COUNT(*) FROM bookings"
sql_is 15 "SELECT COUNT(*) FROM booking_status_history"

login alice
login ben
login admin
login admin admin2

echo '--- E1.6 / E7.5: доступ по ролям'
check 303 "$base/admin/cars.php"
check 303 "$base/admin/bookings.php"
check 401 "$base/api/admin/reports.php"
check 403 -b "$scratch/alice" "$base/admin/users.php"
check 403 -b "$scratch/alice" "$base/admin/categories.php"
check 403 -b "$scratch/alice" "$base/api/admin/reports.php"
contains '"code":"forbidden"'
check 403 -b "$scratch/ben" "$base/admin/bookings.php" -X POST --data 'action=change_status&booking_id=7&status=cancelled'
check 405 -b "$scratch/admin" -X POST "$base/api/admin/reports.php"

echo '--- T25: Q04 и отчёты Q07–Q10 по seed (запускается до изменений)'
check 200 -b "$scratch/admin" "$base/admin/users.php"
tr -d '\n ' < "$body" > "$scratch/users"
grep -F '<td>alice@example.test</td><td>customer</td><td>4</td>' "$scratch/users" >/dev/null
grep -F '<td>ben@example.test</td><td>customer</td><td>3</td>' "$scratch/users" >/dev/null
grep -F '<td>admin@example.test</td><td>admin</td><td>0</td>' "$scratch/users" >/dev/null
passed=$((passed + 3))

check 200 -b "$scratch/admin" "$base/api/admin/reports.php?from=$from&to=$to"
contains '"popular":[{"car_id":3,"brand":"Hyundai","model":"Tucson","booking_count":2},{"car_id":1,"brand":"Toyota","model":"Camry","booking_count":1},{"car_id":14,"brand":"Toyota","model":"Corolla","booking_count":1}]'
first_suv_month=$($DB_CMD -N -e "SELECT LEFT(return_date, 7) FROM bookings WHERE id = 3")
second_suv_month=$($DB_CMD -N -e "SELECT LEFT(return_date, 7) FROM bookings WHERE id = 4")
sedan_month=$($DB_CMD -N -e "SELECT LEFT(return_date, 7) FROM bookings WHERE id = 6")
check_revenue json
contains '"ratings":[{"car_id":3,"brand":"Hyundai","model":"Tucson","review_count":2,"average_rating":"4.50"}]'
contains '"max_bookings":[{"category_id":2,"category":"SUV","max_total":"225.00"},{"category_id":1,"category":"Sedan","max_total":"76.00"}]'

check 200 -b "$scratch/admin" "$base/admin/index.php?from=$from&to=$to"
contains '<td>4.50</td>'
check_revenue html
contains '<td>225.00</td>'

check 200 -b "$scratch/admin" "$base/api/admin/reports.php?from=2000-01-01&to=2000-02-01"
contains '"popular":[],"revenue":[],"ratings":[],"max_bookings":[]'
check 200 -b "$scratch/admin" "$base/admin/index.php?from=2000-01-01&to=2000-02-01"
contains 'No data for this period.'
check 422 -b "$scratch/admin" "$base/api/admin/reports.php?from=2026-02-01&to=2026-01-01"
contains '"code":"validation_error"'
check 422 -b "$scratch/admin" "$base/api/admin/reports.php?from=2026-01-01"
check 422 -b "$scratch/admin" "$base/api/admin/reports.php?from%5B%5D="
check 422 -b "$scratch/admin" "$base/admin/index.php?to%5B%5D="
check 422 -b "$scratch/admin" "$base/admin/index.php?from=bad&to=2026-01-01"
contains 'Enter a start date'
check 200 -b "$scratch/admin" "$base/api/admin/reports.php"
contains '"ok":true'

# Подзапрос active_count: будущие pending/confirmed брони (Civic 1, Camry 1, Model 3 0, RAV4 0).
check 200 -b "$scratch/admin" "$base/admin/cars.php"
tr -d '\n ' < "$body" > "$scratch/cars"
grep -F '<td>HondaCivic(2022)</td><td>Sedan</td><td>$45.00</td><td>1</td><td>1</td>' "$scratch/cars" >/dev/null
grep -F '<td>ToyotaCamry(2021)</td><td>Sedan</td><td>$50.00</td><td>1</td><td>1</td>' "$scratch/cars" >/dev/null
grep -F '<td>TeslaModel3(2023)</td><td>Electric</td><td>$95.00</td><td>1</td><td>0</td>' "$scratch/cars" >/dev/null
grep -F '<td>ToyotaRAV4(2022)</td><td>SUV</td><td>$80.00</td><td>1</td><td>0</td>' "$scratch/cars" >/dev/null
passed=$((passed + 4))

echo '--- T23: профиль и история Q06'
check 200 -b "$scratch/alice" "$base/profile.php"
tr -d '\n ' < "$body" | grep -oE '<tr><td>[0-9]+</td>' | tr -d '<>/tdr' | tr '\n' ' ' > "$scratch/ids"
[ "$(cat "$scratch/ids")" = '5 1 7 3 ' ]
passed=$((passed + 1))
post_as alice 303 /profile.php --data-urlencode action=update_profile \
    --data-urlencode first_name=Alicia --data-urlencode last_name=Demo --data-urlencode email=alice@example.test
sql_is Alicia "SELECT first_name FROM users WHERE id = 1"
post_as alice 422 /profile.php --data-urlencode action=update_profile \
    --data-urlencode first_name= --data-urlencode last_name=Demo --data-urlencode email=not-an-email
contains 'Enter a first name'
contains 'Enter a valid email address.'
post_as alice 422 /profile.php --data-urlencode action=update_profile \
    --data-urlencode first_name=Alice --data-urlencode last_name=Demo --data-urlencode email=ben@example.test
contains 'already used by another account'
sql_is alice@example.test "SELECT email FROM users WHERE id = 1"
check 403 -b "$scratch/alice" "$base/profile.php" --data 'action=update_profile&first_name=X&last_name=Y&email=x@example.test'
sql_is Alicia "SELECT first_name FROM users WHERE id = 1"

echo '--- T27: Ben не может трогать бронь Alice'
check 404 -b "$scratch/ben" "$base/confirmation.php?id=1"
post_as ben 404 /profile.php --data-urlencode action=cancel_booking --data-urlencode booking_id=1
post_as alice 404 /profile.php --data-urlencode action=create_review --data-urlencode booking_id=6 \
    --data-urlencode rating=5 --data-urlencode comment='Not my booking'
post_as admin 404 /profile.php --data-urlencode action=cancel_booking --data-urlencode booking_id=2
sql_is confirmed "SELECT status FROM bookings WHERE id = 1"
sql_is pending "SELECT status FROM bookings WHERE id = 2"
sql_is 2 "SELECT COUNT(*) FROM reviews"
sql_is 15 "SELECT COUNT(*) FROM booking_status_history"

echo '--- T23: отмена своей брони и отзывы'
post_as alice 303 /profile.php --data-urlencode action=cancel_booking --data-urlencode booking_id=1
sql_is cancelled "SELECT status FROM bookings WHERE id = 1"
sql_is '1	confirmed	cancelled' "SELECT actor_user_id, old_status, new_status FROM booking_status_history WHERE booking_id = 1 ORDER BY id DESC LIMIT 1"
post_as alice 409 /profile.php --data-urlencode action=cancel_booking --data-urlencode booking_id=1
post_as alice 409 /profile.php --data-urlencode action=cancel_booking --data-urlencode booking_id=3
sql_is 16 "SELECT COUNT(*) FROM booking_status_history"

post_as ben 422 /profile.php --data-urlencode action=create_review --data-urlencode booking_id=6 \
    --data-urlencode rating=0 --data-urlencode comment='Bad rating'
contains 'Choose a rating from 1 to 5.'
post_as ben 422 /profile.php --data-urlencode action=create_review --data-urlencode booking_id=6 \
    --data-urlencode rating=4 --data-urlencode comment=
post_as ben 303 /profile.php --data-urlencode action=create_review --data-urlencode booking_id=6 \
    --data-urlencode rating=5 --data-urlencode "comment=O'Neil & <b>A&B</b> liked it"
post_as ben 409 /profile.php --data-urlencode action=create_review --data-urlencode booking_id=6 \
    --data-urlencode rating=4 --data-urlencode comment='Second try'
post_as ben 409 /profile.php --data-urlencode action=create_review --data-urlencode booking_id=4 \
    --data-urlencode rating=4 --data-urlencode comment='Already reviewed'
post_as ben 409 /profile.php --data-urlencode action=create_review --data-urlencode booking_id=2 \
    --data-urlencode rating=4 --data-urlencode comment='Still pending'
sql_is 3 "SELECT COUNT(*) FROM reviews"
sql_is 1 "SELECT COUNT(*) FROM reviews WHERE booking_id = 6"
check 200 -b "$scratch/ben" "$base/profile.php"
contains 'Reviewed: 5/5'

echo '--- T24: CRUD категорий'
post_as admin 303 /admin/categories.php --data-urlencode action=create --data-urlencode 'name=Test Minivan'
category_id=$($DB_CMD -N -e "SELECT id FROM categories WHERE name = 'Test Minivan'")
post_as admin 422 /admin/categories.php --data-urlencode action=create --data-urlencode 'name=Test Minivan'
contains 'already exists'
post_as admin 422 /admin/categories.php --data-urlencode action=create --data-urlencode name=
post_as admin 303 /admin/categories.php --data-urlencode action=update --data-urlencode "id=$category_id" --data-urlencode 'name=Test Compact'
sql_is 'Test Compact' "SELECT name FROM categories WHERE id = $category_id"
post_as admin 409 /admin/categories.php --data-urlencode action=delete --data-urlencode id=2
contains 'still has cars'
post_as admin 404 /admin/categories.php --data-urlencode action=delete --data-urlencode id=999
post_as admin 303 /admin/categories.php --data-urlencode action=delete --data-urlencode "id=$category_id"
sql_is 6 "SELECT COUNT(*) FROM categories"

echo '--- T24: CRUD машин, удаление и архив'
post_as admin 422 /admin/cars.php --data-urlencode action=create --data-urlencode brand_id=999 \
    --data-urlencode category_id=1 --data-urlencode model= --data-urlencode model_year=1800 \
    --data-urlencode seats=12 --data-urlencode transmission=turbo --data-urlencode description=Test \
    --data-urlencode daily_rate=0 --data-urlencode image_path=../../app/config.local.php
contains 'Choose a brand from the list.'
contains 'Enter a model name'
contains 'Enter a year from 1886 to 2100.'
contains 'Enter from 1 to 9 seats.'
contains 'Choose automatic or manual.'
contains 'Enter a daily rate'
contains 'Use a local path'
sql_is 101 "SELECT COUNT(*) FROM cars"

post_as admin 303 /admin/cars.php --data-urlencode action=create --data-urlencode brand_id=1 \
    --data-urlencode category_id=6 --data-urlencode model='Test Hiace' --data-urlencode model_year=2024 \
    --data-urlencode seats=9 --data-urlencode transmission=manual --data-urlencode description='Temporary test van.' \
    --data-urlencode daily_rate=88.5 --data-urlencode image_path= \
    --data-urlencode 'feature_ids[]=1' --data-urlencode 'feature_ids[]=3' --data-urlencode is_active=0
car_id=$($DB_CMD -N -e "SELECT id FROM cars WHERE model = 'Test Hiace'")
sql_is '88.50	1	9' "SELECT daily_rate, is_active, seats FROM cars WHERE id = $car_id"
sql_is 2 "SELECT COUNT(*) FROM car_features WHERE car_id = $car_id"
check 200 -b "$scratch/admin" "$base/admin/cars.php?edit=$car_id"
contains 'value="Test Hiace"'
post_as admin 303 "/admin/cars.php?edit=$car_id" --data-urlencode action=update --data-urlencode "id=$car_id" \
    --data-urlencode brand_id=1 --data-urlencode category_id=6 --data-urlencode model='Test Hiace' \
    --data-urlencode model_year=2024 --data-urlencode seats=8 --data-urlencode transmission=automatic \
    --data-urlencode description='Updated test van.' --data-urlencode daily_rate=99.99 \
    --data-urlencode 'feature_ids[]=2'
sql_is '99.99	8	automatic' "SELECT daily_rate, seats, transmission FROM cars WHERE id = $car_id"
sql_is 2 "SELECT feature_id FROM car_features WHERE car_id = $car_id"
post_as admin 303 /admin/cars.php --data-urlencode action=delete --data-urlencode "id=$car_id"
sql_is 0 "SELECT COUNT(*) FROM cars WHERE id = $car_id"
sql_is 0 "SELECT COUNT(*) FROM car_features WHERE car_id = $car_id"

post_as admin 409 /admin/cars.php --data-urlencode action=delete --data-urlencode id=3
contains 'Archive it instead.'
sql_is 1 "SELECT COUNT(*) FROM cars WHERE id = 3"
post_as admin 303 /admin/cars.php --data-urlencode action=archive --data-urlencode id=3
sql_is 0 "SELECT is_active FROM cars WHERE id = 3"
sql_is 2 "SELECT COUNT(*) FROM bookings WHERE car_id = 3"
post_as admin 303 /admin/cars.php --data-urlencode action=reactivate --data-urlencode id=3
sql_is 1 "SELECT is_active FROM cars WHERE id = 3"
check 404 -b "$scratch/admin" "$base/admin/cars.php?edit=999"

echo '--- T24: смена статуса, запрещённые переходы и stale pending id=7'
post_as admin 409 /admin/bookings.php --data-urlencode action=change_status --data-urlencode booking_id=7 --data-urlencode status=completed
contains 'cannot change to completed'
sql_is pending "SELECT status FROM bookings WHERE id = 7"
sql_is 1 "SELECT COUNT(*) FROM booking_status_history WHERE booking_id = 7"
post_as admin 422 /admin/bookings.php --data-urlencode action=change_status --data-urlencode booking_id=7 --data-urlencode status=pending
post_as admin 404 /admin/bookings.php --data-urlencode action=change_status --data-urlencode booking_id=999 --data-urlencode status=cancelled
post_as admin 303 /admin/bookings.php --data-urlencode action=change_status --data-urlencode booking_id=7 --data-urlencode status=cancelled
sql_is cancelled "SELECT status FROM bookings WHERE id = 7"
sql_is '3	pending	cancelled' "SELECT actor_user_id, old_status, new_status FROM booking_status_history WHERE booking_id = 7 ORDER BY id DESC LIMIT 1"
post_as admin 409 /admin/bookings.php --data-urlencode action=change_status --data-urlencode booking_id=4 --data-urlencode status=cancelled

echo '--- T24: confirm проверяет пересечение с другой активной бронью'
# Фикстура: вторая pending бронь на Civic (id=2), даты пересекаются с бронью 2.
$DB_CMD -e "INSERT INTO bookings (id, user_id, car_id, pickup_date, return_date, daily_rate, total, status, request_key)
    VALUES (8, 1, 2, DATE('$today') + INTERVAL 6 DAY, DATE('$today') + INTERVAL 8 DAY, 45.00, 90.00, 'pending', 'sabit-test-overlap')"
post_as admin 409 /admin/bookings.php --data-urlencode action=change_status --data-urlencode booking_id=2 --data-urlencode status=confirmed
contains 'overlaps another active booking'
sql_is pending "SELECT status FROM bookings WHERE id = 2"
post_as admin 303 /admin/bookings.php --data-urlencode action=change_status --data-urlencode booking_id=8 --data-urlencode status=cancelled
# Два одновременных confirm одной брони из двух разных сессий admin:
# блокировка машины ставит их в очередь, второй видит уже confirmed и получает 409.
# В истории ровно одна новая строка.
check 200 -b "$scratch/admin" "$base/admin/bookings.php"
csrf1=$(token)
check 200 -b "$scratch/admin2" "$base/admin/bookings.php"
csrf2=$(token)
# Отдельная сессия MySQL держит блокировку машины 3 секунды: оба запроса обязаны её дождаться.
$DB_CMD -e "START TRANSACTION; SELECT id FROM cars WHERE id = 2 FOR UPDATE; DO SLEEP(3); COMMIT;" >/dev/null &
sleep 1
curl -sS -o /dev/null -w '%{http_code} %{time_total}\n' -b "$scratch/admin" "$base/admin/bookings.php" \
    --data-urlencode "csrf_token=$csrf1" --data-urlencode action=change_status \
    --data-urlencode booking_id=2 --data-urlencode status=confirmed > "$scratch/race1" &
curl -sS -o /dev/null -w '%{http_code} %{time_total}\n' -b "$scratch/admin2" "$base/admin/bookings.php" \
    --data-urlencode "csrf_token=$csrf2" --data-urlencode action=change_status \
    --data-urlencode booking_id=2 --data-urlencode status=confirmed > "$scratch/race2" &
wait
# Каждый запрос ждал блокировку не меньше 1.5 секунды.
cat "$scratch/race1" "$scratch/race2" | awk '$2 < 1.5 { exit 1 }'
[ "$(cat "$scratch/race1" "$scratch/race2" | cut -d' ' -f1 | sort | tr '\n' ' ')" = '303 409 ' ]
passed=$((passed + 2))
sql_is confirmed "SELECT status FROM bookings WHERE id = 2"
sql_is 1 "SELECT COUNT(*) FROM booking_status_history WHERE booking_id = 2 AND new_status = 'confirmed'"
post_as admin 409 /admin/bookings.php --data-urlencode action=change_status --data-urlencode booking_id=2 --data-urlencode status=completed
check 200 -b "$scratch/admin" "$base/admin/bookings.php"
contains 'pending → confirmed'

echo '--- T29: литеральный вывод O'"'"'Neil и A&B (без HTML-разметки)'
post_as admin 303 /admin/categories.php --data-urlencode action=create --data-urlencode "name=O'Neil & <i>A&B</i>"
check 200 -b "$scratch/admin" "$base/admin/categories.php"
contains 'O&#039;Neil &amp; &lt;i&gt;A&amp;B&lt;/i&gt;'
if grep -F '<i>A&B</i>' "$body" >/dev/null; then
    echo 'FAIL: raw HTML from input reached the page' >&2
    exit 1
fi

sql_is 19 "SELECT COUNT(*) FROM booking_status_history"
echo "PASS admin-profile: $passed checks"
