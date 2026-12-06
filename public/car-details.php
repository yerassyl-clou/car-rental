<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/catalog.php';
require_method(['GET', 'HEAD']);

// Показываем общие сведения и характеристики только активной машины.
$carId = request_id($_GET['id'] ?? null);
if ($carId === null) {
    abort_page(400, 'Choose a car to view its details.');
}
$car = catalog_find_car($carId);
if ($car === null) {
    abort_page(404, 'This car is unavailable.');
}
$features = catalog_features($carId);

$name = $car['brand'] . ' ' . $car['model'];
$pageTitle = $name;
$activePage = 'cars';
$pageStyles = ['/assets/css/catalog.css'];
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container catalog-page">
    <a class="text-link" href="/cars.php">Back to cars</a>
    <div class="detail-layout">
        <div class="car-image detail-image">
            <?php if ($car['image_path'] !== null): ?>
                <img src="<?= h($car['image_path']) ?>" alt="<?= h($name) ?>">
            <?php else: ?>
                <span>Image unavailable</span>
            <?php endif; ?>
        </div>
        <section>
            <p class="car-category"><?= h($car['category']) ?></p>
            <h1><?= h($name) ?></h1>
            <p><?= h($car['description']) ?></p>
            <dl class="rental-facts">
                <div><dt>Year</dt><dd><?= $car['model_year'] ?></dd></div>
                <div><dt>Seats</dt><dd><?= $car['seats'] ?></dd></div>
                <div><dt>Transmission</dt><dd><?= h(ucfirst($car['transmission'])) ?></dd></div>
                <div><dt>Daily rate</dt><dd>$<?= h($car['daily_rate']) ?></dd></div>
            </dl>
            <h2>Features</h2>
            <?php if ($features): ?>
                <ul class="feature-list">
                    <?php foreach ($features as $feature): ?>
                        <li><?= h($feature) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No features listed.</p>
            <?php endif; ?>
            <a class="button button--primary" href="<?= h(catalog_car_link('/booking.php', 'car_id', $carId, $_GET)) ?>">Book this car</a>
        </section>
    </div>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
