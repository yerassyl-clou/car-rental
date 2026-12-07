"""HTTP and MySQL checks for a fresh, isolated DriveGo seed database."""

from concurrent.futures import ThreadPoolExecutor
from datetime import datetime, timedelta
from http.cookiejar import CookieJar
import json
import os
import re
import subprocess
import time
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import HTTPRedirectHandler, HTTPCookieProcessor, Request, build_opener
from uuid import uuid4
from zoneinfo import ZoneInfo


BASE = os.environ.get("DRIVEGO_TEST_URL", "http://127.0.0.1:18083")
OTHER = os.environ.get("DRIVEGO_TEST_OTHER_URL", "http://127.0.0.1:18084")
SOCKET = os.environ["DRIVEGO_TEST_MYSQL_SOCKET"]
DATABASE = os.environ.get("DRIVEGO_TEST_DATABASE", "drivego")
APP_USER = "'drivego'@'localhost'"
assert re.fullmatch(r"[a-zA-Z0-9_]+", DATABASE)
assert BASE != OTHER and BASE.startswith("http://127.0.0.1:") and OTHER.startswith("http://127.0.0.1:")


class KeepRedirect(HTTPRedirectHandler):
    """Оставляем 303 видимым для проверки заголовка Location."""

    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def client():
    """Каждый клиент хранит свою PHP session cookie."""
    return build_opener(KeepRedirect(), HTTPCookieProcessor(CookieJar()))


def request(browser, path, expected, body=None, headers=None, base=BASE, method=None):
    """Проверяем HTTP-статус и читаем HTML или JSON."""
    try:
        response = browser.open(Request(base + path, body, headers or {}, method=method), timeout=15)
    except HTTPError as error:
        response = error
    with response:
        raw = response.read().decode()
        assert response.code == expected, (path, expected, response.code, raw[:300])
        if response.headers.get_content_type() == "application/json":
            result = json.loads(raw)
            assert result["ok"] == (expected < 400)
            assert set(result) == {"ok", "data", "error"}
            if expected >= 400:
                assert result["data"] is None and isinstance(result["error"]["fields"], dict)
            return result["data"] if result["ok"] else result["error"], response.headers
        return raw, response.headers


def hidden(html, name):
    """Берём значения токенов из серверного HTML."""
    return re.search(rf'name="{name}" value="([^"]+)"', html)[1]


def login(email, base=BASE):
    """Используем обычную серверную форму для отдельной сессии."""
    browser = client()
    form, _ = request(browser, "/login.php", 200, base=base)
    data = {"email": email + "@example.test", "password": "DriveGoDemo2026!",
            "csrf_token": hidden(form, "csrf_token")}
    request(browser, "/login.php", 303, urlencode(data).encode(), base=base)
    return browser


def mysql_command():
    return ["mysql", "--no-defaults", "--socket=" + SOCKET, "-u", "root", "-N", "-B", DATABASE]


def sql(query):
    """Проверяем записи напрямую через отдельное административное соединение."""
    return subprocess.check_output(mysql_command() + ["-e", query], text=True).strip()


def day(offset):
    return (datetime.now(ZoneInfo("Asia/Almaty")).date() + timedelta(days=offset)).isoformat()


def payload(car, start, end, key=None):
    return {"car_id": car, "pickup_date": day(start), "return_date": day(end),
            "request_key": key or uuid4().hex}


def api_booking(browser, token, data, status, base=BASE):
    return request(browser, "/api/bookings.php", status, json.dumps(data).encode(),
                   {"Content-Type": "application/json", "X-CSRF-Token": token}, base)[0]


def verify_history(booking_id, status, total):
    """После коммита должна остаться ровно одна строка с правильным актором."""
    actual = sql(f"""
        SELECT b.status, b.total, COUNT(h.id)
        FROM bookings b
        JOIN booking_status_history h ON h.booking_id = b.id
          AND h.actor_user_id = b.user_id AND h.old_status IS NULL AND h.new_status = 'pending'
        WHERE b.id = {booking_id}
        GROUP BY b.id
    """)
    assert actual == f"{status}\t{total}\t1", actual


