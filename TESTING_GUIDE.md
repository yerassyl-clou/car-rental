# Как проверять DriveGo

Настройте отдельную локальную БД по [README](README.md). Полная матрица с входными данными, ожидаемыми результатами и evidence — [tests/TEST_CASES.md](tests/TEST_CASES.md).

```sh
find app public -type f -name '*.php' -exec php -l {} \;
git diff --check
sh tests/smoke.sh http://localhost:8080
```

Запустите smoke на base перед реализацией. Скрипт проверяет явные 501 foundation. После реализации прогоняйте тесты своего модуля. При интеграции Yerassyl заменяет проверки 501 проверками фактических endpoint responses. Для локальных DB fixture counts используйте следующий запрос:

```sql
SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE();
SELECT COUNT(*) AS users FROM users;
SELECT COUNT(*) AS cars, SUM(is_active) AS active_cars FROM cars;
SELECT COUNT(*) AS bookings FROM bookings;
SELECT COUNT(*) AS reviews FROM reviews;
SELECT COUNT(*) AS history FROM booking_status_history;
```

Ожидание при свежем импорте: 9 таблиц, 3 users, 14 cars / 13 active, 7 bookings, 2 reviews, 15 history.
Для каждого PR фиксируйте дату, точный коммит, версии PHP/MySQL, seed или новые fixture, результат PASS/FAIL/NOT RUN и ссылку на доказательство. Для feature tests используйте отдельную локальную базу и чистые сессии. [Состояние Foundation](docs/FOUNDATION_STATUS.md) фиксирует фактический прогон и известные ограничения.
