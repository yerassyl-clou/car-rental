# SQL для демонстрации

Q01–Q10 — план модулей. В Home уже есть ограниченный JOIN на три машины; основной каталог и отчёты ещё предстоит реализовать. Проверяйте результаты на неизменённой seed-БД, где `D` — дата импорта в Asia/Almaty. Для отчётов ниже `from=D−45`, `to=D+10`; фильтр по `return_date >= :from AND return_date < :to`. На экране выводите реальные наборы и empty state.

Форматируйте каждый запрос по строкам, используйте понятные алиасы и короткий русский комментарий о данных и назначении запроса. Все Q01–Q10 сохраняются, включая ≥8 нетривиальных запросов, ≥3 JOIN с агрегатами и транзакции. Каталог HTML и его JSON endpoint вызывают общий код Q01/Q03/Q05. Серверные таблицы и JSON отчётов используют общие Q07–Q10. Результаты и агрегаты вычисляются в SQL. [Правила кода](CODING_STANDARDS.md) · [Подсказки для защиты](DEFENSE_GUIDE.md)

| ID / владелец | SQL shape и параметры | UI и ожидаемый seed |
| --- | --- | --- |
| Q01 Danaya | `cars JOIN brands JOIN categories`, active only, :id для деталей | Cars / Details: 13 активных, id=1 Toyota Camry Sedan 50.00; id=14 → 404 |
| Q02 Danaya | `cars JOIN car_features JOIN features`, car_id=:id, ORDER BY features.name | Details id=1: Air conditioning, Bluetooth, Cruise control |
| Q03 Danaya | `NOT EXISTS` bookings по car_id, status pending/confirmed, pickup < :return AND return > :pickup; :car_id опционально при фильтре каталога | Availability для Camry id=1: [D+3,D+4) занято, [D+6,D+7) свободно; Model 3 id=5 [D+3,D+4) свободна из-за отмены |
| Q04 Sabit | `users LEFT JOIN bookings GROUP BY` user, `COUNT(bookings.id)` | Admin Users: Alice 4, Ben 3, admin 0 |
| Q05 Danaya | Q01/Q03 WHERE по q, brand/category, min/max; разрешённые ORDER BY, LIMIT/OFFSET и matched COUNT на тех же условиях | Cars: category_id=2, max_price=75, sort=price_asc, per_page=2. total=3; страница 1 id 9,4; страница 2 id 3 |
| Q06 Sabit | `bookings JOIN users JOIN cars JOIN brands`; :user_id для profile; ORDER BY pickup_date DESC,id DESC | Alice видит id 5,1,7,3; Ben видит id 2,4,6; admin видит 7 записей, включая Corolla |
| Q07 Sabit | `bookings JOIN cars JOIN brands WHERE status IN ('confirmed','completed')`, date range, `COUNT, GROUP BY` car и сортировка count DESC/car id ASC | Admin Popular: Tucson 2, Camry 1, Corolla 1 |
| Q08 Sabit | `bookings JOIN cars JOIN categories WHERE status='completed'`, date range, `COUNT,SUM GROUP BY` category, YEAR/MONTH даты возврата | Admin Revenue: SUV 375.00 через Tucson, Sedan 76.00 через Corolla; отдельно по месяцу, две Tucson могут попадать в разные месяцы |
| Q09 Sabit | `reviews JOIN bookings JOIN cars JOIN brands WHERE completed`, date range, `AVG(rating),COUNT(*) GROUP BY` car, `HAVING COUNT(*) >= 2` | Admin Ratings: Tucson 4.50, count=2 |
| Q10 Sabit | `bookings JOIN cars JOIN categories WHERE completed`, date range, `MAX(total) GROUP BY` category | Admin Max Booking: SUV 225.00, Sedan 76.00 |

Для иной даты без результатов Q07–Q10 возвращают пустые массивы. Для Q08 агрегируйте по строкам bookings. Присоединение car_features размножает данные и исказит SUM. Архивные машины продолжают участвовать в исторических отчётах. Q04, Q07, Q08, Q09, Q10 демонстрируют агрегаты по связанным таблицам. На защите откройте SQL в module service, показывайте параметры из запроса, результаты в интерфейсе и тесты [T18, T23–T25](../tests/TEST_CASES.md). Для транзакции Danaya показывает бронь+историю и одну запись после двух конкурирующих заявок, Sabit показывает изменение статуса+историю и отказ при недопустимом переходе.
