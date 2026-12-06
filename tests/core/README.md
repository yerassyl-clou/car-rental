# Проверки core

1. Подготовьте отдельную БД по [README](../../README.md) и запустите PHP с document root `public/`. Для HTTP и проверки строк используйте одну и ту же конфигурацию MySQL. Скрипт добавляет четыре учебных аккаунта на прогон.
2. Запустите `sh tests/core/auth.sh http://localhost:8080`. Он сначала прогонит smoke маршрутов и действующих JSON API, затем отправит HTML-формы, сверит статусы и проверит пароль, роль и число строк через PDO.
3. Для браузерных проверок установите Playwright в отдельный каталог и используйте установленный Chrome. Передайте третий аргумент, если нужны снимки. Скрипт создаёт два дополнительных учебных аккаунта.

```sh
test_tools=$(mktemp -d)
npm install --no-audit --no-fund --prefix "$test_tools" playwright
NODE_PATH="$test_tools/node_modules" node tests/core/browser.cjs http://localhost:8080 /tmp/drivego-screenshots
```

4. Для T16 запустите второй PHP-сервер из отдельной копии проекта. В её `app/config.local.php` укажите отсутствующий локальный сокет MySQL. Выполните `sh tests/core/database-error.sh http://localhost:18081`. Проверьте в закрытом логе PHP строку `DriveGo error: PDOException (database.php:…)`. Обычный тестовый сервер может продолжать работать со своей БД.

[Результаты и границы проверок](../../docs/task-yerassyl/evidence.md)
