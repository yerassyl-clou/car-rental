# Сценарии DriveGo

Владельцы: Y — Yerassyl, D — Danaya, S — Sabit. Foundation выполняется на свежей БД. Для мутаций в ветках подготовьте отдельный экземпляр seed, D означает дату импорта. PASS фиксируется только после проверки. Evidence по UI/SQL сохраняйте в локальном отчёте команды, в PR добавляйте фактические статусы и версию окружения без cookies/секретов.

## Foundation

| ID / owner | Условия, данные и действия | Ожидание | Endterm | Факт / evidence |
| --- | --- | --- | --- | --- |
| T01 Y | Запустить сервер; открыть Home/Cars/About/Contact/Login/Register, stylesheet/hero/logo и 4 legacy/static private пути | 200 публичные GET и imagery; 404 старый HTML/JS и приватные app/database | E1.2/E1.3/E9.3 | См. [run record](../docs/FOUNDATION_STATUS.md), tests/smoke.sh |
| T02 Y | Новая БД, импорт schema/seed; SELECT schema counts и fixture counts | 9 tables, 14 cars, 3 users, 7 bookings, 2 reviews, 15 history | E3.3/E4.1–E4.3/E9.2 | См. run record |
| T03 Y | Guest cookie, GET login, POST Alice/валидный пароль с токеном; открыть Home/Profile | 303 Home, новый session id; nav Profile и logout | E3.1b/E3.5/E7.7 | tests/smoke.sh |
| T04 Y | В отдельной сессии POST известный email/неверный пароль и неизвестный email; валидный CSRF | Ошибка входа, доступ Profile не появился, содержание ошибки общее | E3.2/E7.8 | tests/smoke.sh (неверный пароль), неизвестный email NOT RUN |
| T05 Y | Guest открывает /profile.php,/booking.php,/confirmation.php,/admin/index.php | 303 /login.php на каждом | E1.6/E7.5 | tests/smoke.sh |
| T06 Y | Alice открывает Admin; Admin открывает Admin и Profile и затем Booking | 403 у Alice, 200 Admin/Profile у admin, 403 admin→Booking | E1.6/E7.5 | tests/smoke.sh |
| T07 Y | Войти Alice, POST logout с токеном, снова GET Profile | 303 Home, cookie удалён, Profile снова 303 | E3.1b/E7.7 | tests/smoke.sh |
| T08 Y | POST logout без токена при валидной сессии, затем GET logout | 403/405 и сессия действует | E7.8/E7.9 | tests/smoke.sh |
| T09 Y | Просмотреть активное дерево public/app, искать browser storage/password в JS и скрытых assets | SQL используется для credentials и ролей; legacy auth отсутствует | E7.2/E7.7 | tests/smoke.sh |
| T10 Y | GET api/cars и availability; guest POST bookings/admin report; customer GET admin report и POST bookings без CSRF | 501 public stubs; 401 guest; 403 customer на admin и missing CSRF; единый JSON envelope | E3.7/E6.3/E7.5 | tests/smoke.sh |
| T11 Y | PHP lint и code review binding/escaping в app/auth.php, app/http.php, public/index.php | Нет синтаксических ошибок, данные и SQL команды разделены, поля HTML экранированы | E7.1/E7.4 | См. run record |
| T12 Y | Тестовые PHP helpers: текущая дата, 30/31 дней, цена 0.01×3; статусы до pickup/после return | 30 допустимо, 31 отклоняется, 0.03; только разрешённые переходы | E3.6/E4.2 | См. run record |
| T16 Y | Отдельный PHP процесс с недоступной тестовой БД; отправить валидную форму login | 500 с общим сообщением; нет SQL/credentials/stack в HTML | E3.7 | См. run record |

## Feature ветки