def check_catalog(guest):
    """Сравниваем фильтры Q05, результаты пагинации и HTML с тем же запросом."""
    total = int(sql("SELECT COUNT(*) FROM cars WHERE is_active = 1"))
    data, _ = request(guest, "/api/cars.php", 200)
    assert data["total"] == total and len(data["items"]) == min(total, 12)
    assert data["total_pages"] == (total + 11) // 12 and data["per_page"] == 12

    suv_ids = list(map(int, sql("""
        SELECT id FROM cars
        WHERE is_active = 1 AND category_id = 2 AND daily_rate <= 75
        ORDER BY daily_rate, id
    """).splitlines()))
    assert len(suv_ids) > 2
    pages = (len(suv_ids) + 1) // 2
    filters = "category_id=2&max_price=75&sort=price_asc&per_page=2"
    for page in range(1, pages + 2):
        ids = suv_ids[(page - 1) * 2:page * 2]
        query = f"?{filters}&page={page}"
        data, _ = request(guest, "/api/cars.php" + query, 200)
        assert [car["id"] for car in data["items"]] == ids and data["total"] == len(suv_ids)
        assert data["page"] == page and data["total_pages"] == pages
        html, _ = request(guest, "/cars.php" + query, 200)
        assert list(map(int, re.findall(r'data-car-id="(\d+)"', html))) == ids
        assert f"{len(suv_ids)} cars found." in html and "Reset filters" in html

    van_ids = list(map(int, sql("""
        SELECT cars.id FROM cars JOIN brands ON brands.id = cars.brand_id
        WHERE cars.is_active = 1 AND cars.category_id = 6
        ORDER BY brands.name, cars.model, cars.id
    """).splitlines()))
    vans, _ = request(guest, "/api/cars.php?category_id=6&per_page=24", 200)
    assert vans["total"] == len(van_ids)
    assert [car["id"] for car in vans["items"]] == van_ids[:24]
    assert all(car["category"] == "Van" and car["image_path"] for car in vans["items"])

    data, _ = request(guest, "/api/cars.php?q=caMRy&brand_id=1&category_id=1&min_price=50", 200)
    assert [car["id"] for car in data["items"]] == [1]
    for query in ("q=%25", "category_id=1000", "brand_id=1000"):
        assert request(guest, "/api/cars.php?" + query, 200)[0]["total"] == 0
    for query in ("sort=bad", "page=0", "per_page=25", "q[]=x",
                  "min_price=1.231", "min_price=90&max_price=50",
                  "min_price=99999999999999999.02&max_price=99999999999999999.01",
                  "pickup_date=" + day(1)):
        assert request(guest, "/api/cars.php?" + query, 422)[0]["code"] == "validation_error"
    request(guest, "/api/cars.php", 405, method="POST")

    for start, end, expected in ((3, 4, 0), (6, 7, 1)):
        query = f"q=Camry&pickup_date={day(start)}&return_date={day(end)}"
        assert request(guest, "/api/cars.php?" + query, 200)[0]["total"] == expected

    details, _ = request(guest, f"/car-details.php?id=1&pickup_date={day(6)}&return_date={day(7)}", 200)
    for name in ("Toyota Camry", "Air conditioning", "Bluetooth", "Cruise control", "/assets/images/toyota-camry.webp"):
        assert name in details
    assert f"/booking.php?car_id=1&amp;pickup_date={day(6)}&amp;return_date={day(7)}" in details
    assert "/assets/images/volkswagen-golf.webp" in request(guest, "/car-details.php?id=10", 200)[0]

    # В изолированной seed-БД временно задаём отсутствующий файл и возвращаем путь.
    sql("UPDATE cars SET image_path = '/assets/images/missing-fixture.webp', updated_at = updated_at WHERE id = 10")
    try:
        assert "Image unavailable" in request(guest, "/car-details.php?id=10", 200)[0]
    finally:
        sql("UPDATE cars SET image_path = '/assets/images/volkswagen-golf.webp', updated_at = updated_at WHERE id = 10")
    request(guest, "/car-details.php?id=14", 404)
    request(guest, "/car-details.php?id[]=1", 400)
    print(f"PASS T17, Q01/Q02/Q05: {total} active cars, {pages} SUV pages, "
          f"{len(van_ids)} vans, filters, HTML parity and details")


