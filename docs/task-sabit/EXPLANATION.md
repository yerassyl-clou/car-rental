# Sabit — объяснение модуля Profile / Admin / Reports

Модуль даёт клиенту личный кабинет (данные, история броней, отмена, отзывы), а администратору — управление машинами и категориями, список пользователей, модерацию броней и отчёты по SQL. Все страницы — обычный PHP с формами, JS только улучшает работу (подтверждения, проверки, график).

## Файлы

| Файл | Что делает |
| --- | --- |
| [app/profile.php](../../app/profile.php) | Профиль, Q06 `get_bookings()`, транзакция `change_booking_status()`, отзывы, общие помощники форм (`post_text`, `field_error`, flash) |
| [app/admin.php](../../app/admin.php) | CRUD категорий и машин, архив, Q04 `get_users_with_booking_counts()`, история статусов |
| [app/reports.php](../../app/reports.php) | Период `report_period()`, Q07–Q10, `get_reports()` |
| [public/profile.php](../../public/profile.php) | Страница профиля, POST `update_profile`, `cancel_booking`, `create_review` |
| [public/admin/index.php](../../public/admin/index.php) | Dashboard: GET-форма периода и 4 HTML-таблицы отчётов |
| [public/admin/cars.php](../../public/admin/cars.php), [categories.php](../../public/admin/categories.php) | CRUD |
| [public/admin/users.php](../../public/admin/users.php) | Q04 |
| [public/admin/bookings.php](../../public/admin/bookings.php) | Все брони (Q06), история, смена статуса |
| [public/api/admin/reports.php](../../public/api/admin/reports.php) | JSON API отчётов |
| [public/assets/js/admin.js](../../public/assets/js/admin.js) | Fetch отчётов, таблицы, график, confirm |
| [public/assets/js/profile.js](../../public/assets/js/profile.js) | confirm отмены, проверка форм, счётчик символов |
| `public/assets/css/{profile,admin}.css` | Стили модуля |
| [tests/admin-profile/run.sh](../../tests/admin-profile/run.sh) | 192 автоматические проверки HTTP + MySQL |

Каждая страница начинается одинаково: `bootstrap.php` (PDO, сессия, helpers) → `require_method()` → `require_login()` / `require_admin()` → для POST `require_csrf()`.

## SQL-запросы

| ID | Функция | Тип | Что показывает | Seed-результат |
| --- | --- | --- | --- | --- |
| Q04 | `get_users_with_booking_counts()` | `users LEFT JOIN bookings`, `COUNT(bookings.id)`, `GROUP BY` | Admin → Users | Alice 4, Ben 3, admin **0** |
| Q06 | `get_bookings(?int $userId)` | `bookings JOIN users JOIN cars JOIN brands` (+ `LEFT JOIN reviews`), `ORDER BY pickup_date DESC, id DESC` | Profile и Admin → Bookings | Alice 5,1,7,3; Ben 2,4,6; admin видит 7 |
| Q07 | `report_popular()` | 3 таблицы, `COUNT`, `GROUP BY`, `WHERE status IN (...)` + даты | Popular cars + график | Tucson 2, Camry 1, Corolla 1 |
| Q08 | `report_revenue()` | 3 таблицы, `COUNT`, `SUM`, `GROUP BY` категория + месяц | Revenue | SUV 375.00 суммарно за период, Sedan 76.00. Если даты возврата Tucson в разных месяцах, SUV занимает две строки (225.00 и 150.00) |
| Q09 | `report_ratings()` | 4 таблицы, `AVG`, `COUNT`, `HAVING COUNT(*) >= 2` | Average rating | Tucson 4.50 (2 отзыва) |
| Q10 | `report_max_bookings()` | 3 таблицы, `MAX(total)`, `GROUP BY` | Largest booking | SUV 225.00, Sedan 76.00 |

Ещё два агрегата в интерфейсе: `get_categories()` (категории `LEFT JOIN cars` + `COUNT`, у Van 0) и `get_admin_cars()` (машины `LEFT JOIN bookings` + `COUNT` — по нему видно, какую машину можно удалить).

**Подзапрос** в `get_admin_cars()`: `(SELECT COUNT(*) FROM bookings AS upcoming WHERE upcoming.car_id = cars.id AND status IN ('pending','confirmed') AND return_date > :today) AS active_count`. Он коррелированный: внутренний SELECT выполняется для каждой машины и ссылается на `cars.id` внешнего запроса. В Admin → Cars колонка «Active»: Civic 1, Camry 1, Model 3 0 (бронь отменена), RAV4 0 (stale pending уже в прошлом).