| ID / owner | Условия, данные и действия | Ожидание | Endterm | Статус / evidence к сбору |
| --- | --- | --- | --- | --- |
| T13 Y | Заход guest, register Taylor Demo с новым email, matching 12+ byte password | Home и active session, DB customer и валидный hash | E3.1a/E7.2 | NOT RUN, SQL role/hash + HTTP |
| T14 Y | Register с отсутствующим именем, malformed email, duplicate seed email, short pass, mismatch, отсутствующим CSRF | Field errors по каждому из 5, 403 CSRF, таблица неизменна | E3.2/E5.4/E7.3 | NOT RUN, UI и row count |
| T15 Y | Зарегистрироваться с лишним полем role=admin, войти; открыть admin | Роль customer, admin 403 | E3.5/E7.5 | NOT RUN, DB и HTTP |
| T17 D | GET Cars и сочетание Q05; сменить страницу, неизвестный фильтр, 1→2, пустая Van, отключить запрос в локальном браузере | 13 active, Q05 ids 9,4 затем 3; loading/success/empty/error с DOM и без reload | E1.5/E4.11/E5.1–E6.5 | NOT RUN, Network/DOM |
| T18 D | Запросить Camry [D+3,D+4), [D+6,D+7); Model 3 [D+3,D+4) | false, true, true соответственно | E4.8/E4.12/E6.1 | NOT RUN, Q03 JSON |
| T19 D | Quote/booking: past, equal, malformed, 31 days, missing return, затем сегодня и +30 | 422 по каждому неверному полю, допустимые boundary dates проходят | E3.6/E7.8/E8.2 | NOT RUN, network |
| T20 D | Alice бронирует свободный Camry [D+6,D+8) с валидным ключом; body содержит лишний total=1.00; открыть confirmation | 201 pending 100.00, ровно одна история; confirmation показывает server price | E3.6/E4.14/E6.2 | NOT RUN, JSON, SELECT + UI |
| T21 D | Две независимые сессии Alice/Ben и SQL connections параллельно POST для незанятого интервала Golf, разные ключи | Одна 201, вторая 409, один record/history | E4.14/E8.3 | NOT RUN, HTTP pair + SQL |
| T22 D | В изолированной тестовой БД у app user есть право INSERT booking, отсутствует INSERT history; создать бронь | 500 с общим ответом, rollback, обе таблицы без новых записей | E4.14/E8.3 | NOT RUN, logs, counts |
| T23 S | Alice редактирует профиль; Alice отменяет 1; Ben создаёт отзыв на 6 и повторяет; попытка rating 0 | Изменение своего профиля, atomic cancel; отзыв один, bad rating отклонён | E3.1c/E3.4/E4.14/E7.6 | NOT RUN, row/history и UI |
| T24 S | Admin создаёт/меняет/удаляет временную категорию и машину; архивирует машину с историей; пытается завершить pending, отменяет stale pending id=7 | Реальный DELETE свободных записей; ограничения FK; 409 запрещённого статуса; разрешённая отмена с историей | E3.4/E4.4/E4.14 | NOT RUN, CRUD snapshots |
| T25 S | Открыть users и reports по [D−45,D+10), затем интервал без результатов | Q04/Q07–Q10 по SQL_REQUIREMENTS, пустые массивы и понятный UI | E4.5–E4.15/E6.2/E6.4 | NOT RUN, SQL/JSON/UI |
| T26 D | Повторить T20 с тем же key и затем изменить дату с тем же key | Первый retry 200 и тот же id, изменённый retry 409, количество строк прежнее | E3.6/E4.14 | NOT RUN, concurrency log |
| T27 D/S | Ben пытается открыть confirmation Alice, отменить её бронь и оставить отзыв | Отказ 404 и отсутствие изменений | E7.6/E8.3/E8.4 | NOT RUN, statuses/counts |

## Интеграция

