# Sabit — evidence (Profile / Admin / Reports)

## Окружение прогона

- Дата: 2026-12-05 (D по Asia/Almaty). База ветки: `endterm-foundation-v1` = `06a5070` = `origin/develop`. Ветка `feature/admin-profile`, результаты относятся к head PR.
- PHP 8.5.11 CLI (`PHP_CLI_SERVER_WORKERS=4 php -S localhost:8080 -t public`), MySQL 26.10.0 (Homebrew), Google Chrome headless через Playwright (только для браузерных проверок, в репозиторий не входит).
- Отдельная БД `drivego_sabit` и пользователь с `SELECT, INSERT, UPDATE, DELETE`. Перед каждым набором — новый импорт `schema.sql` + `seed.sql`. Проверка импорта: 9 таблиц, 3 users, 14 cars / 13 active, 7 bookings, 2 reviews, 15 history.

## Команды и итог

| Проверка | Команда | Итог |
| --- | --- | --- |
| PHP lint | `find app public -type f -name '*.php' -exec php -l {} \;` | PASS, 0 ошибок |
| Пробелы в diff | `git diff --check` | PASS |
| JS синтаксис | JavaScriptCore `checkSyntax()` для `admin.js`, `profile.js` | PASS |
| Foundation smoke (до и после изменений) | `sh tests/smoke.sh http://localhost:8080` | PASS (обе ветки) |
| Сценарии модуля | `DB_CMD="mysql -u root drivego_sabit" sh tests/admin-profile/run.sh http://localhost:8080` | PASS, 192 проверки |
| Браузер JS off / JS on / адаптивность | Playwright + Chrome, 26 проверок | PASS 26/26 |
| ROLLBACK при сбое истории | ручная проверка (ниже) | PASS |
| Лог PHP-сервера | поиск warning/notice/deprecated/fatal | 0 записей (кроме намеренного теста ROLLBACK) |

## Тест-кейсы

