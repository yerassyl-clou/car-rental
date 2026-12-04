<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);

$carId = request_id($_GET['id'] ?? null);
if ($carId === null) {
    abort_page(400, 'Choose a car to view its details.');
}

$statement = db()->prepare('SELECT 1 FROM cars WHERE id = :id AND is_active = 1');
$statement->execute(['id' => $carId]);
if (!$statement->fetchColumn()) {
    abort_page(404, 'This car is unavailable.');
}

$pageTitle = 'Car details';
$activePage = 'cars';
$message = 'Full specifications and rental quotes are in development.';
$links = ['/booking.php?car_id=' . $carId => 'Open booking', '/cars.php' => 'Back to cars'];
require dirname(__DIR__) . '/app/stub-page.php';
