SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
SET time_zone = '+00:00';

-- Только для локальной разработки. Asia/Almaty использует UTC+05:00.
SET @today = DATE(UTC_TIMESTAMP() + INTERVAL 5 HOUR);
-- Учебный bcrypt-хеш с cost 12 для известных локальных аккаунтов.
SET @demo_hash = '$2y$12$QrqTXv/H8udpajZutpnOWOiAFCh1OkFNHc1BLylAX/VmmyI5eLFom';

-- Записываем связанный набор данных целиком.
START TRANSACTION;

-- Создаём двух клиентов и администратора для проверки прав.
INSERT INTO users (id, first_name, last_name, email, password_hash, role) VALUES
    (1, 'Alice', 'Demo', 'alice@example.test', @demo_hash, 'customer'),
    (2, 'Ben', 'Demo', 'ben@example.test', @demo_hash, 'customer'),
    (3, 'DriveGo', 'Admin', 'admin@example.test', @demo_hash, 'admin');

-- Готовим марки перед заполнением таблицы машин.
INSERT INTO brands (id, name) VALUES
    (1, 'Toyota'), (2, 'Honda'), (3, 'Hyundai'), (4, 'Kia'),
    (5, 'Tesla'), (6, 'Chevrolet'), (7, 'Ford'), (8, 'Mazda'), (9, 'Volkswagen');

-- Готовим категории для фильтров и отчётов.
INSERT INTO categories (id, name) VALUES
    (1, 'Sedan'), (2, 'SUV'), (3, 'Electric'), (4, 'Sports'),
    (5, 'Hatchback'), (6, 'Van');

-- Добавляем активные машины и архивную Corolla для истории.
INSERT INTO cars (id, brand_id, category_id, model, model_year, seats, transmission, description, daily_rate, image_path, is_active) VALUES
    (1, 1, 1, 'Camry', 2021, 5, 'automatic', 'A midsize sedan with room for five and luggage.', 50.00, '/assets/images/toyota-camry.webp', TRUE),
    (2, 2, 1, 'Civic', 2022, 5, 'automatic', 'A compact sedan suited to everyday city driving.', 45.00, '/assets/images/honda-civic.webp', TRUE),
    (3, 3, 2, 'Tucson', 2022, 5, 'automatic', 'A crossover with flexible rear seating and cargo space.', 75.00, '/assets/images/hyundai-tucson.webp', TRUE),
    (4, 4, 2, 'Sportage', 2023, 5, 'automatic', 'A family crossover with parking sensors.', 72.00, '/assets/images/kia-sportage.webp', TRUE),
    (5, 5, 3, 'Model 3', 2023, 5, 'automatic', 'An electric sedan with Bluetooth and a rear camera.', 95.00, '/assets/images/tesla-model-3.webp', TRUE),
    (6, 1, 2, 'RAV4', 2022, 5, 'automatic', 'A crossover for trips with passengers and luggage.', 80.00, '/assets/images/toyota-rav4.webp', TRUE),
    (7, 6, 4, 'Camaro', 2021, 4, 'automatic', 'A sports coupe with two doors and four seats.', 112.00, '/assets/images/chevrolet-camaro.webp', TRUE),
    (8, 7, 4, 'Mustang', 2023, 4, 'automatic', 'A four-seat sports coupe.', 120.00, '/assets/images/ford-mustang.webp', TRUE),
    (9, 8, 2, 'CX-5', 2022, 5, 'automatic', 'A compact crossover with cruise control.', 69.50, '/assets/images/mazda-cx-5.webp', TRUE),
    (10, 9, 5, 'Golf', 2021, 5, 'manual', 'A practical manual hatchback for the city.', 40.00, '/assets/images/volkswagen-golf.webp', TRUE),
    (11, 2, 2, 'CR-V', 2023, 5, 'automatic', 'A crossover with a rear camera and air conditioning.', 77.50, '/assets/images/honda-cr-v.webp', TRUE),
    (12, 3, 1, 'Elantra', 2022, 5, 'automatic', 'A compact sedan with a rear camera.', 43.00, '/assets/images/hyundai-elantra.webp', TRUE),
    (13, 4, 3, 'EV6', 2023, 5, 'automatic', 'An electric crossover with heated front seats.', 98.00, '/assets/images/kia-ev6.webp', TRUE),
    (14, 1, 1, 'Corolla', 2020, 5, 'automatic', 'An archived compact sedan for historical records.', 38.00, '/assets/images/toyota-corolla.webp', FALSE);

-- Готовим список признаков для карточек машин.
INSERT INTO features (id, name) VALUES
    (1, 'Air conditioning'), (2, 'Bluetooth'), (3, 'Rear camera'),
    (4, 'Cruise control'), (5, 'Parking sensors'), (6, 'Heated seats');

