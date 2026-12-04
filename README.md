# DriveGo

DriveGo — учебный сервис аренды автомобилей. Foundation включает общий PHP-интерфейс, MySQL, новый Home и рабочий вход/выход на локальных аккаунтах. Статус страниц и функций перечислен в [Foundation status](docs/FOUNDATION_STATUS.md).

## Запуск с чистого клона

Нужны PHP 8.1+ с `pdo_mysql`, MySQL 8.0.16+ и Git. Для текущей локальной ветки выполните `git switch chore/endterm-foundation` в существующем рабочем дереве. Для опубликованной foundation-ветки до merge выполните `git fetch origin chore/endterm-foundation`, затем `git switch -c chore/endterm-foundation --track origin/chore/endterm-foundation`. После merge проверенный base для новых задач — `endterm-foundation-v1`. Запустите свой локальный MySQL. Под административным аккаунтом локальной БД создайте отдельную схему и пользователя. Замените `choose-a-local-password` своим локальным паролем и используйте его в `app/config.local.php`.

```sh
git clone https://github.com/yerassyl-clou/car-rental.git
cd car-rental
php -v
php -m | grep '^pdo_mysql$'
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

## Разработка

- [Индекс документации и задачи](docs/README.md)
- [Ветки и PR](docs/GIT_WORKFLOW.md)
- [Локальные проверки](TESTING_GUIDE.md)
- [Инструкции для агентов](AGENTS.md)
