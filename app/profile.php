<?php

declare(strict_types=1);

// Функции профиля: данные пользователя, история броней (Q06), смена статуса брони и отзывы.
// Файл подключают public/profile.php и страницы админки.

// Сохраняем короткое сообщение об успехе в сессии, чтобы показать его после редиректа.
function set_flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

// Достаём сообщение из сессии один раз и сразу удаляем его.
function take_flash(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_string($message) ? $message : null;
}

// Читаем строковое поле из $_POST. Массивы и отсутствующие поля превращаем в пустую строку.
function post_text(string $name, string $trimCharacters = " \t\n\r\v\0"): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value, $trimCharacters) : '';
}

// Возвращаем HTML с текстом ошибки под полем формы (или пустую строку, если ошибки нет).
function field_error(array $errors, string $field, ?string $inputId = null): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<p class="field-error" id="' . h($inputId ?? $field) . '-error">' . h($errors[$field]) . '</p>';
}

// Связываем поле с текстом ошибки, если он присутствует в разметке.
function field_error_attributes(array $errors, string $field, ?string $inputId = null): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return ' aria-invalid="true" aria-describedby="' . h($inputId ?? $field) . '-error"';
}

// Проверяем имя, фамилию и email из формы профиля. Возвращаем массив ошибок по полям.
function validate_profile(string $firstName, string $lastName, string $email): array
{
    $errors = [];

    if (preg_match('/\A[^\p{Cc}]{1,60}\z/u', $firstName) !== 1 || preg_match('/\S/u', $firstName) !== 1) {
        $errors['first_name'] = 'Enter a first name of 1 to 60 characters.';
    }
    if (preg_match('/\A[^\p{Cc}]{1,60}\z/u', $lastName) !== 1 || preg_match('/\S/u', $lastName) !== 1) {
        $errors['last_name'] = 'Enter a last name of 1 to 60 characters.';
    }
    if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address.';
    }

    return $errors;
}

// Обновляем профиль текущего пользователя. id берётся из сессии, а не из формы.
function update_profile(int $userId, string $firstName, string $lastName, string $email): array
{
    $email = strtolower($email);
    $errors = validate_profile($firstName, $lastName, $email);
    if ($errors !== []) {
        return $errors;
    }

    // UPDATE только своей строки: WHERE id = id из сессии.
    $statement = db()->prepare('
        UPDATE users
        SET first_name = :first_name,
            last_name = :last_name,
            email = :email
        WHERE id = :id
    ');
    try {
        $statement->execute([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'id' => $userId,
        ]);
    } catch (PDOException $error) {
        // UNIQUE в MySQL учитывает и одновременные попытки занять один email.
        if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
            return ['email' => 'This email is already used by another account.'];
        }
        throw $error;
    }

    return [];
}

