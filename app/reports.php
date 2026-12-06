<?php

declare(strict_types=1);

// Отчёты админки Q07–Q10. Одни и те же функции используют
// HTML-страница public/admin/index.php и JSON API public/api/admin/reports.php.
// Период — полуоткрытый интервал по дате возврата: return_date >= from AND return_date < to.

// Разбираем период из GET-параметров from/to.
// Оба пустые — берём текущий месяц (по Almaty). Возвращаем ['from', 'to', 'errors'].
function report_period(mixed $fromValue, mixed $toValue): array
{
    $from = is_string($fromValue) ? trim($fromValue) : '';
    $to = is_string($toValue) ? trim($toValue) : '';

    // Период по умолчанию: с первого дня этого месяца до первого дня следующего.
    if ($from === '' && $to === ''
        && ($fromValue === null || is_string($fromValue))
        && ($toValue === null || is_string($toValue))
    ) {
        $firstDay = rental_today()->modify('first day of this month');
        return [
            'from' => $firstDay->format('Y-m-d'),
            'to' => $firstDay->modify('+1 month')->format('Y-m-d'),
            'errors' => [],
        ];
    }

    $errors = [];
    if (rental_date($from) === null) {
        $errors['from'] = 'Enter a start date in YYYY-MM-DD format.';
    }
    if (rental_date($to) === null) {
        $errors['to'] = 'Enter an end date in YYYY-MM-DD format.';
    }
    // Строки YYYY-MM-DD можно сравнивать как текст: порядок совпадает с порядком дат.
    if ($errors === [] && $from >= $to) {
        $errors['to'] = 'The end date must be after the start date.';
    }

    return ['from' => $from, 'to' => $to, 'errors' => $errors];
}

// Q07: популярные машины — сколько подтверждённых и завершённых броней у каждой машины.
// JOIN трёх таблиц + COUNT + GROUP BY.
function report_popular(string $from, string $to): array
{
    $statement = db()->prepare('
        SELECT cars.id AS car_id, brands.name AS brand, cars.model,
               COUNT(bookings.id) AS booking_count
        FROM bookings
        JOIN cars ON cars.id = bookings.car_id
        JOIN brands ON brands.id = cars.brand_id
        WHERE bookings.status IN (\'confirmed\', \'completed\')
          AND bookings.return_date >= :from
          AND bookings.return_date < :to
        GROUP BY cars.id, brands.name, cars.model
        ORDER BY booking_count DESC, cars.id ASC
    ');
    $statement->execute(['from' => $from, 'to' => $to]);

    $rows = [];
    foreach ($statement->fetchAll() as $row) {
        $rows[] = [
            'car_id' => (int) $row['car_id'],
            'brand' => $row['brand'],
            'model' => $row['model'],
            'booking_count' => (int) $row['booking_count'],
        ];
    }
    return $rows;
}

// Q08: выручка по категориям и месяцам — только завершённые брони.
// SUM(bookings.total) считаем по строкам bookings (без JOIN car_features, иначе суммы умножатся).
function report_revenue(string $from, string $to): array
{
    $statement = db()->prepare('
        SELECT categories.id AS category_id, categories.name AS category,
               DATE_FORMAT(bookings.return_date, \'%Y-%m\') AS month,
               COUNT(bookings.id) AS booking_count,
               SUM(bookings.total) AS total
        FROM bookings
        JOIN cars ON cars.id = bookings.car_id
        JOIN categories ON categories.id = cars.category_id
        WHERE bookings.status = \'completed\'
          AND bookings.return_date >= :from
          AND bookings.return_date < :to
        GROUP BY categories.id, categories.name, month
        ORDER BY month ASC, total DESC, categories.id ASC
    ');
    $statement->execute(['from' => $from, 'to' => $to]);

    $rows = [];
    foreach ($statement->fetchAll() as $row) {
        $rows[] = [
            'category_id' => (int) $row['category_id'],
            'category' => $row['category'],
            'month' => $row['month'],
            'booking_count' => (int) $row['booking_count'],
            'total' => $row['total'],
        ];
    }
    return $rows;
}

// Q09: средний рейтинг машин по отзывам к завершённым броням.
// HAVING оставляет только машины, у которых минимум 2 отзыва (фильтр после GROUP BY).
function report_ratings(string $from, string $to): array
{
    $statement = db()->prepare('
        SELECT cars.id AS car_id, brands.name AS brand, cars.model,
               COUNT(*) AS review_count,
               ROUND(AVG(reviews.rating), 2) AS average_rating
        FROM reviews
        JOIN bookings ON bookings.id = reviews.booking_id
        JOIN cars ON cars.id = bookings.car_id
        JOIN brands ON brands.id = cars.brand_id
        WHERE bookings.status = \'completed\'
          AND bookings.return_date >= :from
          AND bookings.return_date < :to
        GROUP BY cars.id, brands.name, cars.model
        HAVING COUNT(*) >= 2
        ORDER BY average_rating DESC, cars.id ASC
    ');
    $statement->execute(['from' => $from, 'to' => $to]);

    $rows = [];
    foreach ($statement->fetchAll() as $row) {
        $rows[] = [
            'car_id' => (int) $row['car_id'],
            'brand' => $row['brand'],
            'model' => $row['model'],
            'review_count' => (int) $row['review_count'],
            'average_rating' => number_format((float) $row['average_rating'], 2, '.', ''),
        ];
    }
    return $rows;
}

// Q10: самая дорогая завершённая бронь в каждой категории (MAX).
function report_max_bookings(string $from, string $to): array
{
    $statement = db()->prepare('
        SELECT categories.id AS category_id, categories.name AS category,
               MAX(bookings.total) AS max_total
        FROM bookings
        JOIN cars ON cars.id = bookings.car_id
        JOIN categories ON categories.id = cars.category_id
        WHERE bookings.status = \'completed\'
          AND bookings.return_date >= :from
          AND bookings.return_date < :to
        GROUP BY categories.id, categories.name
        ORDER BY max_total DESC, categories.id ASC
    ');
    $statement->execute(['from' => $from, 'to' => $to]);

    $rows = [];
    foreach ($statement->fetchAll() as $row) {
        $rows[] = [
            'category_id' => (int) $row['category_id'],
            'category' => $row['category'],
            'max_total' => $row['max_total'],
        ];
    }
    return $rows;
}

// Собираем все четыре отчёта в один массив — его же отдаёт JSON API.
function get_reports(string $from, string $to): array
{
    return [
        'from' => $from,
        'to' => $to,
        'currency' => 'USD',
        'popular' => report_popular($from, $to),
        'revenue' => report_revenue($from, $to),
        'ratings' => report_ratings($from, $to),
        'max_bookings' => report_max_bookings($from, $to),
    ];
}
