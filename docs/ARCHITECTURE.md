# Архитектура

Один multi-page PHP сайт с серверным HTML. Браузер открывает страницы из `public/`, загружает локальные ассеты и отправляет обычные формы либо Fetch с JSON там, где нужна частичная перерисовка. PHP подключает bootstrap перед выводом. Модули читают и записывают MySQL через PDO, а общие границы CSRF, сессий и HTML описаны в [PHP Security](contracts/PHP_SECURITY.md).

| Модуль | Владелец | Граница |
| --- | --- | --- |
| Core | Yerassyl | Bootstrap, БД, сессия/RBAC, общее оформление, auth, About/Contact, интеграция |
| Catalog/Booking | Danaya | Главная, каталог и детали, доступность/цена, создание брони и подтверждение |
| Profile/Admin | Sabit | Владение бронями, история, отмена и отзывы; админские изменения и отчёты |

```mermaid
erDiagram
    BRANDS ||--o{ CARS : defines
    CATEGORIES ||--o{ CARS : classifies
    CARS ||--o{ CAR_FEATURES : has
    FEATURES ||--o{ CAR_FEATURES : assigned
    USERS ||--o{ BOOKINGS : owns
    CARS ||--o{ BOOKINGS : reserved
    BOOKINGS ||--o| REVIEWS : permits
    BOOKINGS ||--o{ BOOKING_STATUS_HISTORY : records
    USERS ||--o{ BOOKING_STATUS_HISTORY : acts
```

Клиент проходит Home → Cars → Details → Booking → Confirmation → Profile. GET доступности рассчитывает ориентировочную цену. POST создания повторно проверяет даты/доступность и сохраняет бронь с историей одной транзакцией. Profile и Admin используют тот же переход статусов и порядок блокировок. Показываемые отчёты строятся из MySQL, их состав определён в [SQL](SQL_REQUIREMENTS.md).

Админ использует отдельные страницы и endpoint отчётов. Значения ролей — `customer` и `admin`, guest определяется отсутствием сессии. Доступ к принадлежности ресурса проверяется отдельным запросом модуля. Полный маршрут и форматы в [API](contracts/API.md), точное дерево ответственности в [Ownership](FILE_OWNERSHIP.md).
