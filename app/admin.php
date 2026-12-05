<?php

declare(strict_types=1);

// Функции админки: категории, машины, пользователи (Q04) и история статусов броней.
// Общие помощники (flash, post_text, field_error, Q06, смена статуса) лежат в app/profile.php.
require_once __DIR__ . '/profile.php';

// Выводим меню разделов админки и отмечаем текущий раздел.
function render_admin_nav(string $active): void
{
    $links = [
        'index' => ['/admin/index.php', 'Dashboard'],
        'cars' => ['/admin/cars.php', 'Cars'],
        'categories' => ['/admin/categories.php', 'Categories'],
        'users' => ['/admin/users.php', 'Users'],
        'bookings' => ['/admin/bookings.php', 'Bookings'],
    ];
    echo '<nav class="admin-nav" aria-label="Admin sections">';
    foreach ($links as $key => $link) {
        $current = $key === $active ? ' aria-current="page"' : '';
        echo '<a href="' . h($link[0]) . '"' . $current . '>' . h($link[1]) . '</a>';
    }
    echo '</nav>';
}

// ---------- Справочники ----------

// Список брендов для выпадающего списка формы машины.
function get_brands(): array
{
    return db()->query('SELECT id, name FROM brands ORDER BY name')->fetchAll();
}

// Список характеристик для чекбоксов формы машины.
function get_features(): array
{
    return db()->query('SELECT id, name FROM features ORDER BY name')->fetchAll();
}

// Проверяем, что строка с таким id существует в таблице справочника.
// Имя таблицы выбирается только из белого списка, в SQL не попадает текст пользователя.
function row_exists(string $table, int $id): bool
{
    if (!in_array($table, ['brands', 'categories', 'features'], true)) {
        return false;
    }
    $statement = db()->prepare('SELECT 1 FROM ' . $table . ' WHERE id = :id');
    $statement->execute(['id' => $id]);
    return $statement->fetchColumn() !== false;
}

// ---------- Категории ----------