// Q06: брони с клиентом и машиной. Для профиля передаём id пользователя,
// для админки передаём null и получаем все брони.
// LEFT JOIN reviews добавляет оценку, если отзыв уже есть (у брони не больше одного отзыва).
function get_bookings(?int $userId): array
{
    $sql = '
        SELECT bookings.id, bookings.user_id, bookings.car_id,
               bookings.pickup_date, bookings.return_date,
               bookings.total, bookings.status,
               users.first_name, users.last_name, users.email,
               brands.name AS brand, cars.model,
               reviews.rating AS review_rating
        FROM bookings
        JOIN users ON users.id = bookings.user_id
        JOIN cars ON cars.id = bookings.car_id
        JOIN brands ON brands.id = cars.brand_id
        LEFT JOIN reviews ON reviews.booking_id = bookings.id
    ';
    $params = [];
    if ($userId !== null) {
        $sql .= ' WHERE bookings.user_id = :user_id';
        $params['user_id'] = $userId;
    }
    $sql .= ' ORDER BY bookings.pickup_date DESC, bookings.id DESC';

    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

// Меняем статус брони в одной транзакции. Используется и клиентом (отмена), и админом.
// $ownerOnly = true на странице профиля: там любой пользователь (даже админ) работает только со своими бронями.
// Возвращает: 'ok', 'not_found' (нет брони или она чужая), 'invalid' (переход запрещён),
// 'conflict' (при подтверждении даты пересекаются с другой активной бронью).
function change_booking_status(int $bookingId, string $newStatus, array $actor, bool $ownerOnly): string
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        // 1. Узнаём машину брони, чтобы заблокировать сначала строку машины.
        $statement = $pdo->prepare('SELECT car_id FROM bookings WHERE id = :id');
        $statement->execute(['id' => $bookingId]);
        $carId = $statement->fetchColumn();
        if ($carId === false) {
            $pdo->rollBack();
            return 'not_found';
        }

        // 2. Блокируем строку машины. Все операции с бронями этой машины
        // (создание, подтверждение, отмена) идут по очереди в одном порядке.
        $statement = $pdo->prepare('SELECT id FROM cars WHERE id = :id FOR UPDATE');
        $statement->execute(['id' => $carId]);

        // 3. Текущее (блокирующее) чтение брони: видим последний сохранённый статус.
        $statement = $pdo->prepare('
            SELECT id, user_id, car_id, pickup_date, return_date, status
            FROM bookings
            WHERE id = :id
            FOR UPDATE
        ');
        $statement->execute(['id' => $bookingId]);
        $booking = $statement->fetch();

        // 4. Проверяем владельца: клиент (и любой пользователь в профиле) трогает только свою бронь.
        // Чужая бронь выглядит как несуществующая — 404, чтобы не раскрывать чужие id.
        $ownsBooking = (int) $booking['user_id'] === $actor['id'];
        if (($actor['role'] === 'customer' || $ownerOnly) && !$ownsBooking) {
            $pdo->rollBack();
            return 'not_found';
        }

        // 5. Общая функция правил аренды решает, разрешён ли переход.
        $allowed = can_transition_booking(
            $booking['status'],
            $newStatus,
            $actor['role'],
            $ownsBooking,
            $booking['pickup_date'],
            $booking['return_date']
        );
        if (!$allowed) {
            $pdo->rollBack();
            return 'invalid';
        }

        // 6. При подтверждении ищем другие активные брони этой машины с пересечением дат.
        // Свою бронь исключаем условием id <> :id.
        if ($newStatus === 'confirmed') {
            $statement = $pdo->prepare('
                SELECT id
                FROM bookings
                WHERE car_id = :car_id
                  AND id <> :id
                  AND status IN (\'pending\', \'confirmed\')
                  AND pickup_date < :return_date
                  AND return_date > :pickup_date
                LIMIT 1
                FOR UPDATE
            ');
            $statement->execute([
                'car_id' => $booking['car_id'],
                'id' => $bookingId,
                'return_date' => $booking['return_date'],
                'pickup_date' => $booking['pickup_date'],
            ]);
            if ($statement->fetch() !== false) {
                $pdo->rollBack();
                return 'conflict';
            }
        }

        // 7. Меняем статус и записываем строку истории в той же транзакции.
        $statement = $pdo->prepare('UPDATE bookings SET status = :status WHERE id = :id');
        $statement->execute(['status' => $newStatus, 'id' => $bookingId]);

        $statement = $pdo->prepare('
            INSERT INTO booking_status_history (booking_id, actor_user_id, old_status, new_status)
            VALUES (:booking_id, :actor_id, :old_status, :new_status)
        ');
        $statement->execute([
            'booking_id' => $bookingId,
            'actor_id' => $actor['id'],
            'old_status' => $booking['status'],
            'new_status' => $newStatus,
        ]);

        // 8. COMMIT сохраняет обе записи вместе.
        $pdo->commit();
        return 'ok';
    } catch (Throwable $error) {
        // При любой ошибке ROLLBACK отменяет и UPDATE, и INSERT истории.
        $pdo->rollBack();
        throw $error;
    }
}

// Проверяем рейтинг (1–5) и комментарий (1–1000 символов) отзыва.
function validate_review(string $rating, string $comment): array
{
    $errors = [];

    $ratingNumber = filter_var($rating, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    if ($ratingNumber === false) {
        $errors['rating'] = 'Choose a rating from 1 to 5.';
    }
    if ($comment === '' || !mb_check_encoding($comment, 'UTF-8') || mb_strlen($comment) > 1000) {
        $errors['comment'] = 'Write a comment of 1 to 1000 characters.';
    }

    return $errors;
}

// Создаём отзыв на свою завершённую бронь.
// Возвращает: 'ok', 'not_found' (нет брони или чужая), 'not_completed', 'already_reviewed'.
function create_review(int $userId, int $bookingId, int $rating, string $comment): string
{
    // Ищем бронь только среди своих: WHERE id и user_id из сессии.
    $statement = db()->prepare('
        SELECT bookings.status, reviews.id AS review_id
        FROM bookings
        LEFT JOIN reviews ON reviews.booking_id = bookings.id
        WHERE bookings.id = :id
          AND bookings.user_id = :user_id
    ');
    $statement->execute(['id' => $bookingId, 'user_id' => $userId]);
    $booking = $statement->fetch();

    if ($booking === false) {
        return 'not_found';
    }
    if ($booking['status'] !== 'completed') {
        return 'not_completed';
    }
    if ($booking['review_id'] !== null) {
        return 'already_reviewed';
    }

    try {
        $statement = db()->prepare('
            INSERT INTO reviews (booking_id, rating, comment)
            VALUES (:booking_id, :rating, :comment)
        ');
        $statement->execute(['booking_id' => $bookingId, 'rating' => $rating, 'comment' => $comment]);
    } catch (PDOException $error) {
        // UNIQUE(booking_id) в БД защищает от двух одновременных отзывов на одну бронь.
        if ($error->getCode() === '23000') {
            return 'already_reviewed';
        }
        throw $error;
    }

    return 'ok';
}