| ID | Что сделано | Ожидание | Факт | Статус |
| --- | --- | --- | --- | --- |
| T23 | Alice меняет имя на Alicia; пустое имя + `not-an-email`; email Ben; POST без CSRF | 303 и запись в БД; 422 с текстом под полями; 422 «already used»; 403 | Как ожидалось, `users.first_name = 'Alicia'`, email не изменён | PASS |
| T23 | Alice отменяет #1 (confirmed, pickup D+3); повтор; отмена completed #3 | 303, `cancelled`, история `actor=1 confirmed→cancelled`; 409; 409 | История 15 → 16, повторы ничего не меняют | PASS |
| T23 | Ben: rating 0 на #6; пустой комментарий; корректный отзыв 5; повтор; #4 (есть отзыв); #2 (pending) | 422, 422, 303, 409, 409, 409 | Reviews 2 → 3, на #6 ровно 1, профиль показывает «Reviewed: 5/5» | PASS |
| T24 | Категория: create «Test Minivan», duplicate, пустое имя, rename, delete SUV (есть машины), delete id=999, delete временной | 303, 422, 422, 303, 409, 404, 303 | Категорий снова 6 | PASS |
| T24 | Машина: невалидная форма (brand 999, пустая модель, год 1800, мест 12, `turbo`, rate 0, `../../app/config.local.php`) | 422, 7 сообщений у полей, без записи | Машин по-прежнему 14 | PASS |
| T24 | Машина: create (rate 88.5, features 1,3, лишнее поле `is_active=0`), edit (99.99, feature 2), DELETE | 303 / 303 / 303 | `88.50, is_active=1` (лишнее поле проигнорировано), 2 → 1 feature, после DELETE 0 cars и 0 car_features | PASS |
| T24 | DELETE Tucson #3 (2 брони) → Archive → Reactivate; `?edit=999` | 409 «Archive it instead», затем 303 / 303; 404 | `is_active 0 → 1`, брони Tucson сохранены (2) | PASS |
| T24 | Stale pending #7: completed; status=pending; booking 999; cancelled; completed #4 → cancelled | 409, 422, 404, 303, 409 | После 409 у #7 1 строка истории; после отмены `actor=3 pending→cancelled` | PASS |
| T24 | Confirm с пересечением: фикстура #8 (Alice, Civic, D+6..D+8, pending) пересекается с #2 | 409 «overlaps», #2 остаётся pending | Как ожидалось; после отмены #8 confirm #2 → 303 | PASS |
| T24 | Конкуренция: сессия MySQL держит `cars.id=2 FOR UPDATE` 3 с, две сессии admin одновременно подтверждают #2 | Оба запроса ждут ≥1.5 с, один 303, второй 409, одна строка `confirmed` | Как ожидалось | PASS |
| T24 | ROLLBACK: приложение под MySQL-пользователем без INSERT на `booking_status_history`, admin отменяет #7 | 500 с общим текстом, бронь не изменена | HTTP 500 «The request could not be completed», #7 `pending`, история 15, лог: `PDOException (profile.php:211)` без SQL/данных. Конфиг восстановлен, пользователь удалён | PASS |
| T25 | Users (Q04) | Alice 4, Ben 3, admin 0 | Совпало | PASS |
| T25 | API и HTML отчётов за [D−45, D+10) | Q07 Tucson 2 / Camry 1 / Corolla 1; Q08 SUV 375.00, Sedan 76.00 (по месяцам); Q09 Tucson 4.50 (2); Q10 SUV 225.00, Sedan 76.00 | JSON совпал строка в строку, HTML показывает 4.50 / 375.00 / 225.00 | PASS |
| T25 | Период 2000-01-01…2000-02-01; from > to; только from; `from=bad`; без параметров | 4 пустых массива и «No data» ×4; 422 `validation_error`; 422; 422 HTML; 200 (текущий месяц) | Как ожидалось | PASS |
| T27 | Ben: `confirmation.php?id=1`, отмена #1 Alice; Alice: отзыв на #6 Ben; admin: отмена чужой #2 через `/profile.php` | 404 / 404 / 404 / 404, данные не изменились | #1 confirmed, #2 pending, reviews 2, история 15 | PASS |
| T28 | 1440, 1280, 768, 390, 360 px: 5 админ-страниц + профиль | Нет горизонтального скролла страницы | 0 px после исправления (таблицы прокручиваются в `.table-wrap`) | PASS |
| T28 | Tab по Admin → Cars | Видимый фокус | `outline: solid` у каждого элемента | PASS |
| T28 | Консоль браузера | Нет исключений JS | 0 исключений (4xx в консоли — намеренные негативные проверки) | PASS |
| T29 | Категория `O'Neil & <i>A&B</i>`, отзыв `O'Neil & <b>A&B</b>` | Выводится как текст | В HTML `O&#039;Neil &amp; &lt;i&gt;…`, сырого `<i>` нет | PASS |
| T33 | JS выключен: профиль, invalid email (422), отмена #1, отзыв, Admin под Alice (403), CRUD категории, таблицы отчётов, пустой период, отмена #7 | Всё работает обычными формами | 10/10 | PASS |
| T34 | JS включён: loading → success, график = таблица Popular, пустой период без перезагрузки + URL, проверка периода в браузере, сетевая ошибка, confirm (отказ / согласие), ошибка поля машины, 409 статуса, проверка имени в браузере | Как в описании | 9/9 | PASS |
| T35 | Самопроверка diff и `EXPLANATION.md` | Процедурный код, русские комментарии, читаемый SQL | Выполнено, см. [EXPLANATION.md](EXPLANATION.md) | PASS |

Скриншоты: [tests/admin-profile/screenshots/](../../tests/admin-profile/screenshots/). 01–02 профиль Alice и Ben, 03 отчёты с графиком, 04 Q04, 05 бронь 409 + история, 06–07 CRUD, 08 мобильный 390px, 09 отчёты без JS.

## Покрытие требований Endterm