| ID / owner | Условия, данные и действия | Ожидание | Endterm | Статус / evidence |
| --- | --- | --- | --- | --- |
| T28 Y/D/S | Desktop 1440/1280, tablet 768, mobile 390/360; keyboard skip, focus, submit; проверить scroll и console | Читаемая верстка, 0 horizontal overflow, routes/assets 200, видимый focus | E1.4/E2.1–E2.5 | Foundation Home: [визуальная проверка](visual/README.md); модульные экраны NOT RUN |
| T29 Y/D/S | Проверить SQL binding и whitelist, вывести обычные `O'Neil` и `A&B` через PHP/JS, ввести неизвестный sort | Литеральные строки в UI, неизвестный sort отклоняется, inputs не строят SQL или DOM markup | E7.1/E7.4 | NOT RUN, review + DOM |
| T30 Y | После merge feature PR чистая БД, пройти Home→Бронь→Profile→Admin, 3 отказа, deployment check после утверждения владельцем | Все Endterm сценарии связаны, regression закрыт, проверенный HTTPS URL, доступ владельца к DB setup | E1.1/E8.1–E8.5/E9.1–E9.6 | NOT RUN, integration report |

## Progressive Enhancement и защита

Это дополнительные требования команды. Проверки feature-веток отмечены NOT RUN до реализации. Для тестов выключайте JavaScript в браузере и перезагружайте страницу. Для проверки AJAX включите JavaScript и повторите нужные действия с открытым Network. Мутации выполняйте в отдельной seed-БД.

| ID / owner | Условия, данные и действия | Ожидание | Связь с Endterm | Статус / evidence к сбору |
| --- | --- | --- | --- | --- |
| T31 Y | JS выключен. Зарегистрировать пользователя с валидным паролем, войти и выйти. Проверить 11, 12, 72 и 73 байта пароля регистрации, несовпадение и отсутствующий CSRF. Регистрировать два тестовых аккаунта с одинаковым допустимым паролем и проверить алгоритм/cost через `password_get_info()` | Валидные формы работают, ошибки и CSRF блокируют запись. Два разных хеша bcrypt cost 12, seed-вход и проверка обоих новых паролей успешны | E3.1a/E3.1b/E3.2/E7.2/E7.3/E7.9 | NOT RUN, UI, HTTP и проверка метаданных без вывода пароля/хеша |
| T32 D | JS выключен. Открыть Cars, применить Q05, сменить страницу, открыть Details. Отправить обычный POST брони с валидными датами, повторить POST с прежним ключом, проверить некорректные даты и пересечение | Q05 даёт те же данные, что JSON. Действительный POST и идентичный повтор ведут 303 на одно confirmation. Серверная цена и история совпадают. Ошибки 422/409 без лишних записей | E1.5/E3.6/E4.14/E7.3 | NOT RUN, UI, HTTP и запись/история в тестовой БД |
| T33 S | JS выключен. Под customer изменить профиль, отменить собственную будущую бронь и создать допустимый отзыв. Под admin выполнить CRUD и выбрать seed-период отчётов, затем пустой период. Открыть Admin под customer | Формы и серверные таблицы работают, админский 403 сохраняется. Числа таблиц соответствуют Q04/Q07–Q10 и JSON API, пустой период понятен | E3.1c/E3.4/E4.5–E4.15/E7.5/E7.6 | NOT RUN, HTML и сравнение с seed |
| T34 D/S | Снова включить JS. Изменить фильтры, запросить quote и построить отчёт. Проверить loading, success, empty и ошибку запроса | Как минимум Fetch каталога и доступности используют живой PHP JSON. Каталог обновляет DOM без reload, график использует данные отчёта, ошибка показывает понятное сообщение | E5.1–E6.5 | NOT RUN, Network и DOM |
| T35 Y/D/S | Ревью своего diff и принадлежащих файлов foundation вместе с `EXPLANATION.md`. Каждый объясняет функцию, запрос, один отказ и жизненный цикл операции | Процедурный код и читаемый SQL, короткие русские комментарии присутствуют. Серверные проверки, транзакции и ограничения сохранены. Объяснение соответствует фактическому коду | Командная приёмка, E3/E4/E7/E8 | NOT RUN, ссылки на функции, SQL и запись в PR |
