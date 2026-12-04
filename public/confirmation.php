<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);
$user = require_customer();

$bookingId = request_id($_GET['id'] ?? null);
if ($bookingId === null) {
    abort_page(400, 'A booking reference is required.');
}

$statement = db()->prepare('SELECT 1 FROM bookings WHERE id = :id AND user_id = :user_id');
$statement->execute(['id' => $bookingId, 'user_id' => $user['id']]);
if (!$statement->fetchColumn()) {
    abort_page(404, 'Booking not found.');
}

$pageTitle = 'Booking confirmation';
$activePage = 'profile';
$message = 'Booking confirmation details are in development.';
$links = ['/profile.php' => 'Open profile'];
require dirname(__DIR__) . '/app/stub-page.php';
