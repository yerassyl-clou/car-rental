# PHP и security v1.1

До любого вывода подключите `require_once __DIR__ . '/../app/bootstrap.php';` с подходящей глубиной пути. JSON endpoints перед require задают `define('DRIVEGO_JSON_REQUEST', true);`. Bootstrap загружает PDO, аутентификацию, HTTP, правила аренды, запускает web-сессию с HttpOnly, SameSite=Lax, strict mode и Secure под HTTPS, устанавливает Almaty для PHP и общий handler. MySQL connection хранит время событий в UTC. Локальный сервер — только для разработки.

`app/config.example.php` — массив `host,port,database,user,password,socket`, `socket` null либо абсолютный путь с приоритетом над TCP. Локальный `app/config.local.php` вне document root и Git. Для production используйте приватную конфигурацию хоста.

| Helper | Интерфейс и поведение |
| --- | --- |
| PDO | `db(): PDO` — переиспользуемое в запросе соединение, utf8mb4, native prepared, associative fetch, исключения |
| Session | `current_user(): ?array` — `id:int,first_name:string,last_name:string,email:string,role:string` из актуальной строки; очищает удалённого пользователя. `sign_in(string $email,string $password):bool` проверяет DB hash, регенерирует ID, устанавливает user_id. `sign_out():void` очищает данные и cookie, уничтожает сессию |
| RBAC | `require_login(bool $json=false):array`, `require_admin(bool $json=false):array`, `require_customer(bool $json=false):array` возвращают текущего пользователя. HTML guest: 303 /login.php; JSON: 401; недостаточная роль: 403 |
| CSRF | `csrf_token():string` выдаёт session token, `verify_csrf(?string $token):bool` безопасно сравнивает, `require_csrf(bool $json=false):void` принимает hidden `csrf_token` либо `X-CSRF-Token` и завершает неверный запрос с 403 |
| HTTP | `h(string $value):string` экранирует HTML, `redirect(string $path,int $status=303):never`, `abort_page(int $status,string $message):never`, `require_method(array $methods,bool $json=false):void`, `request_id(mixed $value):?int` для строковых URL/form ID 1..4294967295 |
| JSON | `json_ok(mixed $data,int $status=200):never`, `json_error(string $code,string $message,int $status,array $fields=[]):never` |
| Rental | `rental_today():DateTimeImmutable`, `rental_date(string $value):?DateTimeImmutable`, `rental_date_errors(string $pickup,string $return,?DateTimeImmutable $today=null):array` с ключами pickup_date/return_date, `rental_nights(DateTimeImmutable $pickup,DateTimeImmutable $return):int`, `rental_total(string $dailyRate,int $nights):string` с исключением на неверную сумму, `can_transition_booking(string $currentStatus,string $newStatus,string $role,bool $ownsBooking,string $pickup,string $return,?DateTimeImmutable $today=null):bool` |

Формы допускают только ожидаемые scalar types. Указывайте разрешённые значения при построении ORDER BY, параметры значений передавайте отдельно. Для owner resources ограничьте SELECT/UPDATE колонкой user_id из сессии и используйте 404 при отсутствии результата. В JS отображайте строки через `textContent`. В SQL ошибки не выводятся пользователю, PHP сохраняет класс исключения и позицию в закрытом логе. Сервер регистрации самостоятельно выставляет роль customer. Сохраняйте POST+CSRF для каждой мутации, включая login и logout. При рендеринге layout задайте `$pageTitle` и `$activePage`, подключите `app/partials/header.php` и `footer.php`; см. [Design](DESIGN.md).

## Пароли и общие проверки форм

Для новой регистрации используйте `password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])`, сохраняйте результат в `users.password_hash` и проверяйте при входе через `password_verify()`. PHP сам генерирует соль и включает её вместе с cost в строку хеша. Seed уже использует bcrypt с cost 12. Пароль регистрации проверяется сервером до хеширования: 12–72 байта по `strlen()`, без нулевого байта, с точным совпадением подтверждения. Сохраняйте пробелы пользователя. Хеш и пароль остаются на сервере, без передачи в JS и логи. Проверка существующих хешей seed остаётся совместимой.

Проверка метода, роли и CSRF обязательна в каждом маршруте мутации. Передавайте ID из сессии и проверенные типы в общую процедурную функцию. Серверные проверки дат, цены, владельца и переходов статуса действуют в HTML и JSON одинаково. Форма передаёт hidden `csrf_token`, JSON-обработчик читает `X-CSRF-Token`. JS предоставляет обратную связь и сохраняет доступные серверные формы. [Маршруты](API.md) · [Стандарты](../CODING_STANDARDS.md)
