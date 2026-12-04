<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);
require_customer();

$carId = request_id($_GET['car_id'] ?? null);
if ($carId === null) {
    abort_page(400, 'Choose a car to start a booking.');
}

$statement = db()->prepare('SELECT 1 FROM cars WHERE id = :id AND is_active = 1');
$statement->execute(['id' => $carId]);
if (!$statement->fetchColumn()) {
    abort_page(404, 'This car is unavailable.');
}

$pageTitle = 'Booking';
$activePage = 'cars';
$message = 'Date selection, price quotes and booking submission are in development.';
$links = ['/car-details.php?id=' . $carId => 'Back to car details'];
require dirname(__DIR__) . '/app/stub-page.php';