Период отчётов: `return_date >= :from AND return_date < :to`. Для seed это `from = D−45`, `to = D+10`.

## Жизненный цикл 1: «форма → проверка доступа → транзакция статуса → SQL → ответ»

Пример: админ подтверждает бронь 2 на странице Bookings.

1. **Форма.** В строке брони обычная `<form method="post">` с полями `action=change_status`, `booking_id`, `status` и скрытым `csrf_token`. JS (`confirmBeforeSubmit`) спрашивает «Change the status…?».
2. **Проверка доступа.** [bookings.php](../../public/admin/bookings.php): `require_method` → `require_admin()` (роль из БД, не из формы) → `require_csrf()` (токен из сессии). Статус из белого списка `confirmed/completed/cancelled`, иначе 422.
3. **Транзакция** в `change_booking_status($id, $status, $admin, false)`:
   1. `BEGIN`.
   2. `SELECT car_id FROM bookings` — узнаём машину.
   3. `SELECT id FROM cars WHERE id = ? FOR UPDATE` — **блокируем строку машины первой**. Вторая операция с этой машиной (другой админ, создание брони) ждёт нашего COMMIT.
   4. `SELECT ... FROM bookings WHERE id = ? FOR UPDATE` — актуальное чтение статуса и дат.
   5. Проверка владельца (`$ownsBooking`): клиент и страница профиля работают только со своими бронями, иначе `not_found` → 404.
   6. `can_transition_booking()` из `app/rental.php` проверяет правила: pending → confirmed/cancelled; confirmed → cancelled до pickup; confirmed → completed начиная с return. Нельзя → `invalid` → 409.
   7. Для `confirmed` ищем пересечение с **другими** активными бронями этой машины: `status IN ('pending','confirmed') AND pickup_date < :return AND return_date > :pickup AND id <> :id`. Есть → `conflict` → 409.
   8. `UPDATE bookings SET status` + `INSERT INTO booking_status_history (old_status, new_status, actor_user_id)`.
   9. `COMMIT`. При любом исключении — `ROLLBACK` (обе записи отменяются).
4. **Ответ.** Успех → `set_flash()` + `303 Location: /admin/bookings.php` (обновление страницы не повторит POST). Ошибка → та же страница с сообщением и кодом 404/409/422.

Отмена клиентом идёт по тому же пути: [profile.php](../../public/profile.php) вызывает `change_booking_status($id, 'cancelled', $user, true)`.

## Жизненный цикл 2: «период → SQL → HTML-таблица или JSON → график»

1. **Без JS.** GET `/admin/index.php?from=…&to=…`. PHP вызывает `report_period()` (формат дат, обе даты, from < to; пусто → текущий месяц). Ошибка → 422 и текст под полем. Иначе `get_reports()` выполняет Q07–Q10, и PHP выводит 4 таблицы через `h()`. Пустой результат → «No data for this period.»
2. **С JS.** `admin.js` перехватывает submit (`handleReportSubmit`), проверяет даты и вызывает `loadReports()`:
   - статус «Loading reports…», кнопка выключена;
   - `fetch('/api/admin/reports.php?from=…&to=…')` → PHP проверяет admin, тот же `report_period()` и тот же `get_reports()` → `json_ok()` возвращает `{ok, data, error}`;
   - JS проверяет `response.ok` и `body.ok`, затем `fillTable()` перерисовывает 4 таблицы, а `drawChart()` строит полосы по Q07 (ширина = count / max × 100%). Текст вставляется через `textContent`;
   - 4 состояния: loading, success, empty («No bookings between…»), error (сообщение сервера 422 или `catch` при сетевой ошибке).
3. HTML и JSON используют одни и те же функции, поэтому числа в таблицах и на графике совпадают.

## Проверенные отказы (покажу на защите)

