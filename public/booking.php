<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/catalog.php';
require dirname(__DIR__) . '/app/booking_create.php';
require_method(['GET', 'HEAD', 'POST']);

// HTML и API проверяют роль и CSRF до любого изменения БД.
$user = require_customer();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$input = $isPost ? $_POST : $_GET;
$carId = request_id($input['car_id'] ?? null);
$pickup = is_string($input['pickup_date'] ?? null) ? $input['pickup_date'] : '';
$return = is_string($input['return_date'] ?? null) ? $input['return_date'] : '';
$key = bin2hex(random_bytes(16));
$fields = [];
$message = '';

if ($isPost) {
    require_csrf();
    $submittedKey = is_string($_POST['request_key'] ?? null) ? $_POST['request_key'] : '';
    $result = booking_create($user['id'], $carId, $pickup, $return, $submittedKey);
    if (isset($result['data'])) {
        redirect($result['data']['confirmation_url']);
    }
    if ($result['status'] === 404) {
        abort_page(404, $result['message']);
    }
    http_response_code($result['status']);
    $fields = $result['fields'];
    $message = $result['message'];
}

if (!$isPost && $carId === null) {
    abort_page(400, 'Choose a car to start a booking.');
}
$car = $carId === null ? null : catalog_find_car($carId);
if ($carId !== null && $car === null) {
    abort_page(404, 'This car is unavailable.');
}
if ($car === null) {
    abort_page(422, 'Choose a car to start a booking.');
}

// Даты из каталога сразу проверяем и при возможности показываем предварительную цену.
$quote = null;
if (!$isPost && (array_key_exists('pickup_date', $input) || array_key_exists('return_date', $input))
    && ($pickup !== '' || $return !== '' || is_array($input['pickup_date'] ?? null)
        || is_array($input['return_date'] ?? null))) {
    $fields = rental_date_errors($pickup, $return);
    if ($fields) {
        http_response_code(422);
        $message = 'Check the booking fields.';
    } else {
        $quote = booking_quote($carId, $pickup, $return);
    }
}

$name = $car['brand'] . ' ' . $car['model'];
$today = rental_today()->format('Y-m-d');
$pageTitle = 'Book ' . $name;
$activePage = 'cars';
$pageStyles = ['/assets/css/catalog.css', '/assets/css/booking.css'];
$pageScripts = ['/assets/js/booking.js'];
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container catalog-page">
    <a class="text-link" href="<?= h(catalog_car_link('/car-details.php', 'id', $carId, $input)) ?>">Back to car details</a>
    <h1>Book <?= h($name) ?></h1>
    <p>Daily rate: <strong>$<?= h($car['daily_rate']) ?></strong> USD</p>
    <form id="booking-form" class="booking-form" method="post" action="/booking.php">
        <input type="hidden" name="car_id" value="<?= $carId ?>">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="request_key" value="<?= h($key) ?>">
        <?php foreach (['pickup_date' => ['Pickup date', $pickup], 'return_date' => ['Return date', $return]] as $field => [$label, $value]): ?>
            <?php $error = $fields[$field] ?? ''; ?>
            <div class="form-field">
                <label for="<?= $field ?>"><?= $label ?></label>
                <input class="input" type="date" name="<?= $field ?>" id="<?= $field ?>" required min="<?= h($today) ?>"
                    value="<?= h(rental_date($value) ? $value : '') ?>" aria-describedby="booking-error-<?= $field ?>">
                <span id="booking-error-<?= $field ?>" class="field-error"<?= $error === '' ? ' hidden' : '' ?>><?= h($error) ?></span>
            </div>
        <?php endforeach; ?>
        <div class="booking-actions">
            <button id="quote-button" class="button button--secondary" type="button" hidden>Check availability</button>
            <button id="booking-submit" class="button button--primary" type="submit">Request booking</button>
        </div>
        <p id="quote-status" role="status" aria-live="polite">
            <?php if ($quote !== null && $quote['available']): ?>
                Available for <?= $quote['days'] ?> day(s). Estimated total: $<?= h($quote['total']) ?> USD.
            <?php elseif ($quote !== null): ?>
                This car is booked for these dates.
            <?php endif; ?>
        </p>
        <p id="booking-status" role="alert"><?= h($message) ?> <?= h($fields['request_key'] ?? '') ?></p>
        <p class="form-note">The server confirms availability and calculates the final price when you submit.</p>
    </form>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
