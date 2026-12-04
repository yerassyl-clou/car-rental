# MySQL v1

Точный DDL — [schema.sql](../../database/schema.sql). Используется MySQL 8.0.16+ с InnoDB и utf8mb4_0900_ai_ci. Все ID — `INT UNSIGNED`; самостоятельные `id` — auto increment PK. Ниже все поля обязательны, если не обозначено null. `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; где есть `updated_at`, он также TIMESTAMP с текущим значением по умолчанию и `ON UPDATE CURRENT_TIMESTAMP`. SQL timestamps в UTC, rental dates в Almaty.

| Таблица | Поля сверх `id` | Связи, ограничения и индексы |
| --- | --- | --- |
| users | first_name/last_name VARCHAR(60), email VARCHAR(254), password_hash VARCHAR(255), role ENUM(customer,admin) DEFAULT customer, created_at, updated_at | UNIQUE email |
| brands, categories, features (3 таблицы) | name VARCHAR(100) | UNIQUE name в каждом справочнике |
| cars | brand_id, category_id, model VARCHAR(100), model_year SMALLINT UNSIGNED, seats TINYINT UNSIGNED, transmission ENUM(automatic,manual), description TEXT, daily_rate DECIMAL(10,2), image_path VARCHAR(255) NULL, is_active BOOLEAN DEFAULT TRUE, created_at, updated_at | FK brand/category RESTRICT; year 1886..2100, seats 1..9, rate >0, active 0/1; index (is_active,category_id,daily_rate,id) |
| car_features | car_id, feature_id | PK(car_id,feature_id) без id; FK car CASCADE, feature RESTRICT |
| bookings | user_id, car_id, pickup_date DATE, return_date DATE, daily_rate/total DECIMAL(10,2), status ENUM(pending,confirmed,completed,cancelled) DEFAULT pending, request_key VARCHAR(64) ASCII binary, created_at, updated_at | FK user/car RESTRICT, UNIQUE(user_id,request_key), key nonempty, длительность 1..30, rate>0 и total = rate × дни; indexes (car_id,status,pickup_date,return_date), (user_id,pickup_date,id), (status,return_date,car_id) |
| reviews | booking_id, rating TINYINT UNSIGNED, comment VARCHAR(1000), created_at | UNIQUE booking_id, FK booking RESTRICT, рейтинг 1..5 |
| booking_status_history | booking_id, actor_user_id, old_status nullable, new_status, created_at | Оба status ENUM как в bookings; FK booking/actor RESTRICT; CHECK допустимой пары, index (booking_id,created_at,id) |

[Seed](../../database/seed.sql) создаёт 3 аккаунта, 9 brands, 6 categories, 14 cars (13 активных), 6 features, 23 привязки, 7 бронирований, 2 отзыва и 15 строк истории. Van без машин, admin без брони, Corolla архивирована с историей. Дата импорта `D` вычисляется от UTC+05:00. Для будущих интервалов после истечения seed импортируйте новую пустую БД. Id 1–3 имеют локальные фотографии. Для null используйте стилизованный fallback. При создании/изменении ставки ограничьте стоимость максимумом, который поддерживает `rental_total` на 30 дней: 3333333.33 USD за день.
