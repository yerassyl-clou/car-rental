<?php

declare(strict_types=1);

const CATALOG_SORTS = [
    'name_asc' => 'brands.name ASC, cars.model ASC',
    'price_asc' => 'cars.daily_rate ASC',
    'price_desc' => 'cars.daily_rate DESC',
    'year_desc' => 'cars.model_year DESC',
];

// Проверяем общие параметры HTML-каталога и JSON API.
function catalog_filters(array $input): array
{
    $defaults = [
        'q' => '', 'category_id' => '', 'brand_id' => '',
        'min_price' => '', 'max_price' => '', 'pickup_date' => '', 'return_date' => '',
        'sort' => 'name_asc', 'page' => 1, 'per_page' => 12,
    ];
    $filters = $defaults;
    $errors = [];
    foreach ($defaults as $key => $default) {
        if (!array_key_exists($key, $input)) {
            continue;
        }
        if (!is_string($input[$key])) {
            $errors[$key] = 'Enter a single value.';
            continue;
        }
        if (is_int($default)) {
            $value = filter_var($input[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($value === false || ($key === 'per_page' && $value > 24)) {
                $errors[$key] = $key === 'page' ? 'Enter a positive page number.' : 'Choose from 1 to 24 cars per page.';
            } else {
                $filters[$key] = $value;
            }
        } else {
            $filters[$key] = $key === 'q' ? trim($input[$key]) : $input[$key];
        }
    }

    if (!preg_match('/\A.{0,100}\z/us', $filters['q'])) {
        $errors['q'] = 'Search must be 100 characters or less.';
    }
    foreach (['brand_id', 'category_id'] as $key) {
        if ($filters[$key] !== '' && request_id($filters[$key]) === null) {
            $errors[$key] = 'Choose a valid option.';
        }
    }
    foreach (['min_price', 'max_price'] as $key) {
        if ($filters[$key] !== '' && !preg_match('/\A[0-9]+(?:\.[0-9]{1,2})?\z/', $filters[$key])) {
            $errors[$key] = 'Enter a price with up to two decimal places.';
        }
    }
    if (!isset($errors['min_price']) && !isset($errors['max_price'])
        && $filters['min_price'] !== '' && $filters['max_price'] !== ''
        && catalog_price_is_higher($filters['min_price'], $filters['max_price'])) {
        $errors['max_price'] = 'Maximum price must be at least the minimum.';
    }
    if ($filters['pickup_date'] !== '' || $filters['return_date'] !== '') {
        $errors += rental_date_errors($filters['pickup_date'], $filters['return_date']);
    }
    if (!isset(CATALOG_SORTS[$filters['sort']])) {
        $errors['sort'] = 'Choose a valid sort order.';
    }
    return [$filters, $errors];
}

// Сравниваем ввод как целые центы, сохраняя точность даже для длинных чисел.
function catalog_price_is_higher(string $min, string $max): bool
{
    $cents = [];
    foreach ([$min, $max] as $price) {
        $parts = explode('.', $price, 2);
        $cents[] = ltrim($parts[0] . str_pad($parts[1] ?? '', 2, '0'), '0');
    }
    if (strlen($cents[0]) !== strlen($cents[1])) {
        return strlen($cents[0]) > strlen($cents[1]);
    }
    return strcmp($cents[0], $cents[1]) > 0;
}

// Пропускаем только существующее локальное фото; иначе карточка покажет заглушку.
function catalog_image(?string $path): ?string
{
    if ($path !== null && preg_match('#\A/assets/images/(?:cars/)?[a-zA-Z0-9._-]+\.(?:jpg|jpeg|png|webp|gif|avif|svg)\z#i', $path)
        && is_file(dirname(__DIR__) . '/public' . $path)) {
        return $path;
    }
    return null;
}

// PDO и JSON используют одинаковые типы для идентификаторов, цены и фото.
function catalog_car(array $car): array
{
    foreach (['id', 'brand_id', 'category_id', 'model_year', 'seats'] as $key) {
        $car[$key] = (int) $car[$key];
    }
    $car['daily_rate'] = (string) $car['daily_rate'];
    $car['image_path'] = catalog_image($car['image_path']);
    return $car;
}

// Q01 и Q05: JOIN подключает названия, фильтры общие для подсчёта и списка.
function catalog_search(array $filters): array
{
    $from = '
        FROM cars
        JOIN brands ON brands.id = cars.brand_id
        JOIN categories ON categories.id = cars.category_id
        WHERE cars.is_active = 1';
    $params = [];
    if ($filters['q'] !== '') {
        // LOCATE ищет подстроку, поэтому символы % и _ остаются обычным текстом.
        $from .= ' AND (LOCATE(:brand_search, brands.name) > 0 OR LOCATE(:model_search, cars.model) > 0)';
        $params['brand_search'] = $filters['q'];
        $params['model_search'] = $filters['q'];
    }
    foreach (['brand_id', 'category_id'] as $key) {
        if ($filters[$key] !== '') {
            $from .= " AND cars.$key = :$key";
            $params[$key] = $filters[$key];
        }
    }
    if ($filters['min_price'] !== '') {
        $from .= ' AND cars.daily_rate >= :min_price';
        $params['min_price'] = $filters['min_price'];
    }
    if ($filters['max_price'] !== '') {
        $from .= ' AND cars.daily_rate <= :max_price';
        $params['max_price'] = $filters['max_price'];
    }
    if ($filters['pickup_date'] !== '') {
        $from .= ' AND ' . catalog_available_sql();
        $params['pickup_date'] = $filters['pickup_date'];
        $params['return_date'] = $filters['return_date'];
    }

    // COUNT учитывает все подходящие машины, а не только текущую страницу.
    $count = db()->prepare('SELECT COUNT(*)' . $from);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $page = $filters['page'];
    $perPage = $filters['per_page'];
    $totalPages = (int) ceil($total / $perPage);
    $items = [];

    if ($page <= $totalPages) {
        // ORDER BY берём только из списка, LIMIT и OFFSET передаём целыми числами.
        $sql = 'SELECT cars.id, cars.brand_id, brands.name AS brand,
                       cars.category_id, categories.name AS category, cars.model,
                       cars.model_year, cars.seats, cars.transmission, cars.daily_rate, cars.image_path'
            . $from . '
            ORDER BY ' . CATALOG_SORTS[$filters['sort']] . ', cars.id ASC
            LIMIT :limit OFFSET :offset';
        $statement = db()->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();

        foreach ($statement->fetchAll() as $car) {
            $items[] = catalog_car($car);
        }
    }

    return ['items' => $items, 'page' => $page, 'per_page' => $perPage,
        'total' => $total, 'total_pages' => $totalPages];
}

// Q03: на границе интервалов (возврат в день новой выдачи) пересечения нет.
function catalog_available_sql(): string
{
    return "NOT EXISTS (
        SELECT 1
        FROM bookings
        WHERE bookings.car_id = cars.id
          AND bookings.status IN ('pending', 'confirmed')
          AND bookings.pickup_date < :return_date
          AND bookings.return_date > :pickup_date
    )";
}

// Q01: находим одну активную машину для деталей и страницы бронирования.
function catalog_find_car(int $id): ?array
{
    $statement = db()->prepare('
        SELECT cars.id, cars.brand_id, brands.name AS brand, cars.category_id,
               categories.name AS category, cars.model, cars.model_year, cars.seats,
               cars.transmission, cars.description, cars.daily_rate, cars.image_path
        FROM cars
        JOIN brands ON brands.id = cars.brand_id
        JOIN categories ON categories.id = cars.category_id
        WHERE cars.id = :id AND cars.is_active = 1');
    $statement->execute(['id' => $id]);
    $car = $statement->fetch();
    return $car ? catalog_car($car) : null;
}

// Q02: получаем названия характеристик через таблицу связей.
function catalog_features(int $id): array
{
    $statement = db()->prepare('
        SELECT features.name
        FROM cars
        JOIN car_features ON car_features.car_id = cars.id
        JOIN features ON features.id = car_features.feature_id
        WHERE cars.id = :id AND cars.is_active = 1
        ORDER BY features.name');
    $statement->execute(['id' => $id]);
    return $statement->fetchAll(PDO::FETCH_COLUMN);
}

// Из каталога передаём только даты, чтобы их можно было сразу использовать при брони.
function catalog_car_link(string $path, string $idField, int $id, array $input): string
{
    $params = [$idField => $id];
    foreach (['pickup_date', 'return_date'] as $key) {
        if (isset($input[$key]) && is_string($input[$key]) && rental_date($input[$key]) !== null) {
            $params[$key] = $input[$key];
        }
    }
    return $path . '?' . http_build_query($params);
}
