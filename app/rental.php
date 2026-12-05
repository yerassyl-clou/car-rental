<?php

declare(strict_types=1);

// Определяем текущую дату по времени Алматы.
function rental_today(): DateTimeImmutable
{
    return new DateTimeImmutable('today', new DateTimeZone('Asia/Almaty'));
}

// Принимаем только существующую дату в формате ГГГГ-ММ-ДД.
function rental_date(string $value): ?DateTimeImmutable
{
    if (preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value) !== 1 || $value < '1000-01-01') {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Asia/Almaty'));
    return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
}

// Проверяем даты формы и возвращаем сообщения по полям.
/** @return array<string, string> */
function rental_date_errors(string $pickup, string $return, ?DateTimeImmutable $today = null): array
{
    $pickupDate = rental_date($pickup);
    $returnDate = rental_date($return);
    $errors = [];

    if ($pickupDate === null) {
        $errors['pickup_date'] = 'Enter a valid pickup date.';
    } elseif ($pickupDate->format('Y-m-d') < ($today ?? rental_today())->format('Y-m-d')) {
        $errors['pickup_date'] = 'Pickup must be today or later.';
    }

    if ($returnDate === null) {
        $errors['return_date'] = 'Enter a valid return date.';
    } elseif ($pickupDate !== null) {
        $days = (int) $pickupDate->diff($returnDate)->format('%r%a');
        if ($days < 1 || $days > 30) {
            $errors['return_date'] = 'Choose a return date from 1 to 30 nights after pickup.';
        }
    }

    return $errors;
}

// Получаем разницу дат в ночах с учётом знака.
function rental_nights(DateTimeImmutable $pickup, DateTimeImmutable $return): int
{
    return (int) $pickup->diff($return)->format('%r%a');
}

// Считаем сумму в целых центах, чтобы избежать округления.
function rental_total(string $dailyRate, int $nights): string
{
    if (preg_match('/\A[0-9]{1,8}\.[0-9]{2}\z/', $dailyRate) !== 1 || $nights < 1 || $nights > 30) {
        throw new InvalidArgumentException('A decimal daily rate and 1–30 nights are required.');
    }

    $cents = (int) str_replace('.', '', $dailyRate) * $nights;
    if ($cents < 1 || $cents > 9999999999) {
        throw new InvalidArgumentException('The total is outside the supported money range.');
    }

    return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
}

// Проверяем переход брони по статусу, роли, владельцу и датам.
function can_transition_booking(
    string $currentStatus,
    string $newStatus,
    string $role,
    bool $ownsBooking,
    string $pickup,
    string $return,
    ?DateTimeImmutable $today = null
): bool {
    if (!in_array($currentStatus, ['pending', 'confirmed'], true)
        || rental_date($pickup) === null
        || rental_date($return) === null
        || $return <= $pickup
    ) {
        return false;
    }

    $date = ($today ?? rental_today())->format('Y-m-d');
    if ($newStatus === 'cancelled') {
        return ($role === 'admin' && ($currentStatus === 'pending' || $pickup > $date))
            || ($role === 'customer' && $ownsBooking && $pickup > $date);
    }

    if ($role !== 'admin') {
        return false;
    }

    return ($currentStatus === 'pending' && $newStatus === 'confirmed')
        || ($currentStatus === 'confirmed' && $newStatus === 'completed' && $return <= $date);
}
