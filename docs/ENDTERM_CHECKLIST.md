# Endterm — требования, аудит и показ

Итог локального ревью поверх develop (`5be9025`) на 5 декабря 2026 года — 66 PASS, 0 FAIL и 1 NOT RUN. Колонки Midterm и Foundation сохраняют исходный план. В правой колонке указана оценка проверенной версии с интеграционными исправлениями. [Доказательства и границы проверки](INTEGRATION_REVIEW.md)

Источник — `endterm_web.docx`, все три страницы сверены. База Midterm — `main`, `f9817c74ec1474b1d5c343b1d97c9fc28ffa7e8e`: 11 HTML, CSS style/catalog/admin, JS seed/storage/auth/main/profile/admin/validation, logo и пустой каталог машин. Прототип использовал браузерное хранилище, 8 машин, внешние фото и имитацию отправки Contact. На момент аудита открытых PR и тегов не найдено. Y — Yerassyl, D — Danaya, S — Sabit. Foundation означает базовый артефакт с указанной проверкой; planned/partial означают, что полный приёмочный сценарий ждёт feature ветку.

| ID | Требование | Midterm | Foundation → целевое | Владелец, реализация | Проверка и показ | Локальное ревью |
| --- | --- | --- | --- | --- | --- | --- |
| E1.1 | Полностью рабочий сайт | Частично, UI-прототип | Partial | Y/D/S, все PHP routes | T30, весь путь Home→Profile→Admin | PASS |
| E1.2 | 8–10 связанных страниц/секций | 11 HTML | Partial, 11 основных PHP routes, часть stub | Y/D/S, shared nav и модули | T01/T30, открыть связанный путь | PASS |
| E1.3 | Общие navigation/header/main/footer | Повторялись между страницами | Foundation | Y, app/partials | T01/T28, сравнить гостя и admin | PASS |
| E1.4 | Единый responsive дизайн | Базовые CSS | Foundation Home; прочие страницы partial | Y/D/S, style.css и module CSS | T28, desktop/tablet/mobile | PASS |
| E1.5 | Search/filter/sort/pagination | Клиентские поиск и фильтры | Planned | D, /api/cars.php | T17/T18, совместить фильтры и листать | PASS |
| E1.6 | Customer/admin с разными правами | Клиентские роли | Foundation ACL; рабочие интерфейсы planned | Y/S, auth.php и Admin | T05/T06/T23, сравнить доступ | PASS |
| E2.1 | Валидная семантика HTML | Частично | Partial | Y/D/S, main/nav/header/footer и страницы | T28, landmarks и HTML review | PASS |
| E2.2 | Переиспользуемый CSS | Общие правила частично | Foundation | Y, style.css | T28, общие поля и buttons | PASS |
| E2.3 | Desktop/mobile responsiveness | Базовая | Foundation Home, полная проверка planned | Y/D/S, module CSS | T28, 360/768/1440 | PASS |
| E2.4 | Доступные формы, подписи, навигация | Базовые labels | Partial | Y/D/S, PHP views | T28, keyboard, labels, errors | PASS |
| E2.5 | Изображения/таблицы/списки | Внешние фото, таблицы admin | Partial | D/S, cars/details/admin | T23/T28, alt, fallback и таблица | PASS |
| E3.1a | Регистрация | storage | Planned | Y, register.php | T13/T14, создать customer | PASS |
| E3.1b | Вход и выход | storage | Foundation | Y, login/logout | T03/T07, сессия и очистка | PASS |
| E3.1c | Профиль | storage | Planned | S, profile.php | T23, профиль и история | PASS |
| E3.2 | Серверная валидация и ошибки | Отсутствовали | Partial | Y/D/S, формы и JSON | T04/T08/T14/T19, invalid/missing | PASS |
| E3.3 | Динамика из БД | Отсутствовала | Foundation Home и auth; модули partial | Y/D/S, PDO | T02/T17/T23, реальные fixture rows | PASS |
| E3.4 | Полный CRUD основных сущностей | storage | Planned | S, admin cars/categories; D bookings create, S status | T20/T23/T24, CRUD и архив | PASS |
| E3.5 | Сессии и RBAC | Клиентский state | Foundation | Y, auth.php | T03/T05–T07, guards | PASS |
| E3.6 | Бизнес-логика аренды | Клиентская имитация | Shared rules foundation, транзакции planned | D/S, booking_create и admin | T19–T24, даты/стоимость/переходы | PASS |
| E3.7 | Invalid request/DB errors | Без DB | Foundation обработчик; модульные ошибки planned | Y/D/S, http.php | T08/T10/T16/T19, 403/405/500/422 | PASS |
| E4.1 | ≥8 связанных таблиц | Отсутствовали | Foundation, 9 | Y, schema.sql | T02, SELECT information_schema | PASS |
| E4.2 | PK/FK/integrity | Отсутствовали | Foundation | Y, schema.sql | T02/T12, ограничения | PASS |
| E4.3 | Реалистичные тестовые данные основных сущностей | 8 машин | Foundation | Y, seed.sql | T02, даты и статусы | PASS |
| E4.4 | INSERT/SELECT/UPDATE/DELETE | Только storage | Planned полный UI | D/S, booking/create и admin | T20/T23/T24, CRUD | PASS |
| E4.5 | ≥8 нетривиальных запросов | Отсутствовали | Planned Q01–Q10 | D/S, services | T17/T18/T25, показать SQL/UI | PASS |
| E4.6 | Multi-table JOIN | Отсутствовал | Foundation Home; planned Q01/Q02/Q06 | D/S | T17/T23, детали/история | PASS |
| E4.7 | LEFT JOIN | Отсутствовал | Planned Q04 | S, users.php | T25, admin count 0 | PASS |
| E4.8 | Subqueries | Отсутствовали | Planned Q03 | D, availability.php | T18, соседние даты | PASS |
| E4.9 | COUNT/AVG/SUM/MAX | Отсутствовали | Planned Q04/Q07–Q10 | S, reports | T25, ожидаемые агрегаты | PASS |
| E4.10 | GROUP BY/HAVING | Отсутствовали | Planned Q07–Q10 | S, reports | T25, HAVING count ≥2 | PASS |
| E4.11 | Multi-condition filter/sort | JS storage | Planned Q05 | D, cars | T17, сочетание условий | PASS |
| E4.12 | Date queries и статистика | SQL отсутствовал | Planned Q03/Q07–Q10 | D/S, availability и reports | T18/T25, выбрать даты | PASS |
| E4.13 | ≥3 aggregate joins | Отсутствовали | Planned Q04/Q07–Q10 | S, reports/users | T25, counts/sums/avg/max | PASS |
| E4.14 | Транзакция/консистентность | Отсутствовала | Contract, planned runtime | D/S, booking services | T20–T22/T24, race/rollback | PASS |
| E4.15 | Результаты SQL используются в UI | Отсутствовали | Home partial, planned module queries | D/S, screens/API | T17/T18/T25, UI и SQL | PASS |
| E5.1 | ≥3 функциональных JS features | Storage JS | Planned | D/S, catalogue/quote/chart | T17/T20/T25, живые данные | PASS |
| E5.2 | DOM updates | Были | Planned для DB UI | D/S, module JS | T17/T25, DOM без reload | PASS |
| E5.3 | Event handling | Был | Planned в модулях | D/S, module JS | T17/T24, input/submit/click | PASS |
| E5.4 | Client validation | Была | Partial | Y/D/S, формы | T14/T19/T23, ошибки полей | PASS |
| E5.5 | Dynamic search/filter/sort без reload | JS storage | Planned | D, catalog.js | T17, Network и список | PASS |
| E5.6 | Success/error и confirmation dialogs | Были примеры | Planned полноценные | D/S, booking/admin | T20/T24, подтверждение/ошибка | PASS |
| E5.7 | JS на реальных данных | Только storage | Planned | D/S, JSON | T17/T20/T25, данные БД | PASS |
| E6.1 | ≥2 Fetch/XHR | Отсутствовали | Planned | D, Cars и Availability | T17/T18, два Fetch | PASS |
| E6.2 | PHP↔JS JSON | Отсутствовал | Envelope foundation, exchange planned | D/S, endpoints | T10/T17/T20/T25, Network | PASS |
| E6.3 | ≥1 PHP JSON endpoint | Отсутствовал | Foundation stubs, реальные planned | D/S, public/api | T10/T17, status и response | PASS |
| E6.4 | Loading/success/empty/error | Частично в JS | Planned | D/S, module JS | T17/T25, четыре состояния | PASS |
| E6.5 | Частичное обновление без reload | Было на storage | Planned на SQL | D, catalog.js | T17, обновление cards | PASS |
| E7.1 | Prepared statements | Отсутствовали | Foundation login/role, обязательны в модулях | Y/D/S, PDO | T11/T29, review параметров | PASS |
| E7.2 | Безопасный password hash | Браузерные данные | Foundation seed/login, register planned | Y, auth.php | T02/T13, hash и login | PASS |
| E7.3 | Input validation/sanitization | JS | Partial | Y/D/S, server validations | T04/T14/T19/T23 | PASS |
| E7.4 | SQL injection/XSS protection | Частично HTML/JS | Helpers foundation; module review planned | Y/D/S, bindings/h/textContent | T11/T29, review и обычные строки | PASS |
| E7.5 | Серверный доступ к операциям | Отсутствовал | Foundation | Y/S/D, auth + routes | T05/T06/T10 | PASS |
| E7.6 | Доступ только к своим данным | Storage | Planned | D/S, confirmation/profile | T23/T27, Alice против Ben | PASS |
| E7.7 | Session/logout | Storage | Foundation | Y, bootstrap/auth/logout | T03/T07, cookie access | PASS |
| E7.8 | Invalid/unauthorized тесты | Клиентский guide | Foundation suite; module planned | Y/D/S | T04/T05/T08/T10/T27 | PASS |
| E7.9 | Дополнительный CSRF всех mutations | Отсутствовал | Foundation helpers, новые формы planned | Y/D/S | T08/T10, 403 | PASS |
| E8.1 | ≥10 тестов | Старый guide | Foundation матрица 30 | Y/D/S, TEST_CASES | T30, evidence | PASS |
| E8.2 | Valid/invalid/missing/boundary | Частично | Foundation матрица, module execution planned | Y/D/S | T03/T04/T08/T19 | PASS |
| E8.3 | Business/DB/permissions | Только storage | Partial | Y/D/S | T02/T06/T20–T25 | PASS |
| E8.4 | 3 ошибки/edge cases с объяснением | Частично | Готов план защиты | Y/D/S | T08/T19/T27, см. ниже | PASS |
| E8.5 | Исправление критичных ошибок | Не проверено | Planned gate | Y, integration | T30, regression и closing fixes | PASS |
| E9.1 | Полный PHP/HTML/CSS/JS | Нет PHP | Partial | Y/D/S, public/app | T30, clean clone | PASS |
| E9.2 | Schema + seed или migrations | Отсутствовали | Foundation | Y, database | T02, fresh import | PASS |
| E9.3 | Assets/libs | Logo/внешние фото | Foundation локальные, module assets planned | Y/D, ASSETS | T01/T28 | PASS |
| E9.4 | Deployment и доступная DB-среда | Не проверено | Alwaysdata, PHP и MariaDB | Y, production | T30, HTTPS, обе роли, MariaDB через SSH и инструкция показа | PASS · [Приёмка](PRODUCTION_REVIEW.md) |
| E9.5 | Setup и аккаунты | Client-only | Foundation | Y, README | T02/T03/T06 | PASS |
| E9.6 | История вклада | Git Midterm | Foundation история, feature PR planned | Y/D/S, Git workflow | T30, коммиты каждого | PASS |

