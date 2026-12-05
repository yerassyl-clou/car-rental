# Yerassyl — core, authentication и интеграция

Рабочая ветка `feature/core-auth` от актуального `origin/develop`, PR в `develop`. URL на main открывает инструкцию. Foundation уже даёт DB/seed, вход/выход, актуальные роли, общую разметку и серверные guards. В этой ветке завершите регистрацию, собственный auth/UI и общую инфраструктуру. Отчёты, каталог, оффер и админский CRUD идут отдельными ветками.

## Перед разработкой

Откройте [CODING_STANDARDS.md](../CODING_STANDARDS.md), [DEFENSE_GUIDE.md](../DEFENSE_GUIDE.md) и затем [AGENTS](../../AGENTS.md), [workflow](../GIT_WORKFLOW.md), [ownership](../FILE_OWNERSHIP.md), [architecture](../ARCHITECTURE.md), [foundation status](../FOUNDATION_STATUS.md), [database](../contracts/DATABASE.md), [PHP/security](../contracts/PHP_SECURITY.md), [API](../contracts/API.md), [business rules](../contracts/BUSINESS_RULES.md), [design](../contracts/DESIGN.md), [SQL](../SQL_REQUIREMENTS.md), [Endterm](../ENDTERM_CHECKLIST.md) и [tests](../../tests/TEST_CASES.md). С чистого клона выполните [проверку develop и выбор ветки](../GIT_WORKFLOW.md), создание локальной MySQL, импорт schema/seed, конфигурацию, `php -S localhost:8080 -t public` и вход Alice/admin по [README](../../README.md). Seed хватает для разработки и проверки auth, роли и нового аккаунта.

Перед изменениями выполните `sh tests/smoke.sh http://localhost:8080` на foundation. В завершённой ветке используйте свои сценарии: smoke base ожидает 501 для незавершённых API.

## Что реализовать

1. В `public/register.php` реализуйте доступную форму и POST с first_name, last_name, email, password, password_confirm. В `app/auth.php` храните общую процедуру создания user или переиспользуйте существующие helpers. Валидируйте обязательные поля, длину, email, длину/подтверждение пароля, обрабатывайте UNIQUE violation и показывайте field errors. Хешируйте на сервере с `PASSWORD_BCRYPT` и cost 12 по PHP/security. Проверьте границы 12–72 байта и совместимость seed с `password_verify()`. Регистрация, вход и выход используют обычные HTML-формы. Навяжите роль customer. Успешно заведите сессию и откройте Home.
2. Доработайте `public/login.php`, `public/logout.php`, session hardening, единые HTML/JSON ошибки и guard для чувствительных операций. Проверьте CSRF, regenerate, завершение сессии и актуальную роль. Используйте `current_user():?array`, `require_login(bool $json=false):array`, `require_admin(bool $json=false):array`, `require_customer(bool $json=false):array`, `csrf_token():string` и `require_csrf(bool $json=false):void`. Поддержите валидные label, клавиатуру, мобильные поля и общую навигацию.
3. Обновите `public/about.php`, `public/contact.php` и, где реально нужно, `app/partials/**`, общий CSS/JS. Contact открывает реальный GitHub проекта; форма черновика должна явно сообщать, где пользователь завершает действие. Удалите фиктивные contact claims.
4. В `tests/core/**` зафиксируйте T03–T09, T13–T16, T28–T30. Проверьте регистрацию в таблице users (хеш и роль customer), 5 отдельных ошибок валидации, валидный вход, отказ гостю, отказ customer в admin, logout и CSRF. Gate интеграции выполняется только после review всех PR, с тестами из `tests/integration/**`, Q01–Q10 и свежим локальным SQL.
5. Подготовьте в README запуск развёртывания: совместимые PHP/MySQL и расширение PDO, document root `public/`, HTTPS/Secure cookies, config вне Git, минимально необходимый DB user, schema/migrations, временные demo accounts, проверка public URL и доступа преподавателя к среде. БД может быть доступна через управляемую среду без публичного MySQL. Yerassyl вручную выполняет реальное развёртывание после интеграционного PR.

## Границы и готовность

Разрешены только пути Yerassyl из [ownership](../FILE_OWNERSHIP.md), для обычной работы — auth, About/Contact, общая разметка, setup, собственные тесты. Исключены Home/Cars/Booking, Profile/Admin, чужие тесты и серверное развёртывание из агента. Изменения v1 схемы/сигнатур требуют отдельного PR.

Готово, когда E3.1a, E3.1b, E3.2, E3.5, E7.1–E7.8 проверены в рамках auth, setup воспроизводим, Contact прозрачен, результаты занесены в evidence. Коммиты: регистрация, общая безопасность/UI, тесты и setup. PR перечисляет файлы, SQL auth, тесты, снимки, ограничения и оставшуюся интеграцию. Для защиты покажите хеш и UNIQUE, успешную регистрацию, один отказ валидации, один отказ роли и завершение сессии.

## Beginner-level код и подготовка к защите

Добавьте короткие русские комментарии в новый код и в принадлежащие вам файлы foundation, включая общие PHP helpers, auth, layout и важный SQL в schema/seed. Проверьте T31 и T35, включая регистрацию, вход и выход без JS, CSRF, валидацию и bcrypt 12.

Создайте `docs/task-yerassyl/EXPLANATION.md`. Объясните регистрацию и вход по цепочке «форма → POST → CSRF и валидация → PDO и MySQL → сессия → редирект», назовите основные функции и SQL. Подготовьте ответы о bcrypt, соли и cost, пароле, cookie, роли, prepared statements и проверках без JS.

PR готов после выполнения всего объёма, проверки читаемости кода и SQL, русских комментариев, серверной валидации, защиты и тестов в обоих режимах JS. Включите `EXPLANATION.md` и будьте готовы объяснить операции по своему коду. [Критерии PR](../GIT_WORKFLOW.md#pr-участника-и-интеграция)
