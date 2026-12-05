# Маршруты и wire contract v1.1

Эта редакция планирует HTML-путь для каждого основного сценария. Существующие JSON URL, методы и envelope сохраняются. Статусы foundation отмечены в таблице и в [состоянии foundation](../FOUNDATION_STATUS.md).

## HTML

GET рендерит страницу и данные на сервере. Успешный POST с `csrf_token` возвращает 303 на GET результата. При ошибке полей POST возвращает 422 и форму с сообщениями. Конфликт состояния возвращает 409 и объяснение. Перезагрузка после успешной мутации повторяет только GET. Missing/invalid CSRF — 403. Для защищённых HTML страниц guest направляется на `/login.php`, недостаточная роль получает 403. Для ресурса по id с отсутствующим или чужим объектом customer получает 404. Неизвестный метод получает 405. ID — положительный целый, ошибки формы содержат текст рядом с полями.

| URL | Method и доступ | Вход и результат | Владелец / состояние |
| --- | --- | --- | --- |
| `/index.php` | GET все | Home, актуальная выборка featured; форма передаёт даты/категорию на Cars | Danaya / foundation v1 |
| `/cars.php` | GET все | Параметры как у `/api/cars.php`. PHP рендерит результаты, фильтры, сортировку и ссылки страниц с сохранёнными параметрами. Невалидный запрос возвращает 422 с сообщениями рядом с полями | Danaya / каталог planned |
| `/car-details.php` | GET все | `id`; активная машина, ее характеристики, ссылка на бронь; нет машины — 404 | Danaya / planned |
| `/booking.php` | GET/POST customer | GET принимает `car_id` и пару необязательных дат. Обычный POST создаёт бронь и направляет на confirmation. См. правила формы ниже | Danaya / GET foundation stub, POST planned |
| `/confirmation.php` | GET customer | `id`; своя бронь, модель/даты/сумма/статус, ссылка Profile | Danaya / planned |
| `/login.php` | GET/POST все | `email,password,csrf_token`; рабочая сессия и редирект Home | Yerassyl / foundation |
| `/logout.php` | POST authenticated | `csrf_token`; выход и редирект Home | Yerassyl / foundation |
| `/register.php` | GET/POST guest | `first_name,last_name,email,password,password_confirm,csrf_token`; новый customer, сессия, Home. Имена 1–60, email до 254, пароль 12–72 байта, совпадение и уникальность email | Yerassyl / planned |
| `/profile.php` | GET/POST authenticated | Свой профиль и история; `action=update_profile` и first_name,last_name,email; `action=cancel_booking`, booking_id; `action=create_review`, booking_id,rating,comment (до 1000 символов) | Sabit / planned |
| `/admin/index.php` | GET admin | Dashboard, ссылки на разделы и серверные таблицы отчётов. GET `from,to` совпадает с JSON отчётов и работает без JS | Sabit / planned |
| `/admin/cars.php` | GET/POST admin | `action=create\|update\|delete\|archive\|reactivate`; для существующей машины `id`; create/update: brand_id, category_id, model, model_year, seats, transmission, description, daily_rate, image_path, feature_ids[] | Sabit / planned |
| `/admin/categories.php` | GET/POST admin | `action=create\|update\|delete`; `id` для update/delete, `name` для create/update; категория с машинами — 409 | Sabit / planned |
| `/admin/users.php` | GET admin | Список пользователей с количеством броней; без изменения ролей | Sabit / planned |
| `/admin/bookings.php` | GET/POST admin | Список и история; `action=change_status`, `booking_id`, `status`; конфликт состояния — 409 | Sabit / planned |
| `/about.php`, `/contact.php` | GET все | About и рабочий канал через GitHub проекта; локальный черновик допустим с явной пометкой | Yerassyl / v1 layout |

Для cars CRUD проверяйте существование FK, длину/границы по [схеме](DATABASE.md), whitelist transmission и безопасный локальный путь изображения под `/assets/images/` с поддерживаемым расширением; браузерный upload v1 не требуется. Присваивание чужих полей через тело формы исключено явным списком допустимых полей.

## Общая логика HTML и JSON

- **Каталог.** `public/cars.php` и `public/api/cars.php` передают GET в общий разбор фильтров и query-функции из `app/catalog.php`. HTML строит карточки и ссылки страниц, JSON даёт те же элементы и числа для Fetch. Форма имеет обычную кнопку отправки, ссылки ведут на GET каталога.
- **Бронирование.** `POST /booking.php` принимает обычные поля `car_id,pickup_date,return_date,request_key,csrf_token` из формы. Доверяйте только серверному пользователю, актуальной цене из БД и результату проверки доступности. HTML и `POST /api/bookings.php` проверяют customer и CSRF через общие helpers в своём режиме. URL/form ID поступает строкой, JSON ID поступает числом. После приведения типов оба обработчика вызывают общий код `app/booking_create.php` для проверки аренды, обработки request key, блокировки, записи брони и истории. Успех и идентичный повтор дают HTML 303 на `/confirmation.php?id=<id>`. Даты и неверные поля дают 422, неизвестная или неактивная машина 404, конфликт интервала или ключа 409, сбой 500. HTML при 422/409 показывает понятное сообщение и сохраняет допустимые поля без паролей или иных секретов. При повторе того же запроса используйте исходный ключ, новая заявка после изменения параметров получает новый ключ. JS может отправить ту же форму как JSON и перейти по `confirmation_url`, но цена и возможность сохранить бронь не зависят от успешного Fetch предварительной цены.
- **Отчёты.** `public/admin/index.php` и `public/api/admin/reports.php` проверяют admin и используют общий разбор периода и SQL из `app/reports.php`. HTML рендерит таблицы и сообщения для пустого или неверного периода, JS строит график по JSON. Для невалидного периода возвращайте 422 в обоих режимах. Фильтр периода имеет обычную GET-форму.
- **Остальные формы.** Регистрация, login, logout, Profile и Admin CRUD работают через обычные HTML-формы. Клиентские события и диалоги улучшают обратную связь, сервер всегда проверяет запрос. Отключение JS оставляет доступными серверные сценарии. Для графика и живой цены укажите, что это улучшения с JS.

