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

-- Расширяем парк новыми моделями, сохраняя ID исходных машин.
INSERT INTO brands (id, name) VALUES
    (10, 'Alfa Romeo'),
    (11, 'Audi'),
    (12, 'BMW'),
    (13, 'Citroën'),
    (14, 'Dodge'),
    (15, 'Fiat'),
    (16, 'Genesis'),
    (17, 'Jaguar'),
    (18, 'Jeep'),
    (19, 'Land Rover'),
    (20, 'Lexus'),
    (21, 'MINI'),
    (22, 'Mercedes-Benz'),
    (23, 'Mitsubishi'),
    (24, 'Nissan'),
    (25, 'Peugeot'),
    (26, 'Porsche'),
    (27, 'Renault'),
    (28, 'Subaru'),
    (29, 'Suzuki'),
    (30, 'Volvo');

INSERT INTO cars (id, brand_id, category_id, model, model_year, seats, transmission, description, daily_rate, image_path, is_active) VALUES
    (15, 11, 1, 'A3', 2021, 5, 'automatic', 'A compact sedan for city drives and weekend trips.', 67.00, '/assets/images/cars/audi-a3.webp', TRUE),
    (16, 11, 1, 'A4', 2020, 5, 'automatic', 'A midsize sedan with room for five and a separate trunk.', 78.00, '/assets/images/cars/audi-a4.webp', TRUE),
    (17, 11, 1, 'A6', 2025, 5, 'automatic', 'An executive sedan with a roomy cabin for longer journeys.', 93.00, '/assets/images/cars/audi-a6.webp', TRUE),
    (18, 11, 2, 'Q3', 2020, 5, 'automatic', 'A compact crossover with flexible cargo space.', 82.00, '/assets/images/cars/audi-q3.webp', TRUE),
    (19, 11, 2, 'Q5', 2021, 5, 'automatic', 'A midsize crossover with rear seating for three passengers.', 98.00, '/assets/images/cars/audi-q5.webp', TRUE),
    (20, 11, 2, 'Q7', 2020, 7, 'automatic', 'A three-row SUV for larger groups and longer trips.', 126.00, '/assets/images/cars/audi-q7.webp', TRUE),
    (21, 12, 1, '3 Series', 2019, 5, 'automatic', 'A compact executive sedan with seating for five.', 75.00, '/assets/images/cars/bmw-3-series.webp', TRUE),
    (22, 12, 1, '5 Series', 2018, 5, 'automatic', 'A midsize executive sedan with a spacious rear seat.', 97.00, '/assets/images/cars/bmw-5-series.webp', TRUE),
    (23, 12, 2, 'X1', 2023, 5, 'automatic', 'A compact SUV for city driving and small-group trips.', 83.00, '/assets/images/cars/bmw-x1.webp', TRUE),
    (24, 12, 2, 'X3', 2022, 5, 'automatic', 'A midsize crossover with flexible cargo space and five seats.', 99.00, '/assets/images/cars/bmw-x3.webp', TRUE),
    (25, 12, 2, 'X5', 2019, 5, 'automatic', 'A midsize SUV with room for passengers and luggage.', 125.00, '/assets/images/cars/bmw-x5.webp', TRUE),
    (26, 12, 3, 'i4', 2022, 5, 'automatic', 'A battery-electric liftback with a five-seat cabin.', 108.00, '/assets/images/cars/bmw-i4.webp', TRUE),
    (27, 22, 5, 'A-Class', 2019, 5, 'automatic', 'A compact five-door hatchback for everyday trips.', 70.00, '/assets/images/cars/mercedes-benz-a-class.webp', TRUE),
    (28, 22, 1, 'C-Class', 2022, 5, 'automatic', 'A midsize sedan with seating for five and a separate trunk.', 82.00, '/assets/images/cars/mercedes-benz-c-class.webp', TRUE),
    (29, 22, 1, 'E-Class', 2024, 5, 'automatic', 'An executive sedan with a spacious rear cabin.', 104.00, '/assets/images/cars/mercedes-benz-e-class.webp', TRUE),
    (30, 22, 2, 'GLA', 2021, 5, 'automatic', 'A compact SUV suitable for city trips and small groups.', 78.00, '/assets/images/cars/mercedes-benz-gla.webp', TRUE),
    (31, 22, 2, 'GLC', 2023, 5, 'automatic', 'A five-seat crossover with room for everyday luggage.', 102.00, '/assets/images/cars/mercedes-benz-glc.webp', TRUE),
    (32, 22, 2, 'GLE', 2020, 5, 'automatic', 'A midsize SUV for passengers and luggage on longer drives.', 122.00, '/assets/images/cars/mercedes-benz-gle.webp', TRUE),
    (33, 26, 4, '911', 2019, 4, 'automatic', 'A two-door sports coupe with a 2+2 seating layout.', 220.00, '/assets/images/cars/porsche-911.webp', TRUE),
    (34, 26, 3, 'Taycan', 2020, 4, 'automatic', 'A four-seat battery-electric sports sedan.', 168.00, '/assets/images/cars/porsche-taycan.webp', TRUE),
    (35, 26, 2, 'Macan', 2022, 5, 'automatic', 'A five-seat compact SUV for mixed city and highway use.', 116.00, '/assets/images/cars/porsche-macan.webp', TRUE),
    (36, 26, 2, 'Cayenne', 2024, 5, 'automatic', 'A midsize SUV with a five-seat cabin and cargo space.', 143.00, '/assets/images/cars/porsche-cayenne.webp', TRUE),
    (37, 9, 5, 'Polo', 2018, 5, 'automatic', 'A compact hatchback with a short footprint for city streets.', 39.00, '/assets/images/cars/volkswagen-polo.webp', TRUE),
    (38, 9, 1, 'Passat', 2017, 5, 'automatic', 'A midsize sedan with a separate trunk and five seats.', 62.00, '/assets/images/cars/volkswagen-passat.webp', TRUE),
    (39, 9, 2, 'Tiguan', 2024, 5, 'automatic', 'A compact SUV with flexible seating and cargo space.', 73.00, '/assets/images/cars/volkswagen-tiguan.webp', TRUE),
    (40, 9, 3, 'ID.4', 2021, 5, 'automatic', 'A five-seat electric crossover for everyday driving.', 85.00, '/assets/images/cars/volkswagen-id-4.webp', TRUE),
    (41, 30, 2, 'XC40', 2019, 5, 'automatic', 'A compact five-seat crossover with useful cargo space.', 81.00, '/assets/images/cars/volvo-xc40.webp', TRUE),
    (42, 30, 2, 'XC60', 2018, 5, 'automatic', 'A midsize crossover for five passengers and luggage.', 96.00, '/assets/images/cars/volvo-xc60.webp', TRUE),
    (43, 21, 2, 'Countryman', 2024, 5, 'automatic', 'A compact crossover with five seats and folding rear seats.', 72.00, '/assets/images/cars/mini-countryman.webp', TRUE),
    (44, 1, 3, 'Prius', 2023, 5, 'automatic', 'Plug-in hybrid hatchback with a flexible cargo area.', 49.00, '/assets/images/cars/toyota-prius-2023.webp', TRUE),
    (45, 1, 2, 'Land Cruiser Prado', 2024, 7, 'automatic', 'Three-row four-wheel-drive SUV with room for luggage.', 105.00, '/assets/images/cars/toyota-land-cruiser-prado-2024.webp', TRUE),
    (46, 1, 4, 'GR Supra', 2023, 2, 'automatic', 'Two-seat performance coupe for a weekend road trip.', 129.00, '/assets/images/cars/toyota-gr-supra-2023.webp', TRUE),
    (47, 1, 5, 'Yaris', 2021, 5, 'automatic', 'Compact hatchback for city streets and tight parking spaces.', 39.00, '/assets/images/cars/toyota-yaris-2021.webp', TRUE),
    (48, 1, 6, 'Sienna', 2022, 7, 'automatic', 'Hybrid minivan with sliding doors and seven seats.', 88.00, '/assets/images/cars/toyota-sienna-2022.webp', TRUE),
    (49, 2, 1, 'Accord', 2023, 5, 'automatic', 'Midsize sedan with a roomy back seat for longer road trips.', 54.00, '/assets/images/cars/honda-accord-2023.webp', TRUE),
    (50, 2, 2, 'HR-V', 2023, 5, 'automatic', 'Small crossover with an elevated seating position.', 58.00, '/assets/images/cars/honda-hr-v-2023.webp', TRUE),
    (51, 2, 6, 'Odyssey', 2021, 8, 'automatic', 'Family minivan with sliding doors and flexible three-row seating.', 85.00, '/assets/images/cars/honda-odyssey-2021.webp', TRUE),
    (52, 3, 3, 'IONIQ 5', 2022, 5, 'automatic', 'Battery-electric crossover with a flat floor and flexible cabin.', 89.00, '/assets/images/cars/hyundai-ioniq-5-2022.webp', TRUE),
    (53, 3, 3, 'IONIQ 6', 2023, 5, 'automatic', 'Streamlined battery-electric sedan for longer drives.', 92.00, '/assets/images/cars/hyundai-ioniq-6-2023.webp', TRUE),
    (54, 3, 2, 'Santa Fe', 2024, 7, 'automatic', 'Three-row SUV with cargo space for weekend travel.', 84.00, '/assets/images/cars/hyundai-santa-fe-2024.webp', TRUE),
    (55, 3, 6, 'Staria', 2023, 9, 'automatic', 'Passenger van with sliding doors and a nine-seat configuration.', 93.00, '/assets/images/cars/hyundai-staria-2023.webp', TRUE),
    (56, 4, 2, 'Sorento', 2021, 7, 'automatic', 'Three-row crossover with fold-flat rear seats.', 76.00, '/assets/images/cars/kia-sorento-2021.webp', TRUE),
    (57, 4, 6, 'Carnival', 2022, 8, 'automatic', 'Eight-seat MPV with sliding doors and space for group luggage.', 91.00, '/assets/images/cars/kia-carnival-2022.webp', TRUE),
    (58, 4, 3, 'Niro EV', 2023, 5, 'automatic', 'Compact battery-electric crossover with a rear hatch.', 68.00, '/assets/images/cars/kia-niro-ev-2023.webp', TRUE),
    (59, 8, 4, 'MX-5 Miata RF', 2021, 2, 'automatic', 'Two-seat roadster with a retractable hardtop.', 93.00, '/assets/images/cars/mazda-mx-5-miata-rf-2021.webp', TRUE),
    (60, 8, 5, 'Mazda3', 2021, 5, 'automatic', 'Five-door compact hatchback for urban and weekend driving.', 49.00, '/assets/images/cars/mazda-mazda3-2021.webp', TRUE),
    (61, 24, 3, 'Leaf', 2018, 5, 'automatic', 'Battery-electric hatchback suitable for city trips.', 57.00, '/assets/images/cars/nissan-leaf-2018.webp', TRUE),
    (62, 24, 3, 'Ariya', 2022, 5, 'automatic', 'Battery-electric crossover with a roomy rear bench.', 84.00, '/assets/images/cars/nissan-ariya-2022.webp', TRUE),
    (63, 24, 2, 'X-Trail', 2023, 7, 'automatic', 'Three-row crossover with flexible luggage capacity.', 75.00, '/assets/images/cars/nissan-x-trail-2023.webp', TRUE),
    (64, 24, 4, 'Z', 2023, 2, 'automatic', 'Two-seat sports coupe for open-road travel.', 125.00, '/assets/images/cars/nissan-z-2023.webp', TRUE),
    (65, 28, 2, 'Outback', 2022, 5, 'automatic', 'All-wheel-drive wagon with a long cargo floor.', 73.00, '/assets/images/cars/subaru-outback-2022.webp', TRUE),
    (66, 28, 2, 'Forester', 2023, 5, 'automatic', 'All-wheel-drive crossover with good outward visibility.', 72.00, '/assets/images/cars/subaru-forester-2023.webp', TRUE),
    (67, 23, 2, 'Outlander', 2022, 7, 'automatic', 'Three-row crossover with a configurable cargo area.', 70.00, '/assets/images/cars/mitsubishi-outlander-2022.webp', TRUE),
    (68, 29, 5, 'Swift', 2024, 5, 'automatic', 'Small hatchback for errands and compact parking spaces.', 37.00, '/assets/images/cars/suzuki-swift-2024.webp', TRUE),
    (69, 29, 2, 'Jimny', 2020, 4, 'automatic', 'Compact four-wheel-drive SUV with four seats.', 60.00, '/assets/images/cars/suzuki-jimny-2020.webp', TRUE),
    (70, 20, 2, 'NX', 2022, 5, 'automatic', 'Compact premium crossover with a comfortable rear bench.', 96.00, '/assets/images/cars/lexus-nx-2022.webp', TRUE),
    (71, 16, 2, 'GV70', 2022, 5, 'automatic', 'Premium compact crossover geared toward comfortable touring.', 102.00, '/assets/images/cars/genesis-gv70-2022.webp', TRUE),
    (72, 16, 1, 'G80', 2021, 5, 'automatic', 'Premium midsize sedan with space for rear-seat passengers.', 98.00, '/assets/images/cars/genesis-g80-2021.webp', TRUE),
    (73, 7, 2, 'Explorer', 2021, 7, 'automatic', 'A three-row SUV with seating for seven and room for luggage on family trips.', 91.00, '/assets/images/cars/ford-explorer.webp', TRUE),
    (74, 7, 2, 'Escape', 2021, 5, 'automatic', 'A compact SUV with split-folding rear seats for passengers and everyday cargo.', 62.00, '/assets/images/cars/ford-escape.webp', TRUE),
    (75, 7, 2, 'Bronco Sport', 2021, 5, 'automatic', 'An upright compact SUV with flexible cargo space for weekend getaways.', 78.00, '/assets/images/cars/ford-bronco-sport.webp', TRUE),
    (76, 7, 3, 'Mustang Mach-E', 2021, 5, 'automatic', 'An electric crossover with five seats and a separate front cargo compartment.', 99.00, '/assets/images/cars/ford-mustang-mach-e.webp', TRUE),
    (77, 7, 6, 'Tourneo Custom', 2018, 8, 'automatic', 'A tall passenger van for groups traveling together with equipment or luggage.', 99.00, '/assets/images/cars/ford-tourneo-custom.webp', TRUE),
    (78, 6, 2, 'Equinox', 2022, 5, 'automatic', 'A compact crossover with five seats and a practical rear cargo area.', 63.00, '/assets/images/cars/chevrolet-equinox.webp', TRUE),
    (79, 6, 2, 'Tahoe', 2022, 7, 'automatic', 'A full-size SUV with three rows for groups and long-distance travel.', 119.00, '/assets/images/cars/chevrolet-tahoe.webp', TRUE),
    (80, 6, 3, 'Bolt EV', 2022, 5, 'automatic', 'A compact electric hatchback sized for city travel and tight parking.', 68.00, '/assets/images/cars/chevrolet-bolt-ev.webp', TRUE),
    (81, 18, 2, 'Grand Cherokee', 2022, 5, 'automatic', 'A midsize SUV with a comfortable cabin and space for several travel bags.', 105.00, '/assets/images/cars/jeep-grand-cherokee.webp', TRUE),
    (82, 5, 3, 'Model Y', 2026, 5, 'automatic', 'An electric crossover with a liftgate, folding rear seats, and front storage.', 115.00, '/assets/images/cars/tesla-model-y.webp', TRUE),
    (83, 5, 3, 'Model S', 2017, 5, 'automatic', 'A large electric liftback with a quiet cabin and generous luggage space.', 140.00, '/assets/images/cars/tesla-model-s.webp', TRUE),
    (84, 5, 3, 'Model X', 2017, 6, 'automatic', 'An electric SUV with three rows and distinctive rear passenger doors.', 147.00, '/assets/images/cars/tesla-model-x.webp', TRUE),
    (85, 14, 4, 'Challenger', 2015, 5, 'automatic', 'An American performance coupe with two doors and five seats.', 98.00, '/assets/images/cars/dodge-challenger.webp', TRUE),
    (86, 14, 2, 'Durango', 2021, 7, 'automatic', 'A three-row SUV with generous passenger space for longer drives.', 97.00, '/assets/images/cars/dodge-durango.webp', TRUE),
    (87, 27, 5, 'Clio', 2025, 5, 'automatic', 'A compact hatchback for city driving, with rear seats that fold for larger loads.', 44.00, '/assets/images/cars/renault-clio.webp', TRUE),
    (88, 27, 2, 'Captur', 2024, 5, 'automatic', 'A small crossover with a raised driving position and a compact footprint.', 56.00, '/assets/images/cars/renault-captur.webp', TRUE),
    (89, 27, 2, 'Austral', 2023, 5, 'automatic', 'A midsize crossover with comfortable seating for five and a useful luggage area.', 69.00, '/assets/images/cars/renault-austral.webp', TRUE),
    (90, 25, 5, '208', 2021, 5, 'automatic', 'A small five-door hatchback suited to urban trips and short breaks.', 47.00, '/assets/images/cars/peugeot-208.webp', TRUE),
    (91, 25, 5, '308', 2022, 5, 'automatic', 'A compact hatchback with useful luggage space for daily driving and short trips.', 54.00, '/assets/images/cars/peugeot-308.webp', TRUE),
    (92, 25, 3, 'E-3008', 2024, 5, 'automatic', 'A five-seat electric crossover with an elevated cabin and split-folding rear seats.', 77.00, '/assets/images/cars/peugeot-e-3008.webp', TRUE),
    (93, 13, 5, 'C3', 2026, 5, 'automatic', 'A compact five-door hatchback with a comfortable ride for everyday travel.', 44.00, '/assets/images/cars/citroen-c3.webp', TRUE),
    (94, 13, 2, 'C5 Aircross', 2022, 5, 'automatic', 'A family crossover with a flexible rear cabin and comfortable seating for five.', 66.00, '/assets/images/cars/citroen-c5-aircross.webp', TRUE),
    (95, 15, 5, 'Panda', 2018, 5, 'manual', 'A compact city hatchback with an upright cabin and five doors.', 40.00, '/assets/images/cars/fiat-panda.webp', TRUE),
    (96, 10, 1, 'Giulia', 2018, 5, 'automatic', 'A midsize sports sedan with five seats and a conventional luggage compartment.', 86.00, '/assets/images/cars/alfa-romeo-giulia.webp', TRUE),
    (97, 10, 2, 'Stelvio', 2022, 5, 'automatic', 'A five-seat crossover with a roomy liftgate and responsive handling.', 96.00, '/assets/images/cars/alfa-romeo-stelvio.webp', TRUE),
    (98, 17, 2, 'F-Pace', 2019, 5, 'automatic', 'A premium performance crossover with five seats and practical rear storage.', 107.00, '/assets/images/cars/jaguar-f-pace.webp', TRUE),
    (99, 17, 3, 'I-Pace', 2018, 5, 'automatic', 'An electric luxury crossover with room for passengers and overnight bags.', 110.00, '/assets/images/cars/jaguar-i-pace.webp', TRUE),
    (100, 19, 2, 'Defender', 2020, 5, 'automatic', 'A utility SUV with an upright cabin and space for bags and outdoor equipment.', 129.00, '/assets/images/cars/land-rover-defender.webp', TRUE),
    (101, 19, 2, 'Discovery Sport', 2016, 5, 'automatic', 'A compact premium SUV with flexible rear seating for everyday and weekend trips.', 99.00, '/assets/images/cars/land-rover-discovery-sport.webp', TRUE);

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