| ID | Требование | Где реализовано | Доказательство |
| --- | --- | --- | --- |
| E1.6 | Разные права customer/admin | `require_admin()` на всех `public/admin/*` и API; профиль `require_login()` | run.sh «доступ по ролям»: гость 303/401, Alice 403, POST Ben → 403 |
| E3.1c | Профиль | `public/profile.php`, `update_profile()` | T23, T33 |
| E3.4 | Полный CRUD | Категории и машины: create/read/update/delete + archive; брони: смена статуса | T24 |
| E4.4 | INSERT/SELECT/UPDATE/DELETE | INSERT cars/categories/reviews/history, UPDATE users/cars/bookings, DELETE categories/cars/car_features | T23, T24 |
| E4.5 | ≥8 нетривиальных запросов | Модуль: Q04, Q06–Q10 + категории/машины с COUNT и подзапросом + запрос пересечений (вместе с Q01–Q03/Q05 у Danaya) | T25 |
| E4.6 | Multi-table JOIN | Q06 (4 таблицы), Q09 (4 таблицы), Q07/Q08/Q10 | T23, T25 |
| E4.7 | LEFT JOIN | Q04, `get_categories()`, `get_admin_cars()`, Q06 + reviews | T25 (admin 0) |
| E4.8 | Подзапросы | Коррелированный подзапрос `active_count` в `get_admin_cars()` (будущие pending/confirmed брони машины) — колонка «Active» в Admin → Cars. Q03 NOT EXISTS — у Danaya | run.sh: Civic 1, Camry 1, Model 3 0, RAV4 0 |
| E4.9 | COUNT/AVG/SUM/MAX | Q04/Q07 COUNT, Q08 SUM, Q09 AVG, Q10 MAX | T25 |
| E4.10 | GROUP BY/HAVING | Q04, Q07–Q10, HAVING в Q09 | T25 |
| E4.11 | Фильтр по нескольким условиям | Q07–Q10: статус + период; запрос пересечений: машина + статус + даты + id | T24, T25 |
| E4.12 | Даты и статистика | Период по `return_date`, Q08 по месяцам `DATE_FORMAT` | T25 |
| E4.13 | ≥3 JOIN + агрегаты | Q04, Q07, Q08, Q09, Q10 | T25 |
| E4.14 | Транзакция | `change_booking_status()`: car lock → booking FOR UPDATE → UPDATE + history → COMMIT/ROLLBACK; create/update/delete машины | T24 (конкуренция, ROLLBACK) |
| E4.15 | Результаты SQL в UI | Profile, Users, Bookings, Dashboard, Cars, Categories | Скриншоты 01–09 |
| E5.1 | ≥3 JS-функции | Отчёты Fetch + график, confirm-диалоги, проверка форм и счётчик | T34 |
| E5.2 | Изменение DOM | `fillTable()`, `drawChart()`, `showFieldError()` | T34 |
| E5.3 | События | `submit` форм, `input` комментария, `DOMContentLoaded` | T34 |
| E5.4 | Проверка в браузере | Профиль, отзыв, период | T34 |
| E5.5 | Фильтрация без перезагрузки | Период отчётов через Fetch, без reload | T34 |
| E5.6 | Сообщения и confirm | flash success, ошибки 409/422, `confirm()` перед удалением, архивом, статусом, отменой | T33, T34 |
| E5.7 | JS на реальных данных | Данные из MySQL через API | T34 |
| E6.1 | ≥2 Fetch | Модуль: Fetch отчётов (второй и третий — каталог и доступность у Danaya) | T34 |
| E6.2 | PHP ↔ JS JSON | `json_ok()` / `json_error()` ↔ `response.json()` | T25, T34 |
| E6.3 | PHP JSON endpoint | `GET /api/admin/reports.php` | T25 |
| E6.4 | Loading/success/empty/error | `showReportStatus()` | T34 |
| E6.5 | Частичное обновление | 4 таблицы и график без перезагрузки | T34 |
| E7.5 | Права на сервере | `require_admin`, `require_login`, CSRF на всех POST | E1.6, T23 (403 без CSRF) |
| E7.6 | Только свои данные | `get_bookings($user['id'])`, `create_review` с `user_id`, `change_booking_status(..., true)` | T27 |

## Ограничения