Midterm дополнительно: first/last/email/password/confirm и уникальность — T13/T14; login→Home/nav — T03/T01; profile/edit/history — T23; подтверждение T20; 6–8 автомобилей T02/T17; admin content T24; минимум пять validation errors T14; desktop/tablet/mobile и общий footer T28.

Инженерная оценка после проверки Alwaysdata — **67/67**. Устная часть проверяется на защите. [Отчёт](PRODUCTION_REVIEW.md)

## Дополнительные критерии команды

Все официальные разделы 1–9 действуют в полном объёме. Команда также проверяет beginner-level код, русские комментарии в новых и принадлежащих участнику существующих файлах, работу серверных сценариев без JS и свой `EXPLANATION.md`. AJAX, DOM и JSON в разделах 5–6 проверяются отдельно с включённым JS. Состояние новых командных проверок записывается в [T31–T35](../tests/TEST_CASES.md). [Правила кода](CODING_STANDARDS.md) · [Руководство по защите](DEFENSE_GUIDE.md)

## Порядок защиты

1. Yerassyl: [README](../README.md) / T02 → вход Alice и admin → auth.php/PDO/roles → T03/T06/T08. Покажите понятный отказ при отсутствующем CSRF и новый успех после обновления формы.
2. Danaya: Cars → network JSON → Q01/Q03/Q05 → details Q02 → Booking/Confirmation. T19 для equal/reversed dates, T21 для одинаковых интервалов двух клиентов, T20 для цены и атомарной пары booking/history.
3. Sabit: Profile/History → Q06 → Admin Users Q04 → reports Q07–Q10 и четыре UI агрегата. T27 показывает 404 при запросе чужой брони; T24 показывает отказ перехода и неизменившуюся историю.
4. Каждый готовит краткое объяснение на русском своих файлов, тестов, SQL, ограничений и коммитов. Используйте [SQL](SQL_REQUIREMENTS.md) для параметров и seed expectations.