## JSON

Foundation stubs используют 501 `not_implemented` после проверки метода и, где уместно, авторизации/CSRF. Структура для ошибок и успеха одинакова. Все ID, дни, counts и pagination — JSON integers, active/available — boolean, даты — ISO календарные строки, суммы и средние — строки с двумя знаками. На error `fields` — object, значения ошибок строковые, общее отсутствие ошибок полей — `{}`.

```json
{"ok":true,"data":{"items":[],"page":1,"per_page":12,"total":0,"total_pages":0},"error":null}
```

```json
{"ok":false,"data":null,"error":{"code":"validation_error","message":"Check the submitted fields.","fields":{"return_date":"Return must be after pickup."}}}
```

Ошибки: 400 `invalid_json` при нечитаемом JSON или неверном его верхнем уровне, 401 `authentication_required`, 403 `forbidden`/`invalid_csrf`, 404 `not_found`, 405 `method_not_allowed` с Allow, 409 `unavailable`/`request_conflict`, 415 `unsupported_media_type`, 422 `validation_error` по полям, 500 `internal_error`, 501 `not_implemented`. Для JSON используйте HTTP status и envelope вместо HTML-редиректа.

### `GET /api/cars.php` · Danaya · публичный · catalog.js

`q` trim, до 100 символов, регистронезависимый поиск подстроки по brand/model; `category_id`, `brand_id` — положительные ID; `min_price,max_price` — неотрицательные десятичные USD с максимум двумя знаками, min ≤ max. Пустые значения необязательных полей поиска, дат, категории, бренда и цены из GET-форм считаются отсутствующими. Непустые даты `pickup_date,return_date` передаются вместе и проверяются по Business Rules. `sort` — `name_asc` (по умолчанию), `price_asc`, `price_desc`, `year_desc`; устойчивый второй ключ `cars.id ASC`. `page` ≥1 default 1; `per_page` 1–24 default 12. Дальние страницы возвращают пустые items с сохранением totals. Успех 200. Пример `/api/cars.php?sort=price_asc&page=1&per_page=4`.

Каждый item содержит `id,brand_id,brand,category_id,category,model,model_year,seats,transmission,daily_rate,image_path`. Brand/category/model — строки, image_path — локальная строка или null.

### `GET /api/availability.php` · Danaya · публичный · booking.js

Обязательные `car_id,pickup_date,return_date`; inactive/unknown — 404. Пример с датами по актуальному времени `?car_id=1&pickup_date=YYYY-MM-DD&return_date=YYYY-MM-DD`. 200 с `{car_id,pickup_date,return_date,available,days,daily_rate,total,currency}` даже при занятости, где available=false и total=null; currency — `USD`. Валидация дат — 422.

### `POST /api/bookings.php` · Danaya · customer · booking.js

`Content-Type: application/json`, заголовок `X-CSRF-Token` из серверной формы. Body содержит `car_id` (integer), `pickup_date,return_date` (string), `request_key` (случайный token, 32–64 ASCII букв/цифр/дефисов/подчёркиваний). Сервер использует только эти поля для записи, пользователь и сумма берутся из SQL и сессии. Возвращает 201 или 200 при идентичном повторе, data `{id,car_id,pickup_date,return_date,days,daily_rate,total,currency,status,confirmation_url}`. `confirmation_url` имеет форму `/confirmation.php?id=101`. Занятость — 409. Формат ответа и правила повторной отправки одинаковы для refresh и retry.

### `GET /api/admin/reports.php` · Sabit · admin · admin.js

`from,to` — необязательная пара календарных дат в формате ISO с from < to, интервал по дате возврата. Без пары используйте интервал от первого дня текущего месяца до первого дня следующего по Almaty. Пример `?from=2026-01-01&to=2027-01-01`. 200 data `{from,to,currency,popular,revenue,ratings,max_bookings}`; массивы без результатов — `[]`. `popular[]`: car_id, brand, model, booking_count; `revenue[]`: category_id, category, month (YYYY-MM), booking_count, total; `ratings[]`: car_id, brand, model, review_count, average_rating; `max_bookings[]`: category_id, category, max_total. Условия агрегации в [Q07–Q10](../SQL_REQUIREMENTS.md).
