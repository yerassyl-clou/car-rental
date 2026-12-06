# DriveGo

DriveGo — учебный сервис аренды автомобилей. Проект включает общий PHP-интерфейс, MySQL, Home, регистрацию и вход с выходом, каталог, бронирование, профиль, административный CRUD и отчёты.

## Запуск с чистого клона

Нужны PHP 8.1+ с `pdo_mysql` и `mbstring`, MySQL 8.0.16+ и Git. Участники создают feature-ветки от актуального `origin/develop` после синхронизации документации. [Порядок работы с ветками](docs/GIT_WORKFLOW.md) Запустите свой локальный MySQL. Под административным аккаунтом локальной БД создайте отдельную схему и пользователя. Замените `choose-a-local-password` своим локальным паролем и используйте его в `app/config.local.php`.

```sh
git clone --branch develop https://github.com/yerassyl-clou/car-rental.git
cd car-rental
php -v
php -r 'foreach (["mbstring", "pdo_mysql"] as $name) { if (!extension_loaded($name)) { fwrite(STDERR, "Missing $name\n"); exit(1); } echo "$name\n"; }'
mysql -u root -p
```

```sql
CREATE DATABASE drivego CHARACTER SET utf8mb4;
CREATE USER 'drivego'@'127.0.0.1' IDENTIFIED BY 'choose-a-local-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON drivego.* TO 'drivego'@'127.0.0.1';
```

```sh
mysql -u root -p drivego < database/schema.sql
mysql -u root -p drivego < database/seed.sql
cp app/config.example.php app/config.local.php
# Укажите host 127.0.0.1, port 3306, database drivego, user drivego и выбранный пароль.
php -S localhost:8080 -t public
```

Откройте [DriveGo локально](http://localhost:8080/). Установки с другими портом или именем БД поддерживаются через [конфигурацию](docs/contracts/PHP_SECURITY.md). Seed предназначен для новой отдельной локальной БД. Для сброса тестов создайте другую пустую БД и повторите импорт.

| Роль | Локальный email | Локальный пароль |
| --- | --- | --- |
| Customer | alice@example.test | `DriveGoDemo2026!` |
| Customer | ben@example.test | `DriveGoDemo2026!` |
| Admin | admin@example.test | `DriveGoDemo2026!` |

Для публичной защиты используйте отдельные сменяемые аккаунты. Держите конфигурацию и пароли окружения вне Git. Document root — `public/`.

## Подготовка к развёртыванию

1. После интеграции модулей выберите хостинг с PHP 8.1+, расширениями `pdo_mysql` и `mbstring` и MySQL 8.0.16+ с InnoDB. PHP должен иметь доступ к базе по приватной сети или сокету. Управляемая MySQL подходит.
2. Укажите `public/` как document root. Для постоянной среды используйте веб-сервер с PHP, например Nginx и PHP-FPM. Проверьте, что PHP получает `HTTPS=on` для HTTPS-запросов, в том числе за доверенным прокси. Это включает атрибут Secure у cookie. Проверьте права записи каталога сессий и доступность закрытого журнала PHP.
3. Создайте базу с `utf8mb4`. На чистой базе импортируйте `database/schema.sql` под отдельной учётной записью с правами на DDL. Для обновления существующей базы сделайте резервную копию и примените согласованные миграции. Приложению выдайте `SELECT, INSERT, UPDATE, DELETE` только на его схему и ограничьте подключения хостом приложения.
4. Скопируйте `app/config.example.php` в `app/config.local.php` на хосте. Укажите адрес, пользователя и пароль приложения. Храните этот файл вне Git и ограничьте его чтение пользователем PHP. Для публичной среды создайте временные demo-аккаунты с отдельными паролями. Если учебный seed импортирован в среду защиты, замените пароли всех seed-аккаунтов до открытия доступа и выдайте данные преподавателю приватно.
5. После публикации откройте HTTPS URL из другой сети. Проверьте вход под обеими ролями, Secure/HttpOnly/SameSite у cookie, выход, доступ преподавателя и 404 для `/app/config.local.php` и `/database/schema.sql`. Проверьте, что преподаватель может открыть согласованную среду проверки БД через консоль хостинга или другой приватный канал.

Фактическое развёртывание выполняется после интеграции и итоговой проверки.

## Разработка

- [Индекс документации и задачи](docs/README.md)
- [Ветки и PR](docs/GIT_WORKFLOW.md)
- [Локальные проверки](TESTING_GUIDE.md) и [выпускная регрессия](docs/INTEGRATION_REVIEW.md)
- [Инструкции для агентов](AGENTS.md)
- [Обязательные правила кода](docs/CODING_STANDARDS.md) и [руководство по защите](docs/DEFENSE_GUIDE.md)
