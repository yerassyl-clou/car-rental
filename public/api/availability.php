<?php

declare(strict_types=1);

const DRIVEGO_JSON_REQUEST = true;
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/catalog.php';
require dirname(__DIR__, 2) . '/app/booking_create.php';
require_method(['GET'], true);

// Берём только скалярные даты и проверяем правила аренды на сервере.
$carId = request_id($_GET['car_id'] ?? null);
$pickup = is_string($_GET['pickup_date'] ?? null) ? $_GET['pickup_date'] : '';
$return = is_string($_GET['return_date'] ?? null) ? $_GET['return_date'] : '';
$errors = rental_date_errors($pickup, $return);
if ($carId === null) {
    $errors['car_id'] = 'Choose a car.';
}
if ($errors) {
    json_error('validation_error', 'Check the booking fields.', 422, $errors);
}

$quote = booking_quote($carId, $pickup, $return);
if ($quote === null) {
    json_error('not_found', 'This car is unavailable.', 404);
}
json_ok($quote);
