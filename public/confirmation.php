<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);
$user = require_customer();

$bookingId = request_id($_GET['id'] ?? null);
if ($bookingId === null) {
    abort_page(400, 'A booking reference is required.');
}

// Читаем чек только по номеру брони и владельцу из сессии.
$statement = db()->prepare('
    SELECT bookings.pickup_date, bookings.return_date, bookings.daily_rate,
           bookings.total, bookings.status, brands.name AS brand, cars.model
    FROM bookings
    JOIN cars ON cars.id = bookings.car_id
    JOIN brands ON brands.id = cars.brand_id
    WHERE bookings.id = :id AND bookings.user_id = :user_id');
$statement->execute(['id' => $bookingId, 'user_id' => $user['id']]);
$booking = $statement->fetch();
if (!$booking) {
    abort_page(404, 'Booking not found.');
}

$days = rental_nights(rental_date($booking['pickup_date']), rental_date($booking['return_date']));
$pageTitle = 'Booking confirmation';
$activePage = 'profile';
$pageStyles = ['/assets/css/catalog.css', '/assets/css/booking.css'];
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container catalog-page">
    <section class="booking-receipt">
        <h1>Booking confirmation</h1>
        <p>Reference #<?= $bookingId ?></p>
        <h2><?= h($booking['brand'] . ' ' . $booking['model']) ?></h2>
        <dl class="rental-facts">
            <div><dt>Pickup</dt><dd><?= h($booking['pickup_date']) ?></dd></div>
            <div><dt>Return</dt><dd><?= h($booking['return_date']) ?></dd></div>
            <div><dt>Rental days</dt><dd><?= $days ?></dd></div>
            <div><dt>Status</dt><dd><?= h(ucfirst($booking['status'])) ?></dd></div>
            <div><dt>Daily rate</dt><dd>$<?= h($booking['daily_rate']) ?> USD</dd></div>
            <div><dt>Total</dt><dd>$<?= h($booking['total']) ?> USD</dd></div>
        </dl>
        <div class="booking-actions">
            <a class="button button--primary" href="/profile.php">Open profile</a>
            <a class="button button--secondary" href="/cars.php">Browse cars</a>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