-- Связываем машины с конкретными признаками.
INSERT INTO car_features (car_id, feature_id) VALUES
    (1, 1), (1, 2), (1, 4), (2, 1), (2, 3), (3, 1), (3, 3), (3, 4),
    (4, 1), (4, 5), (5, 2), (5, 3), (6, 1), (6, 4), (7, 2), (8, 2),
    (9, 4), (10, 1), (11, 1), (11, 3), (12, 3), (13, 6), (14, 1);

-- Даты относительно дня импорта дают свободные и занятые интервалы.
INSERT INTO bookings (id, user_id, car_id, pickup_date, return_date, daily_rate, total, status, request_key, created_at, updated_at) VALUES
    (1, 1, 1, @today + INTERVAL 3 DAY, @today + INTERVAL 6 DAY, 50.00, 150.00, 'confirmed', 'seed-001', UTC_TIMESTAMP() - INTERVAL 2 DAY, UTC_TIMESTAMP() - INTERVAL 1 DAY),
    (2, 2, 2, @today + INTERVAL 5 DAY, @today + INTERVAL 7 DAY, 45.00, 90.00, 'pending', 'seed-002', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
    (3, 1, 3, @today - INTERVAL 14 DAY, @today - INTERVAL 11 DAY, 75.00, 225.00, 'completed', 'seed-003', UTC_TIMESTAMP() - INTERVAL 20 DAY, UTC_TIMESTAMP() - INTERVAL 11 DAY),
    (4, 2, 3, @today - INTERVAL 9 DAY, @today - INTERVAL 7 DAY, 75.00, 150.00, 'completed', 'seed-004', UTC_TIMESTAMP() - INTERVAL 13 DAY, UTC_TIMESTAMP() - INTERVAL 7 DAY),
    (5, 1, 5, @today + INTERVAL 3 DAY, @today + INTERVAL 7 DAY, 95.00, 380.00, 'cancelled', 'seed-005', UTC_TIMESTAMP() - INTERVAL 2 DAY, UTC_TIMESTAMP() - INTERVAL 1 DAY),
    (6, 2, 14, @today - INTERVAL 40 DAY, @today - INTERVAL 38 DAY, 38.00, 76.00, 'completed', 'seed-006', UTC_TIMESTAMP() - INTERVAL 45 DAY, UTC_TIMESTAMP() - INTERVAL 38 DAY),
    (7, 1, 6, @today - INTERVAL 3 DAY, @today - INTERVAL 1 DAY, 80.00, 160.00, 'pending', 'seed-007', UTC_TIMESTAMP() - INTERVAL 4 DAY, UTC_TIMESTAMP() - INTERVAL 4 DAY);

-- Отзывы по завершённым броням нужны для проверки средней оценки.
INSERT INTO reviews (id, booking_id, rating, comment, created_at) VALUES
    (1, 3, 5, 'There was room for all our bags.', UTC_TIMESTAMP() - INTERVAL 10 DAY),
    (2, 4, 4, 'The rear camera was helpful in the city.', UTC_TIMESTAMP() - INTERVAL 6 DAY);

-- Заполняем историю каждой брони до её текущего статуса.
INSERT INTO booking_status_history (booking_id, actor_user_id, old_status, new_status, created_at) VALUES
    (1, 1, NULL, 'pending', UTC_TIMESTAMP() - INTERVAL 2 DAY),
    (1, 3, 'pending', 'confirmed', UTC_TIMESTAMP() - INTERVAL 1 DAY),
    (2, 2, NULL, 'pending', UTC_TIMESTAMP()),
    (3, 1, NULL, 'pending', UTC_TIMESTAMP() - INTERVAL 20 DAY),
    (3, 3, 'pending', 'confirmed', UTC_TIMESTAMP() - INTERVAL 19 DAY),
    (3, 3, 'confirmed', 'completed', UTC_TIMESTAMP() - INTERVAL 11 DAY),
    (4, 2, NULL, 'pending', UTC_TIMESTAMP() - INTERVAL 13 DAY),
    (4, 3, 'pending', 'confirmed', UTC_TIMESTAMP() - INTERVAL 12 DAY),
    (4, 3, 'confirmed', 'completed', UTC_TIMESTAMP() - INTERVAL 7 DAY),
    (5, 1, NULL, 'pending', UTC_TIMESTAMP() - INTERVAL 2 DAY),
    (5, 1, 'pending', 'cancelled', UTC_TIMESTAMP() - INTERVAL 1 DAY),
    (6, 2, NULL, 'pending', UTC_TIMESTAMP() - INTERVAL 45 DAY),
    (6, 3, 'pending', 'confirmed', UTC_TIMESTAMP() - INTERVAL 44 DAY),
    (6, 3, 'confirmed', 'completed', UTC_TIMESTAMP() - INTERVAL 38 DAY),
    (7, 1, NULL, 'pending', UTC_TIMESTAMP() - INTERVAL 4 DAY);

COMMIT;
