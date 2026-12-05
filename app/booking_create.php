<?php

declare(strict_types=1);

// Результат ошибки общий для HTML-формы и JSON API.
function booking_error(int $status, string $code, string $message, array $fields = []): array
{
    return ['status' => $status, 'code' => $code, 'message' => $message, 'fields' => $fields];
}

// Q03: проверяем доступность и цену одним SELECT для предварительного расчёта.
function booking_quote(int $carId, string $pickup, string $return): ?array
{
    $statement = db()->prepare('
        SELECT cars.daily_rate, ' . catalog_available_sql() . ' AS available
        FROM cars
        WHERE cars.id = :id AND cars.is_active = 1');
    $statement->execute(['id' => $carId, 'pickup_date' => $pickup, 'return_date' => $return]);
    $car = $statement->fetch();
    if (!$car) {
        return null;
    }

    $available = (bool) $car['available'];
    $days = rental_nights(rental_date($pickup), rental_date($return));
    $rate = (string) $car['daily_rate'];
    return ['car_id' => $carId, 'pickup_date' => $pickup, 'return_date' => $return,
        'available' => $available, 'days' => $days, 'daily_rate' => $rate,
        'total' => $available ? rental_total($rate, $days) : null, 'currency' => 'USD'];
}

// Ищем исходный запрос пользователя. В транзакции читаем актуальную запись с блокировкой.
function booking_by_key(PDO $pdo, int $userId, string $key, bool $lock): ?array
{
    $sql = '
        SELECT id, car_id, pickup_date, return_date, daily_rate, total, status
        FROM bookings
        WHERE user_id = :user_id AND request_key = :request_key';
    if ($lock) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $pdo->prepare($sql);
    $statement->execute(['user_id' => $userId, 'request_key' => $key]);
    $booking = $statement->fetch();
    return $booking ?: null;
}

// Собираем данные ответа из сохранённых дат и цены.
function booking_data(array $booking): array
{
    $id = (int) $booking['id'];
    return [
        'id' => $id, 'car_id' => (int) $booking['car_id'],
        'pickup_date' => $booking['pickup_date'], 'return_date' => $booking['return_date'],
        'days' => rental_nights(rental_date($booking['pickup_date']), rental_date($booking['return_date'])),
        'daily_rate' => (string) $booking['daily_rate'], 'total' => (string) $booking['total'],
        'currency' => 'USD', 'status' => $booking['status'],
        'confirmation_url' => '/confirmation.php?id=' . $id,
    ];
}

// Разрешаем повтор только с теми же машиной и датами.
function booking_repeat(array $booking, int $carId, string $pickup, string $return): array
{
    if ((int) $booking['car_id'] !== $carId || $booking['pickup_date'] !== $pickup
        || $booking['return_date'] !== $return) {
        return booking_error(409, 'request_conflict', 'This booking reference was already used for different details.');
    }
    return ['status' => 200, 'data' => booking_data($booking)];
}

// Проверяем поля и сохраняем бронь вместе с её первой строкой истории.
function booking_create(int $userId, ?int $carId, string $pickup, string $return, string $key): array
{
    $fields = [];
    if ($carId === null || $carId < 1 || $carId > 4294967295) {
        $fields['car_id'] = 'Choose a car.';
    }
    if (preg_match('/\A[A-Za-z0-9_-]{32,64}\z/', $key) !== 1) {
        $fields['request_key'] = 'The booking reference is invalid. Try again with the new reference.';
    }
    if ($fields) {
        $fields += rental_date_errors($pickup, $return);
        return booking_error(422, 'validation_error', 'Check the booking fields.', $fields);
    }

    $pdo = db();
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $pdo->beginTransaction();
        try {
            // Блокируем машину первой. Заявки на неё проверяют даты по очереди.
            $statement = $pdo->prepare('
                SELECT daily_rate, is_active
                FROM cars
                WHERE id = :id
                FOR UPDATE');
            $statement->execute(['id' => $carId]);
            $car = $statement->fetch();

            // Повтор можно вернуть даже после архивации машины или истечения дат.
            $existing = booking_by_key($pdo, $userId, $key, true);
            if ($existing) {
                $pdo->rollBack();
                return booking_repeat($existing, $carId, $pickup, $return);
            }
            if (!$car || !$car['is_active']) {
                $pdo->rollBack();
                return booking_error(404, 'not_found', 'This car is unavailable.');
            }
            $fields = rental_date_errors($pickup, $return);
            if ($fields) {
                $pdo->rollBack();
                return booking_error(422, 'validation_error', 'Check the booking fields.', $fields);
            }

            // Повторно проверяем пересечение текущим чтением, пока машина заблокирована.
            $statement = $pdo->prepare("
                SELECT id
                FROM bookings
                WHERE car_id = :car_id
                  AND status IN ('pending', 'confirmed')
                  AND pickup_date < :return_date
                  AND return_date > :pickup_date
                LIMIT 1
                FOR UPDATE");
            $statement->execute(['car_id' => $carId, 'pickup_date' => $pickup, 'return_date' => $return]);
            if ($statement->fetchColumn() !== false) {
                $pdo->rollBack();
                return booking_error(409, 'unavailable', 'This car is booked for these dates. Choose another interval.');
            }

            // Считаем сумму по ставке из заблокированной строки, без данных цены из формы.
            $rate = (string) $car['daily_rate'];
            $days = rental_nights(rental_date($pickup), rental_date($return));
            $total = rental_total($rate, $days);

            // Сохраняем бронь и её начальный статус на одном соединении.
            $statement = $pdo->prepare("
                INSERT INTO bookings (user_id, car_id, pickup_date, return_date, daily_rate, total, status, request_key)
                VALUES (:user_id, :car_id, :pickup_date, :return_date, :daily_rate, :total, 'pending', :request_key)");
            $statement->execute(['user_id' => $userId, 'car_id' => $carId, 'pickup_date' => $pickup,
                'return_date' => $return, 'daily_rate' => $rate, 'total' => $total, 'request_key' => $key]);
            $bookingId = (int) $pdo->lastInsertId();

            $history = $pdo->prepare("
                INSERT INTO booking_status_history (booking_id, actor_user_id, old_status, new_status)
                VALUES (:booking_id, :actor_user_id, NULL, 'pending')");
            $history->execute(['booking_id' => $bookingId, 'actor_user_id' => $userId]);

            $data = booking_data(['id' => $bookingId, 'car_id' => $carId, 'pickup_date' => $pickup,
                'return_date' => $return, 'daily_rate' => $rate, 'total' => $total, 'status' => 'pending']);
            $pdo->commit();
            return ['status' => 201, 'data' => $data];
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $mysqlCode = $error instanceof PDOException ? ($error->errorInfo[1] ?? null) : null;
            // При гонке за уникальный ключ читаем победившую запись после отката.
            if ($mysqlCode === 1062) {
                $existing = booking_by_key($pdo, $userId, $key, false);
                if ($existing) {
                    return booking_repeat($existing, $carId, $pickup, $return);
                }
            }
            // Взаимная блокировка может возникнуть даже у заявок на разные машины.
            if ($attempt < 3 && in_array($mysqlCode, [1205, 1213], true)) {
                continue;
            }
            throw $error;
        }
    }
    throw new RuntimeException('Booking transaction did not finish.');
}
