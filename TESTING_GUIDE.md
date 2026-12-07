# Как проверять DriveGo

Настройте отдельную локальную БД по [README](README.md). Полная матрица с входными данными, ожидаемыми результатами и evidence — [tests/TEST_CASES.md](tests/TEST_CASES.md).

```sh
find app public -type f -name '*.php' -exec php -l {} \;
git diff --check
sh tests/smoke.sh http://localhost:8080
```

Запускайте smoke сразу после импорта schema и seed. Скрипт проверяет общие страницы, сессию и права, ответы каталога, доступности и отчётов, а также отказ гостю и запросу бронирования без CSRF. Затем прогоняйте тесты модулей из `tests/core/`, `tests/catalog/` и `tests/admin-profile/` на отдельных тестовых схемах или после нового импорта. Для локальных DB fixture counts используйте следующий запрос:

```sql
SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE();
SELECT COUNT(*) AS users FROM users;
SELECT COUNT(*) AS cars, SUM(is_active) AS active_cars FROM cars;
SELECT COUNT(*) AS bookings FROM bookings;
SELECT COUNT(*) AS reviews FROM reviews;
SELECT COUNT(*) AS history FROM booking_status_history;
```

Ожидание при свежем импорте: 9 таблиц, 3 users, 101 cars / 100 active, 7 bookings, 2 reviews, 15 history.
Для каждого PR фиксируйте дату, точный коммит, версии PHP/MySQL, seed или новые fixture, результат PASS/FAIL/NOT RUN и ссылку на доказательство. Для feature tests используйте отдельную локальную базу и чистые сессии. [Состояние Foundation](docs/FOUNDATION_STATUS.md) фиксирует фактический прогон и известные ограничения.

## Проверка перед защитой

Для каждого PR повторите основной сценарий с JavaScript, отключённым в браузере, и перезагрузкой страницы. Для форм проверьте валидный запрос и хотя бы один отказ сервера. Затем включите JS, повторите AJAX-сценарии модуля и проверьте статус Fetch, JSON и обновление DOM в Network. График и живая предварительная цена дополняют серверные таблицы и формы.

Приложите к PR фактические результаты T31–T35 из [сценариев](tests/TEST_CASES.md) и собственный `EXPLANATION.md`. Сверьте примеры с реальным PHP/JS/SQL и проговорите жизненный цикл основной операции. [Обязательные правила кода](docs/CODING_STANDARDS.md) · [Руководство по защите](docs/DEFENSE_GUIDE.md)
