# Sabit — профиль и администрирование

`feature/admin-profile` от актуального `origin/develop`, PR в `develop`. Ссылка на main нужна для чтения, общая база уже даёт auth, ACL, seed и layout; Profile, Admin, Reviews и Reports ожидают реализации.

## Старт

Прочитайте [CODING_STANDARDS.md](../CODING_STANDARDS.md), [DEFENSE_GUIDE.md](../DEFENSE_GUIDE.md), [AGENTS](../../AGENTS.md), [workflow](../GIT_WORKFLOW.md), [ownership](../FILE_OWNERSHIP.md), [architecture](../ARCHITECTURE.md), [foundation status](../FOUNDATION_STATUS.md), [design](../contracts/DESIGN.md), [database](../contracts/DATABASE.md), [PHP/security](../contracts/PHP_SECURITY.md), [business rules](../contracts/BUSINESS_RULES.md), [API](../contracts/API.md), [Q04/Q06–Q10](../SQL_REQUIREMENTS.md), [Endterm](../ENDTERM_CHECKLIST.md) и [tests](../../tests/TEST_CASES.md). С чистого клона проверьте ветку и актуальность `origin/develop`, настройте отдельный MySQL, импортируйте schema/seed, конфигурацию, запустите PHP и войдите Alice/Ben/admin по [README](../../README.md). Тестируйте seed записи напрямую через свои экраны без ожидания booking endpoint Danaya.

Перед изменениями выполните `sh tests/smoke.sh http://localhost:8080` на foundation. В завершённой ветке используйте свои сценарии: smoke base ожидает 501 для незавершённых API.

## Deliverables

1. `public/profile.php`, `app/profile.php`: собственные данные, редактирование имени/email, Q06 история, отмена до pickup, отзывы к своим completed. Alice может отменить бронь 1, Ben не может; Ben может оставить 1 отзыв на id=6, id=4 уже имеет отзыв. Проверяйте owner при каждом запросе. Валидируйте рейтинг 1–5, комментарий до 1000 символов, email и CSRF. Статус и роль из табличных данных, а не из свободного поля.
2. `public/admin/{index,cars,categories,users,bookings}.php`, `app/admin.php`: require_admin в каждой entrypoint; CREATE/READ/UPDATE/DELETE категорий и машин, выбор существующих бренда/характеристик, архив машины с бронями. При UPDATE/DELETE машины используйте car lock. Покажите пользователя и count через Q04, бронирования и историю через Q06. Формы профиля и админа используют обычный POST и поля из API с проверками роли/владельца, CSRF и серверной валидацией.
3. В транзакции смены статуса получите car_id, заблокируйте car, затем current read booking, перепроверьте owner/роль, даты и переход, проверьте конкурирующие блокировки при confirm, запишите history и commit. Stale pending id=7 допустимо отменить админу. Пользовательские отмены используют тот же lock protocol.
4. `app/reports.php` и `public/api/admin/reports.php`: Q07–Q10, дата и параметры API. `public/admin/index.php` рендерит HTML-таблицы по обычному GET с теми же функциями из `app/reports.php`. `public/assets/js/admin.js` загружает отчёты Fetch и обновляет график с доступными подписями и обработкой loading/empty/error. Суммы не размножайте JOIN на features. Оформите формы с feedback и confirmation для разрушительных действий, добавьте модульные CSS/JS.
5. Переиспользуйте `db():PDO`, `require_login(bool $json=false):array`, `require_admin(bool $json=false):array`, `require_csrf(bool $json=false):void`, `can_transition_booking(string $currentStatus,string $newStatus,string $role,bool $ownsBooking,string $pickup,string $return,?DateTimeImmutable $today=null):bool`, `h(string $value):string`, `json_ok(mixed $data,int $status=200):never`, `json_error(string $code,string $message,int $status,array $fields=[]):never`.

## Границы и готовность

Пути Sabit в [ownership](../FILE_OWNERSHIP.md): Profile, `public/admin/**`, `public/api/admin/**`, свои сервисы и CSS/JS, `tests/admin-profile/**`, `docs/task-sabit/evidence.md`. За пределами задачи schema/seed, auth/layout, catalog/booking-create и изменение ролей. История/отзывы сохраняются вместе со связанными объектами; удаление пользователей и истории не предусмотрено.

Готово, когда T23–T25, T27–T28 показывают роль, owner, валидные/невалидные переходы, DELETE свободной машины, archive машины с историей, корректные агрегаты и empty state. Покройте E1.6, E3.1c, E3.4, E4.4–E4.15, E5.1–E6.5, E7.5/E7.6. Коммиты: профиль, админ CRUD/status, SQL/JS отчёты, тесты. PR включает список файлов, Q-IDs, seed результаты, screenshots и ограничения. Для защиты покажите zero count администратора, три aggregate joins в UI, историю статусов и отказ в попытке изменить чужую бронь.

## Beginner-level код и подготовка к защите

Добавьте короткие русские комментарии в новый код и принадлежащие вам файлы foundation, включая Profile, Admin и API отчётов. Пройдите T33, T34 и T35. Покажите профиль, CRUD и таблицы отчётов без JS, затем график на тех же данных с JS.

Создайте `docs/task-sabit/EXPLANATION.md`. Укажите функции и Q04/Q06–Q10. Объясните «форма → проверка доступа → транзакция статуса → SQL → ответ» и «период → SQL → HTML-таблица или JSON → график». Подготовьте ответы про JOIN и LEFT JOIN, WHERE/HAVING, агрегаты, ограничения FK и владельца брони.

PR готов после выполнения всего объёма, проверки читаемости кода и SQL, русских комментариев, серверной валидации, защиты и тестов в обоих режимах JS. Включите `EXPLANATION.md` и будьте готовы объяснить операции по своему коду. [Критерии PR](../GIT_WORKFLOW.md#pr-участника-и-интеграция)