| Отказ | Как обработан | Тест |
| --- | --- | --- |
| Ben отменяет бронь Alice #1 | `WHERE` по брони + сравнение `user_id` с сессией → 404, статус не меняется | T27 |
| Админ завершает stale pending #7 | `can_transition_booking` → false → 409, в истории по-прежнему 1 строка. Затем отмена #7 разрешена: 303 и новая строка истории | T24 |
| Подтверждение брони с пересечением дат | запрос пересечений → 409 | T24 |
| Два админа одновременно подтверждают #2 | блокировка машины: один 303, второй 409, в истории одна строка | T24 |
| Удаление машины с бронями / категории с машинами | `COUNT` перед DELETE → 409, предлагаем архив; FK `RESTRICT` — страховка в БД | T24 |
| Рейтинг 0, пустой комментарий, второй отзыв | `validate_review` → 422; повтор → 409 (+ `UNIQUE(booking_id)` в БД) | T23 |
| Форма без CSRF | `require_csrf()` → 403 | T23 |
| Клиент открывает Admin / API отчётов | `require_admin()` → 403 HTML / 403 JSON `forbidden`; гость → 303 / 401 | E1.6 |
| Сбой INSERT истории | ROLLBACK, общий 500, бронь не изменилась | ручная проверка (evidence) |

## Ответы на вопросы преподавателя

- **JOIN vs LEFT JOIN.** `JOIN` оставляет только строки с совпадением в обеих таблицах (Q06: бронь всегда имеет пользователя и машину). `LEFT JOIN` сохраняет все строки левой таблицы, даже без пары справа. В Q04 admin без броней остаётся с `COUNT(bookings.id) = 0`. `COUNT(*)` дал бы 1, потому что посчитал бы строку с NULL.
- **Подзапрос.** Запрос внутри запроса. В `active_count` он отдельно считает только будущие активные брони, а основной `COUNT(bookings.id)` считает все. Двумя `COUNT` в одном `GROUP BY` с разными условиями это сделать сложнее.
- **WHERE vs HAVING.** `WHERE` фильтрует строки до группировки (статус, период). `HAVING` фильтрует группы после подсчёта: в Q09 `HAVING COUNT(*) >= 2` оставляет машины, у которых минимум 2 отзыва.
- **Агрегаты.** `COUNT` — Q04/Q07, `SUM` — Q08, `AVG` — Q09, `MAX` — Q10. В Q08 нет JOIN с `car_features`: одна бронь превратилась бы в несколько строк, и SUM умножился бы.
- **FK и ограничения.** `cars.category_id → categories.id ON DELETE RESTRICT`: MySQL не даст удалить категорию с машинами. `bookings.car_id` тоже RESTRICT, поэтому машину с бронями мы архивируем (`is_active = 0`), и история остаётся. `car_features` — `CASCADE`: связи удаляются вместе с машиной. `UNIQUE(reviews.booking_id)` — один отзыв на бронь. `CHECK` в истории разрешает только допустимые пары статусов.
- **Владелец брони.** Пользователь берётся только из сессии (`require_login()` читает его из БД). id брони из формы проверяется: в профиле `user_id` брони должен совпасть с id из сессии, иначе 404. 404, а не 403, чтобы не подтверждать, что чужая бронь существует.
- **SQL injection / XSS.** Все значения идут через `prepare()` и параметры `:name`. Имя таблицы в `row_exists()` — только из белого списка. Вывод в HTML через `h()` (`htmlspecialchars`), в JS через `textContent`. Тест: категория `O'Neil & <i>A&B</i>` выводится как текст.
- **Почему транзакция и блокировка.** Без `FOR UPDATE` два админа могли прочитать `pending` одновременно и оба записать историю. Блокировка машины выстраивает операции в очередь, и второй видит уже новый статус.

## Что показать на защите (порядок)

1. Alice → Profile: история (Q06), отмена #1 → flash, статус cancelled.
2. Ben → попытка отменить #1 (через DevTools сменить `booking_id`) → 404.
3. Ben → отзыв на #6 с rating 0 → ошибка поля, затем корректный отзыв.
4. Admin → Users: admin с 0 бронями (Q04, LEFT JOIN).
5. Admin → Dashboard: период D−45…D+10, 4 таблицы + график, Network → `reports.php` JSON. Пустой период → empty. Выключить JS → те же таблицы.
6. Admin → Bookings: #7 → completed → 409, история не изменилась; #7 → cancelled → новая строка в истории.
7. Admin → Cars: удалить Camry → 409 → Archive; создать и удалить временную машину.
8. Код: `change_booking_status()` в [app/profile.php](../../app/profile.php) и Q04/Q09 в [app/admin.php](../../app/admin.php) / [app/reports.php](../../app/reports.php).