def check_quotes(guest):
    """Проверяем полуоткрытый интервал, отмену и границы дат."""
    for car, start, end, available, total in [
        (1, 3, 4, False, None), (1, 6, 7, True, "50.00"),
        (5, 3, 4, True, "95.00"), (1, 2, 3, True, "50.00"),
        (1, 0, 30, False, None),
    ]:
        data = payload(car, start, end)
        quote, _ = request(guest, "/api/availability.php?" + urlencode(data), 200)
        assert (quote["available"], quote["total"], quote["days"], quote["currency"]) == (
            available, total, end - start, "USD"), quote
    for pickup, end, field in [
        (day(-1), day(1), "pickup_date"), (day(0), day(0), "return_date"),
        ("bad", day(1), "pickup_date"), (day(0), day(31), "return_date"),
        (day(0), "", "return_date"),
    ]:
        query = urlencode({"car_id": 1, "pickup_date": pickup, "return_date": end})
        assert field in request(guest, "/api/availability.php?" + query, 422)[0]["fields"]
    request(guest, "/api/availability.php?" + urlencode(payload(14, 0, 1)), 404)
    print("PASS T18/T19: quote, adjacent dates, cancelled booking and 0/30/31-day boundaries")


def check_booking(guest, alice, ben, admin, token):
    """Проверяем цену, видимость чека, повторы и отказы API."""
    request(guest, "/booking.php?car_id=1", 303)
    request(admin, "/booking.php?car_id=1", 403)
    data = payload(1, 6, 8)
    api_booking(guest, "", data, 401)
    api_booking(admin, "", data, 403)
    assert api_booking(alice, "bad", data, 403)["code"] == "invalid_csrf"
    api_headers = {"X-CSRF-Token": token, "Content-Type": "application/json"}
    request(alice, "/api/bookings.php", 415, b"{}", {"X-CSRF-Token": token})
    for body in [b"{", b"[]", b"null"]:
        assert request(alice, "/api/bookings.php", 400, body, api_headers)[0]["code"] == "invalid_json"
    invalid = api_booking(alice, token, {**data, "car_id": "1", "request_key": "short"}, 422)
    assert set(invalid["fields"]) == {"car_id", "request_key"}
    api_booking(alice, token, {**data, "car_id": 14}, 404)
    api_booking(alice, token, {**data, "return_date": day(6)}, 422)

    data["total"] = "1.00"
    data["user_id"] = 2
    created = api_booking(alice, token, data, 201)
    assert created["total"] == "100.00" and created["status"] == "pending" and created["days"] == 2
    assert sql(f"SELECT user_id FROM bookings WHERE id = {created['id']}") == "1"
    verify_history(created["id"], "pending", "100.00")
    assert api_booking(alice, token, data, 200) == created
    assert api_booking(alice, token, {**data, "return_date": day(9)}, 409)["code"] == "request_conflict"
    assert api_booking(alice, token, {**data, "car_id": 2}, 409)["code"] == "request_conflict"
    assert api_booking(alice, token, payload(1, 7, 9), 409)["code"] == "unavailable"
    assert "$100.00 USD" in request(alice, created["confirmation_url"], 200)[0]
    request(ben, created["confirmation_url"], 404)
    quote, _ = request(guest, "/api/availability.php?" + urlencode(data), 200)
    assert not quote["available"] and quote["total"] is None
    print(f"PASS T20/T26/T27: booking #{created['id']}, 100.00 USD, one history row, retry and ownership")


def check_html(alice, token):
    """Отправляем HTML-форму напрямую, без выполнения JS."""
    data = payload(2, 12, 14)
    html, _ = request(alice, f"/booking.php?car_id=2&pickup_date={day(12)}&return_date={day(14)}", 200)
    assert "Estimated total:" in html
    data.update(request_key=hidden(html, "request_key"), csrf_token=token)
    request(alice, "/booking.php", 403, urlencode({**data, "csrf_token": ""}).encode())
    _, headers = request(alice, "/booking.php", 303, urlencode(data).encode())
    receipt = headers["Location"]
    _, headers = request(alice, "/booking.php", 303, urlencode(data).encode())
    assert headers["Location"] == receipt
    info, _ = request(alice, receipt, 200)
    assert "Honda Civic" in info and "$90.00 USD" in info
    verify_history(int(receipt.split("=")[1]), "pending", "90.00")

    invalid = {**data, "request_key": uuid4().hex, "return_date": day(12)}
    html, _ = request(alice, "/booking.php", 422, urlencode(invalid).encode())
    assert "Choose a return date from 1 to 30 nights" in html and day(12) in html
    overlap = {**data, "request_key": uuid4().hex}
    html, _ = request(alice, "/booking.php", 409, urlencode(overlap).encode())
    assert "This car is booked for these dates" in html
    assert sql(f"SELECT COUNT(*) FROM bookings WHERE request_key IN ('{invalid['request_key']}', '{overlap['request_key']}')") == "0"
    print(f"PASS T32: HTML POST and identical retry both 303 to {receipt}; 422/409 no writes")


