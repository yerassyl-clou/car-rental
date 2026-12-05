# Danaya — каталог и бронирование

`feature/catalog-booking` от актуального `origin/develop`, PR в `develop`. Ссылка на main нужна для чтения. Foundation даёт Home v1, общую навигацию, настоящий SQL, seeded users и роль customer. Полный каталог, quote, booking и confirmation ожидают реализации.

## Старт

Прочитайте [CODING_STANDARDS.md](../CODING_STANDARDS.md), [DEFENSE_GUIDE.md](../DEFENSE_GUIDE.md), [AGENTS](../../AGENTS.md), [workflow](../GIT_WORKFLOW.md), [ownership](../FILE_OWNERSHIP.md), [architecture](../ARCHITECTURE.md), [foundation status](../FOUNDATION_STATUS.md), [design](../contracts/DESIGN.md), [database](../contracts/DATABASE.md), [PHP/security](../contracts/PHP_SECURITY.md), [business rules](../contracts/BUSINESS_RULES.md), [API](../contracts/API.md), [Q01–Q03/Q05](../SQL_REQUIREMENTS.md), [Endterm](../ENDTERM_CHECKLIST.md) и [tests](../../tests/TEST_CASES.md). Проверьте свою ветку и актуальность `origin/develop` по workflow. С чистого клона настройте отдельную БД, импортируйте schema/seed, заполните config, запустите PHP и войдите Alice/Ben по [README](../../README.md). Для подтверждения и конкурентного теста создавайте записи через свой endpoint. Profile от Sabit потребуется только в финальной интеграции.

Перед изменениями выполните `sh tests/smoke.sh http://localhost:8080` на foundation. В завершённой ветке используйте свои сценарии: smoke base ожидает 501 для незавершённых API.

## Deliverables

1. `public/index.php` ведёт в реальные Cars с датами. `public/cars.php` и `public/api/cars.php` используют `app/catalog.php` для prepared JOIN, NOT EXISTS и whitelist сортировки Q01/Q03/Q05. PHP рендерит cards, totals, фильтры, сортировку и ссылки страниц для обычного GET без JS. Покажите reset и восстанавливаемое состояние URL. В `public/assets/js/catalog.js` используйте Fetch, обновляйте DOM и обрабатывайте loading/success/empty/error без перезагрузки. Обработайте отмену или устаревание более раннего запроса.
2. `public/car-details.php`: id, активная машина, Q01/Q02, фото или fallback, доступные характеристики, ссылка в booking. `public/booking.php` принимает car_id и даты, требует customer. `public/api/availability.php` и `public/assets/js/booking.js` реализуют Fetch Q03 и серверную цену. Пограничные даты отражаются рядом с полями. Клиентская quote устаревает при смене дат.
3. `public/booking.php` принимает обычный POST, а `public/api/bookings.php` — JSON POST. Оба проверяют роль и CSRF и вызывают одну функцию в `app/booking_create.php`, которая выполняет транзакцию по [протоколу](../contracts/BUSINESS_RULES.md): car lock, current read, повторная проверка ставки/доступности, бронь и history одной транзакцией. На повторный request key возвращайте исходную запись; конфликт интервала — 409. Проверьте CSRF и customer role сервером.
4. `public/confirmation.php` загружает запись по id и owner из сессии. Покажите receipt и ссылки; чужая запись возвращает 404. Оформите mobile и доступные формы CSS модуля.
5. Используйте `db():PDO`, `require_customer(bool $json=false):array`, `require_csrf(bool $json=false):void`, `json_ok(mixed $data,int $status=200):never`, `json_error(string $code,string $message,int $status,array $fields=[]):never`, `rental_date_errors(string $pickup,string $return,?DateTimeImmutable $today=null):array`, `rental_nights(DateTimeImmutable $pickup,DateTimeImmutable $return):int`, `rental_total(string $dailyRate,int $nights):string` и `h(string $value):string`.

## Границы и готовность

Разрешены пути Danaya из [ownership](../FILE_OWNERSHIP.md): Home/Cars/Details/Booking/Confirmation, три API, два сервиса, модульные CSS/JS, car assets, `tests/catalog/**`, `docs/task-danaya/evidence.md`. За пределами задачи schema/seed, общая разметка и auth, Profile/Admin/Reports. Новые изображения размещайте в `public/assets/images/cars/` и сообщайте источники Yerassyl для общей attribution.

Acceptance: Q01–Q03/Q05 отображаются; seed даёт 13 активных авто и Q05 страницы 9/4 затем 3; обычная бронь создаёт историю; чужое подтверждение закрыто; overlap, invalid dates, retry и race проверены. Покройте T17–T22, T26–T27 и T28 для своих страниц, E1.5, E3.3, E3.6, E4.5–E4.15, E5.1–E6.5 и E7.6. Коммиты: каталог, booking/confirmation, тесты. PR включает файлы, SQL, HTTP/DB evidence, mobile и известные ограничения. Для защиты покажите Fetch, Q03 и одну успешную запись при двух конкурентных заявках.

## Beginner-level код и подготовка к защите

Добавьте короткие русские комментарии в новый код и свои файлы foundation, включая Home, каталог, Details, Booking, Confirmation и API. Пройдите T32, T34 и T35. Покажите GET с фильтрами и POST брони без JS, затем два Fetch и динамические состояния с включённым JS.

Создайте `docs/task-danaya/EXPLANATION.md`. Укажите основные функции и Q01–Q03/Q05. Объясните «форма → PHP → проверка → SQL → ответ» и «событие → Fetch → PHP → SQL → JSON → DOM». Подготовьте ответы про NOT EXISTS, проверку цены, два одновременных запроса, COMMIT/ROLLBACK и повтор запроса.

PR готов после выполнения всего объёма, проверки читаемости кода и SQL, русских комментариев, серверной валидации, защиты и тестов в обоих режимах JS. Включите `EXPLANATION.md` и будьте готовы объяснить операции по своему коду. [Критерии PR](../GIT_WORKFLOW.md#pr-участника-и-интеграция)