// Категории и количество машин в каждой: LEFT JOIN оставляет категорию без машин (Van = 0).
function get_categories(): array
{
    $statement = db()->query('
        SELECT categories.id, categories.name, COUNT(cars.id) AS car_count
        FROM categories
        LEFT JOIN cars ON cars.category_id = categories.id
        GROUP BY categories.id, categories.name
        ORDER BY categories.name
    ');
    return $statement->fetchAll();
}

// Проверяем название категории: 1–100 символов и уникальность.
// $exceptId — id самой категории при переименовании.
function validate_category_name(string $name, int $exceptId = 0): array
{
    if ($name === '' || mb_strlen($name) > 100) {
        return ['name' => 'Enter a category name of 1 to 100 characters.'];
    }
    $statement = db()->prepare('SELECT id FROM categories WHERE name = :name AND id <> :id');
    $statement->execute(['name' => $name, 'id' => $exceptId]);
    if ($statement->fetch() !== false) {
        return ['name' => 'A category with this name already exists.'];
    }
    return [];
}

// CREATE: добавляем категорию.
function create_category(string $name): void
{
    $statement = db()->prepare('INSERT INTO categories (name) VALUES (:name)');
    $statement->execute(['name' => $name]);
}

// UPDATE: переименовываем категорию. Возвращаем false, если её нет.
function update_category(int $id, string $name): bool
{
    if (!row_exists('categories', $id)) {
        return false;
    }
    $statement = db()->prepare('UPDATE categories SET name = :name WHERE id = :id');
    $statement->execute(['name' => $name, 'id' => $id]);
    return true;
}

// DELETE: удаляем категорию без машин. Возвращает 'ok', 'not_found' или 'has_cars'.
function delete_category(int $id): string
{
    if (!row_exists('categories', $id)) {
        return 'not_found';
    }

    $statement = db()->prepare('SELECT COUNT(*) FROM cars WHERE category_id = :id');
    $statement->execute(['id' => $id]);
    if ((int) $statement->fetchColumn() > 0) {
        return 'has_cars';
    }

    try {
        $statement = db()->prepare('DELETE FROM categories WHERE id = :id');
        $statement->execute(['id' => $id]);
    } catch (PDOException $error) {
        // FK cars.category_id ON DELETE RESTRICT — страховка, если машина появилась между проверкой и DELETE.
        if ($error->getCode() === '23000') {
            return 'has_cars';
        }
        throw $error;
    }
    return 'ok';
}

// ---------- Машины ----------

// Все машины (включая архивные) с брендом, категорией и числом броней.
// LEFT JOIN bookings + COUNT показывает 0 у машин без броней — такие можно удалить.
// Подзапрос active_count считает будущие pending/confirmed брони машины:
// он выполняется для каждой строки cars (связан условием upcoming.car_id = cars.id).
function get_admin_cars(): array
{
    $statement = db()->prepare('
        SELECT cars.id, cars.model, cars.model_year, cars.daily_rate, cars.is_active,
               brands.name AS brand, categories.name AS category,
               COUNT(bookings.id) AS booking_count,
               (
                   SELECT COUNT(*)
                   FROM bookings AS upcoming
                   WHERE upcoming.car_id = cars.id
                     AND upcoming.status IN (\'pending\', \'confirmed\')
                     AND upcoming.return_date > :today
               ) AS active_count
        FROM cars
        JOIN brands ON brands.id = cars.brand_id
        JOIN categories ON categories.id = cars.category_id
        LEFT JOIN bookings ON bookings.car_id = cars.id
        GROUP BY cars.id, cars.model, cars.model_year, cars.daily_rate, cars.is_active,
                 brands.name, categories.name
        ORDER BY cars.is_active DESC, brands.name, cars.model, cars.id
    ');
    $statement->execute(['today' => rental_today()->format('Y-m-d')]);
    return $statement->fetchAll();
}

// Одна машина для формы редактирования вместе со списком id её характеристик.
function get_car(int $id): ?array
{
    $statement = db()->prepare('
        SELECT id, brand_id, category_id, model, model_year, seats, transmission,
               description, daily_rate, image_path, is_active
        FROM cars
        WHERE id = :id
    ');
    $statement->execute(['id' => $id]);
    $car = $statement->fetch();
    if ($car === false) {
        return null;
    }

    $statement = db()->prepare('SELECT feature_id FROM car_features WHERE car_id = :id');
    $statement->execute(['id' => $id]);
    $car['feature_ids'] = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    return $car;
}

// Пустые значения формы новой машины.
function empty_car(): array
{
    return [
        'brand_id' => '', 'category_id' => '', 'model' => '', 'model_year' => '',
        'seats' => '5', 'transmission' => 'automatic', 'description' => '',
        'daily_rate' => '', 'image_path' => '', 'feature_ids' => [],
    ];
}

// Читаем и проверяем поля формы машины из $_POST.
// Берём только разрешённые поля (явный список), лишние поля формы игнорируются.
// Возвращает [данные формы, ошибки].
function read_car_form(): array
{
    $car = [
        'brand_id' => post_text('brand_id'),
        'category_id' => post_text('category_id'),
        'model' => post_text('model'),
        'model_year' => post_text('model_year'),
        'seats' => post_text('seats'),
        'transmission' => post_text('transmission'),
        'description' => post_text('description'),
        'daily_rate' => post_text('daily_rate'),
        'image_path' => post_text('image_path'),
        'feature_ids' => [],
    ];
    $errors = [];

    // Бренд и категория должны существовать в БД.
    $brandId = request_id($car['brand_id']);
    if ($brandId === null || !row_exists('brands', $brandId)) {
        $errors['brand_id'] = 'Choose a brand from the list.';
    }
    $categoryId = request_id($car['category_id']);
    if ($categoryId === null || !row_exists('categories', $categoryId)) {
        $errors['category_id'] = 'Choose a category from the list.';
    }

    if ($car['model'] === '' || mb_strlen($car['model']) > 100) {
        $errors['model'] = 'Enter a model name of 1 to 100 characters.';
    }

    // Границы года и мест совпадают с CHECK в schema.sql.
    $year = filter_var($car['model_year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1886, 'max_range' => 2100]]);
    if ($year === false) {
        $errors['model_year'] = 'Enter a year from 1886 to 2100.';
    }
    $seats = filter_var($car['seats'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9]]);
    if ($seats === false) {
        $errors['seats'] = 'Enter from 1 to 9 seats.';
    }

    // Коробка передач только из белого списка (как ENUM в БД).
    if (!in_array($car['transmission'], ['automatic', 'manual'], true)) {
        $errors['transmission'] = 'Choose automatic or manual.';
    }

    if ($car['description'] === '' || mb_strlen($car['description']) > 2000) {
        $errors['description'] = 'Enter a description of 1 to 2000 characters.';
    }

    // Цена: число с максимум двумя знаками, больше 0 и не больше 3333333.33 (лимит для 30 дней).
    if (preg_match('/\A[0-9]{1,7}(\.[0-9]{1,2})?\z/', $car['daily_rate']) !== 1
        || (float) $car['daily_rate'] <= 0
        || (float) $car['daily_rate'] > 3333333.33
    ) {
        $errors['daily_rate'] = 'Enter a daily rate from 0.01 to 3333333.33 USD.';
    }

    // Путь к фото необязателен. Разрешаем только локальный файл в /assets/images/.
    if ($car['image_path'] !== ''
        && (preg_match('#\A/assets/images/[a-zA-Z0-9_/-]+\.(jpg|jpeg|png|webp|svg)\z#', $car['image_path']) !== 1
            || str_contains($car['image_path'], '..'))
    ) {
        $errors['image_path'] = 'Use a local path like /assets/images/car.jpg or leave it empty.';
    }

    // Характеристики: каждый id должен быть числом и существовать в таблице features.
    $rawFeatures = $_POST['feature_ids'] ?? [];
    if (!is_array($rawFeatures)) {
        $rawFeatures = [];
    }
    foreach ($rawFeatures as $rawId) {
        $featureId = request_id($rawId);
        if ($featureId === null || !row_exists('features', $featureId)) {
            $errors['feature_ids'] = 'Choose features from the list.';
            break;
        }
        $car['feature_ids'][] = $featureId;
    }
    $car['feature_ids'] = array_values(array_unique($car['feature_ids']));

    return [$car, $errors];
}

// Параметры для INSERT/UPDATE машины из проверенной формы.
function car_params(array $car): array
{
    return [
        'brand_id' => (int) $car['brand_id'],
        'category_id' => (int) $car['category_id'],
        'model' => $car['model'],
        'model_year' => (int) $car['model_year'],
        'seats' => (int) $car['seats'],
        'transmission' => $car['transmission'],
        'description' => $car['description'],
        'daily_rate' => number_format((float) $car['daily_rate'], 2, '.', ''),
        'image_path' => $car['image_path'] === '' ? null : $car['image_path'],
    ];
}

// Записываем характеристики машины: сначала удаляем старые связи, потом вставляем выбранные.
function save_car_features(int $carId, array $featureIds): void
{
    $statement = db()->prepare('DELETE FROM car_features WHERE car_id = :car_id');
    $statement->execute(['car_id' => $carId]);

    $statement = db()->prepare('INSERT INTO car_features (car_id, feature_id) VALUES (:car_id, :feature_id)');
    foreach ($featureIds as $featureId) {
        $statement->execute(['car_id' => $carId, 'feature_id' => $featureId]);
    }
}

// CREATE: машина и её характеристики сохраняются в одной транзакции.
function create_car(array $car): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('
            INSERT INTO cars (brand_id, category_id, model, model_year, seats, transmission,
                              description, daily_rate, image_path)
            VALUES (:brand_id, :category_id, :model, :model_year, :seats, :transmission,
                    :description, :daily_rate, :image_path)
        ');
        $statement->execute(car_params($car));
        $carId = (int) $pdo->lastInsertId();
        save_car_features($carId, $car['feature_ids']);
        $pdo->commit();
        return $carId;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

// Блокируем строку машины (FOR UPDATE) внутри открытой транзакции.
// Так изменение цены/архив/удаление не пересекаются с созданием или подтверждением брони.
function lock_car(int $id): bool
{
    $statement = db()->prepare('SELECT id FROM cars WHERE id = :id FOR UPDATE');
    $statement->execute(['id' => $id]);
    return $statement->fetch() !== false;
}

// UPDATE: меняем машину и характеристики. Возвращаем false, если машины нет.
function update_car(int $id, array $car): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (!lock_car($id)) {
            $pdo->rollBack();
            return false;
        }
        $params = car_params($car);
        $params['id'] = $id;
        $statement = $pdo->prepare('
            UPDATE cars
            SET brand_id = :brand_id, category_id = :category_id, model = :model,
                model_year = :model_year, seats = :seats, transmission = :transmission,
                description = :description, daily_rate = :daily_rate, image_path = :image_path
            WHERE id = :id
        ');
        $statement->execute($params);
        save_car_features($id, $car['feature_ids']);
        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

// DELETE: удаляем машину без броней (car_features удалятся каскадом).
// Машину с бронями удалять нельзя — её архивируют. Возвращает 'ok', 'not_found' или 'has_bookings'.
function delete_car(int $id): string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (!lock_car($id)) {
            $pdo->rollBack();
            return 'not_found';
        }
        $statement = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE car_id = :id');
        $statement->execute(['id' => $id]);
        if ((int) $statement->fetchColumn() > 0) {
            $pdo->rollBack();
            return 'has_bookings';
        }
        $statement = $pdo->prepare('DELETE FROM cars WHERE id = :id');
        $statement->execute(['id' => $id]);
        $pdo->commit();
        return 'ok';
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

// Архив (is_active = 0) или возврат в каталог (is_active = 1). Брони и история сохраняются.
function set_car_active(int $id, bool $active): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (!lock_car($id)) {
            $pdo->rollBack();
            return false;
        }
        $statement = $pdo->prepare('UPDATE cars SET is_active = :active WHERE id = :id');
        $statement->execute(['active' => $active ? 1 : 0, 'id' => $id]);
        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

// ---------- Пользователи и брони ----------

// Q04: пользователи и количество их броней.
// LEFT JOIN сохраняет пользователя без броней (admin), COUNT(bookings.id) даёт ему 0.
function get_users_with_booking_counts(): array
{
    $statement = db()->query('
        SELECT users.id, users.first_name, users.last_name, users.email, users.role,
               COUNT(bookings.id) AS booking_count
        FROM users
        LEFT JOIN bookings ON bookings.user_id = users.id
        GROUP BY users.id, users.first_name, users.last_name, users.email, users.role
        ORDER BY users.id
    ');
    return $statement->fetchAll();
}

// История статусов всех броней с именем того, кто менял статус.
// Результат группируем в PHP по booking_id, чтобы показать историю под каждой бронью.
function get_status_history(): array
{
    $statement = db()->query('
        SELECT booking_status_history.booking_id, booking_status_history.old_status,
               booking_status_history.new_status, booking_status_history.created_at,
               users.first_name, users.last_name
        FROM booking_status_history
        JOIN users ON users.id = booking_status_history.actor_user_id
        ORDER BY booking_status_history.booking_id, booking_status_history.created_at,
                 booking_status_history.id
    ');

    $history = [];
    foreach ($statement->fetchAll() as $row) {
        $history[(int) $row['booking_id']][] = $row;
    }
    return $history;
}
