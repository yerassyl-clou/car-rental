-- Применяйте к выбранной базе после резервного копирования путей к фотографиям.
START TRANSACTION;

-- Сверяем ID, марку, модель, год и прежний путь каждой машины, включая архивную.
UPDATE cars
JOIN brands ON brands.id = cars.brand_id
JOIN (
    SELECT 1 AS id, 'Toyota' AS brand, 'Camry' AS model, 2021 AS model_year, '/assets/images/camry.jpg' AS old_path, '/assets/images/toyota-camry.webp' AS new_path
    UNION ALL SELECT 2, 'Honda', 'Civic', 2022, '/assets/images/civic.jpg', '/assets/images/honda-civic.webp'
    UNION ALL SELECT 3, 'Hyundai', 'Tucson', 2022, '/assets/images/tucson.jpg', '/assets/images/hyundai-tucson.webp'
    UNION ALL SELECT 4, 'Kia', 'Sportage', 2023, NULL, '/assets/images/kia-sportage.webp'
    UNION ALL SELECT 5, 'Tesla', 'Model 3', 2023, NULL, '/assets/images/tesla-model-3.webp'
    UNION ALL SELECT 6, 'Toyota', 'RAV4', 2022, NULL, '/assets/images/toyota-rav4.webp'
    UNION ALL SELECT 7, 'Chevrolet', 'Camaro', 2021, NULL, '/assets/images/chevrolet-camaro.webp'
    UNION ALL SELECT 8, 'Ford', 'Mustang', 2023, NULL, '/assets/images/ford-mustang.webp'
    UNION ALL SELECT 9, 'Mazda', 'CX-5', 2022, NULL, '/assets/images/mazda-cx-5.webp'
    UNION ALL SELECT 10, 'Volkswagen', 'Golf', 2021, NULL, '/assets/images/volkswagen-golf.webp'
    UNION ALL SELECT 11, 'Honda', 'CR-V', 2023, NULL, '/assets/images/honda-cr-v.webp'
    UNION ALL SELECT 12, 'Hyundai', 'Elantra', 2022, NULL, '/assets/images/hyundai-elantra.webp'
    UNION ALL SELECT 13, 'Kia', 'EV6', 2023, NULL, '/assets/images/kia-ev6.webp'
    UNION ALL SELECT 14, 'Toyota', 'Corolla', 2020, NULL, '/assets/images/toyota-corolla.webp'
) AS fleet
    ON fleet.id = cars.id
    AND fleet.brand = brands.name
    AND fleet.model = cars.model
    AND fleet.model_year = cars.model_year
-- Явно сохраняем updated_at, чтобы MySQL и MariaDB не меняли его автоматически.
SET cars.image_path = fleet.new_path, cars.updated_at = cars.updated_at
-- Сравнение <=> учитывает NULL и сохраняет пути, заданные администратором.
WHERE cars.image_path <=> fleet.old_path;

SELECT ROW_COUNT() AS updated_image_paths;
COMMIT;