- Пересечение при confirm проверено фикстурой (#8 вставлена SQL). В обычной работе создание брони Danaya не даёт сделать вторую активную бронь на те же даты, так что через UI такую пару не получить.
- Отзывы видны только автору в профиле («Reviewed: N/5») и в отчёте Q09. Публичный вывод на странице машины — зона Danaya.
- Загрузка файлов фото не входит в v1 (по API.md): `image_path` — путь к локальному файлу в `/assets/images/`.
- Smoke foundation ещё ждёт 501 от `api/cars` и `api/availability` (Danaya). Для отчётов smoke проверяет только 401/403, поэтому он не конфликтует с этой веткой.
- Скриншоты сделаны на свежем seed 2026-12-05, даты в них относительные (D±N).

## Интеграционная перепроверка, 2026-12-05

Прогон на снимке `5be9025` с интеграционными исправлениями Profile/Admin/Reports. PHP 8.5.11, MySQL 8.4.11, Google Chrome 158 через Playwright. Для HTTP/SQL и браузера использовались разные временные БД с отдельными импортами и локальный PHP-сервер.

| ID | Итог | Наблюдение |
| --- | --- | --- |
| T23, T27 | PASS | Изменение своего профиля, отмена и один отзыв с проверкой БД. Чужие ресурсы возвращают 404 без изменения статуса, истории или отзыва. Неверный рейтинг возвращает 422, отсутствие CSRF — 403. Профиль отклоняет некорректный UTF-8, управляющие символы и имя из одних пробелов. При одновременном выборе одного email получены 303 и 422, в БД один такой email. |
| T24 | PASS | Реальный DELETE свободной машины и её характеристик, архив машины с историей, отклонение недопустимых переходов и подтверждения при пересечении. Два подтверждения #2 вернули 303 и 409, одно событие истории. При запрете `INSERT` только в `booking_status_history` отмена #2 вернула 500. Бронь осталась `confirmed`, все 19 строк истории сохранились, у #2 остались прежние события `NULL → pending` и `pending → confirmed`. |
| T24, дополнительные отказы | PASS | Оба POST машины, CREATE и UPDATE, вернули 422 после конкурентного удаления выбранной категории. Одновременное создание одинаковых категорий дало 303 и 422, повтор названия при UPDATE дал 303, два DELETE дали 303 и 404. Скалярный `feature_ids` вернул 422, обе исходные отметки и строки связей сохранились. Слишком длинный путь и неподдерживаемый подкаталог отклонены, локальный `/assets/images/cars/car.v2.AVIF` принят как допустимый формат. |
| T25 | PASS | Q04 — Alice 4, Ben 3, admin 0. Q07–Q10 совпали в JSON и HTML. Q08 проверен дважды. Обычный seed дал SUV 375.00 за ноябрь, а перемещение возврата #4 на 2 декабря дало SUV 225.00 за ноябрь и 150.00 за декабрь. Sedan 76.00 сохранился в обоих прогонах. Пустой период даёт четыре пустых массива, массивы вместо дат возвращают 422. |
| T28 | PASS | Profile и пять страниц Admin проверены при 360, 390, 768, 1280 и 1440 px. Горизонтального переполнения страницы нет, Tab показывает фокус на ссылке пропуска, Enter приводит к `#main`. Проверены 29 локальных ссылок и CSS/JS, все вернули 200. В профиле `aria-describedby` указывает на существующую ошибку и снимается при её удалении. |
| T33 | PASS | С отключённым JS отправлены формы профиля, отмены, отзыва, создания, изменения и удаления категории и машины. Таблицы показали seed-период и пустой период. Клиент получил 403 при открытии Admin. |
| T34 | PASS | Fetch отчётов показал загрузку, обновление, пустой результат и сетевой отказ. График обновился по JSON без навигации. После исправления периода исчезли сообщения HTML 422. Задержанный старый запрос не заменил новый отчёт. |
| T35 | PASS / NOT RUN | Ревью кода и обновление `EXPLANATION.md` выполнены. Устная защита не проводилась. |

Логи локального прогона лежат в `/tmp/drivego-adminqa.oyPApH/` (`http-integrated-same.log`, `http-integrated-split.log`, `target.log`, `rollback.log`, `browser.log`). PHP lint прошёл на 35 файлах.
