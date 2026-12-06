# Состояние foundation

Ниже сохранены результаты исторической версии. Состояние удалённой ветки develop и результаты локальных исправлений приведены в [итоговом ревью](INTEGRATION_REVIEW.md).

| Область | Готово | Следующий объём |
| --- | --- | --- |
| App/database | 9 InnoDB таблиц, fresh seed с динамическими датами, PDO, локальная конфигурация, логирование и безопасные ошибки | Yerassyl: production configuration, integration/regression |
| Auth/layout | Настоящий seed login/logout, Session/RBAC/CSRF, shared nav и стили, About и рабочая ссылка Contact на GitHub Issues | Yerassyl: регистрация и auth hardening |
| Catalog/booking | Home v1 с SQL featured fleet; Cars, Details, Booking, Confirmation существуют; Booking защищена customer, Confirmation проверяет владельца. Shared helpers проверяют сроки, сумму и переходы | Danaya: каталог, даты, quote, транзакция создания, confirmation UI |
| Profile/admin | Защищённые entrypoints, текущие пользователь и роль из MySQL; admin API guard | Sabit: профиль, CRUD, history, отзывы, отчёты |
| JSON | Реальные method/auth/CSRF guards, единый envelope и явные 501 для пока недоступных операций | Danaya/Sabit: query и mutation logic |
| Deployment | Инструкции локального запуска, Git workflow и демо-аккаунты | Yerassyl выполняет deployment после интеграции |

## Run record

- PHP 8.5.11 + MySQL 8.4.11. PHP lint прошёл на 25 отслеживаемых файлах app/public. `tests/smoke.sh` PASS на локальном SQL-backed сервере, включая links/assets, seed login, invalid password, CSRF, session/role/logout, envelope и приватные/legacy пути. Core отдельно проверил session ID rotation, HttpOnly/SameSite, контроль владельца confirmation, DB constraints, helpers и удаление машины без зависимых броней внутри тестовой транзакции с rollback.
- Fresh MySQL schema/seed import PASS в отдельном datadir на копии отслеживаемых файлов; повторный smoke PASS. При остановленной тестовой DB POST login вернул HTTP 500 с общим сообщением. Девять таблиц, 3 users, 14 cars (13 active), 7 bookings, 2 reviews, 15 history; Home отображает первые три доступных seed модели.
- Q01–Q10 сверены с seed прямыми read-only SELECT в MySQL 8.4.11. Результаты совпали с [контрактом SQL](SQL_REQUIREMENTS.md). Приёмка этих запросов в пользовательских экранах остаётся задачей feature-веток.
- [Визуальный отчёт](../tests/visual/README.md) содержит размеры и screenshots. [Источники ассетов](ASSETS.md) фиксируют авторство и fallback. Для фото без локального файла предусмотрен placeholder.
- Feature/end-to-end acceptance, deployment и production DB — NOT RUN. Foundation опубликован на main. Новые критерии, bcrypt для будущей регистрации и серверные пути v1.1 описаны в документации. Их реализация и приёмка относятся к feature-веткам. Порядок синхронизации инструкций указан в [Git workflow](GIT_WORKFLOW.md).