def check_race(alice, ben, alice_token, ben_token):
    """Два PHP-процесса одновременно ждут блокировку на независимых соединениях."""
    left = payload(10, 18, 20)
    right = payload(10, 18, 20)

    def send(browser, token, data, base):
        headers = {"Content-Type": "application/json", "X-CSRF-Token": token}
        try:
            return 201, request(browser, "/api/bookings.php", 201, json.dumps(data).encode(), headers, base)[0]
        except AssertionError as error:
            details = error.args[0]
            if not isinstance(details, tuple) or len(details) != 4 or details[2] != 409:
                raise
            return 409, json.loads(details[3])["error"]

    # Третье соединение держит машину, пока обе реальные заявки не встанут в очередь.
    blocker = subprocess.Popen(mysql_command() + ["--unbuffered"], stdin=subprocess.PIPE,
                               stdout=subprocess.PIPE, text=True)
    try:
        blocker.stdin.write("START TRANSACTION; SELECT id FROM cars WHERE id = 10 FOR UPDATE;\n")
        blocker.stdin.flush()
        assert blocker.stdout.readline().strip() == "10"
        with ThreadPoolExecutor(2) as pool:
            first = pool.submit(send, alice, alice_token, left, BASE)
            second = pool.submit(send, ben, ben_token, right, OTHER)
            waiting = 0
            try:
                for _ in range(50):
                    waiting = int(sql("""
                        SELECT COUNT(DISTINCT waits.REQUESTING_THREAD_ID)
                        FROM performance_schema.data_lock_waits waits
                        JOIN performance_schema.data_locks locks
                          ON locks.ENGINE_LOCK_ID = waits.REQUESTING_ENGINE_LOCK_ID
                        WHERE locks.OBJECT_NAME = 'cars'
                    """))
                    if waiting == 2:
                        break
                    time.sleep(.05)
                assert waiting == 2, waiting
            finally:
                blocker.stdin.write("COMMIT;\n")
                blocker.stdin.flush()
            responses = dict([first.result(), second.result()])
    finally:
        blocker.stdin.close()
        blocker.wait(timeout=10)
    assert set(responses) == {201, 409} and responses[409]["code"] == "unavailable", responses
    assert sql(f"SELECT COUNT(*) FROM bookings WHERE request_key IN ('{left['request_key']}', '{right['request_key']}')") == "1"
    verify_history(responses[201]["id"], "pending", "80.00")
    print(f"PASS T21: 2 waiting DB connections, HTTP 201/409, one booking #{responses[201]['id']} and history")


def check_rollback(alice, token):
    """Запрещаем только INSERT истории в тестовой БД и проверяем откат всей записи."""
    data = payload(1, 23, 25)
    before = sql("SELECT (SELECT COUNT(*) FROM bookings), (SELECT COUNT(*) FROM booking_status_history)")
    table = f"{DATABASE}.booking_status_history"
    # Заменяем широкое право INSERT точечным для bookings на время теста.
    sql(f"REVOKE INSERT ON {DATABASE}.* FROM {APP_USER}; GRANT INSERT ON {DATABASE}.bookings TO {APP_USER}")
    try:
        assert api_booking(alice, token, data, 500)["code"] == "internal_error"
        assert sql("SELECT (SELECT COUNT(*) FROM bookings), (SELECT COUNT(*) FROM booking_status_history)") == before
    finally:
        sql(f"GRANT INSERT ON {DATABASE}.* TO {APP_USER}; REVOKE INSERT ON {DATABASE}.bookings FROM {APP_USER}")
    print(f"PASS T22: INSERT denied on {table}, HTTP 500, booking and history counts unchanged ({before})")


assert sql("SELECT COUNT(*) FROM bookings") == "7", "Use a fresh, isolated seed database."
guest = client()
alice = login("alice")
ben = login("ben", OTHER)
admin = login("admin")
alice_token = hidden(request(alice, "/booking.php?car_id=1", 200)[0], "csrf_token")
ben_token = hidden(request(ben, "/booking.php?car_id=1", 200, base=OTHER)[0], "csrf_token")
check_catalog(guest)
check_quotes(guest)
check_booking(guest, alice, ben, admin, alice_token)
check_html(alice, alice_token)
check_race(alice, ben, alice_token, ben_token)
check_rollback(alice, alice_token)
