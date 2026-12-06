<?php

declare(strict_types=1);

// Страница профиля: свои данные, история броней (Q06), отмена брони и отзывы.
require dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/profile.php';
require_method(['GET', 'HEAD', 'POST']);
$user = require_login();

$errors = [];
$reviewErrors = [];
$reviewBookingId = null;
$conflict = null;
$form = [
    'first_name' => $user['first_name'],
    'last_name' => $user['last_name'],
    'email' => $user['email'],
];

// Обработка обычных POST-форм. Каждая форма передаёт поле action.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_text('action');

    if ($action === 'update_profile') {
        // Обновляем только свой профиль: id берём из сессии.
        $form = [
            'first_name' => post_text('first_name', " \t\n\r\v"),
            'last_name' => post_text('last_name', " \t\n\r\v"),
            'email' => post_text('email'),
        ];
        $errors = update_profile($user['id'], $form['first_name'], $form['last_name'], $form['email']);
        if ($errors === []) {
            set_flash('Your profile was updated.');
            redirect('/profile.php');
        }
        http_response_code(422);
    } elseif ($action === 'cancel_booking') {
        // Отмена своей брони через общую транзакцию смены статуса.
        $bookingId = request_id($_POST['booking_id'] ?? null);
        if ($bookingId === null) {
            abort_page(404, 'Booking not found.');
        }
        $result = change_booking_status($bookingId, 'cancelled', $user, true);
        if ($result === 'not_found') {
            abort_page(404, 'Booking not found.');
        }
        if ($result === 'ok') {
            set_flash('Booking #' . $bookingId . ' was cancelled.');
            redirect('/profile.php');
        }
        http_response_code(409);
        $conflict = 'Booking #' . $bookingId . ' can no longer be cancelled. Only pending or confirmed bookings can be cancelled before the pickup date.';
    } elseif ($action === 'create_review') {
        // Отзыв: сначала проверяем поля, затем владельца и статус брони.
        $bookingId = request_id($_POST['booking_id'] ?? null);
        if ($bookingId === null) {
            abort_page(404, 'Booking not found.');
        }
        $reviewBookingId = $bookingId;
        $reviewErrors = validate_review(post_text('rating'), post_text('comment'));
        if ($reviewErrors !== []) {
            http_response_code(422);
        } else {
            $result = create_review($user['id'], $bookingId, (int) post_text('rating'), post_text('comment'));
            if ($result === 'not_found') {
                abort_page(404, 'Booking not found.');
            }
            if ($result === 'ok') {
                set_flash('Thank you! Your review was saved.');
                redirect('/profile.php');
            }
            http_response_code(409);
            $conflict = $result === 'already_reviewed'
                ? 'This booking already has a review.'
                : 'You can review a booking only after it is completed.';
        }
    } else {
        abort_page(400, 'Unknown action.');
    }
}

$flash = take_flash();
$bookings = get_bookings($user['id']);

$pageTitle = 'Profile';
$activePage = 'profile';
$pageStyles = ['/assets/css/profile.css'];
$pageScripts = ['/assets/js/profile.js'];
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container profile-page">
    <h1>My profile</h1>

    <?php if ($flash !== null): ?>
        <p class="alert alert--success" role="status"><?= h($flash) ?></p>
    <?php endif; ?>
    <?php if ($conflict !== null): ?>
        <p class="alert alert--error" role="alert"><?= h($conflict) ?></p>
    <?php endif; ?>

    <section class="card profile-card" aria-labelledby="details-title">
        <h2 id="details-title">My details</h2>
        <?php if ($errors !== []): ?>
            <p class="alert alert--error" role="alert">Please correct the highlighted fields.</p>
        <?php endif; ?>
        <form class="profile-form" method="post" action="/profile.php" novalidate data-validate="profile">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_profile">
            <div class="form-field">
                <label for="first_name">First name</label>
                <input class="input" id="first_name" name="first_name" maxlength="60" required
                       value="<?= h($form['first_name']) ?>" <?= field_error_attributes($errors, 'first_name') ?>>
                <?= field_error($errors, 'first_name') ?>
            </div>
            <div class="form-field">
                <label for="last_name">Last name</label>
                <input class="input" id="last_name" name="last_name" maxlength="60" required
                       value="<?= h($form['last_name']) ?>" <?= field_error_attributes($errors, 'last_name') ?>>
                <?= field_error($errors, 'last_name') ?>
            </div>
            <div class="form-field">
                <label for="email">Email</label>
                <input class="input" id="email" name="email" type="email" maxlength="254" required
                       value="<?= h($form['email']) ?>" <?= field_error_attributes($errors, 'email') ?>>
                <?= field_error($errors, 'email') ?>
            </div>
            <p class="form-note">Role: <?= h($user['role']) ?></p>
            <button class="button button--primary" type="submit">Save changes</button>
        </form>
    </section>

    <section aria-labelledby="history-title">
        <h2 id="history-title">My bookings</h2>
        <?php if ($bookings === []): ?>
            <p class="alert">You have no bookings yet. <a class="text-link" href="/cars.php">Browse cars</a></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Car</th>
                        <th scope="col">Pickup</th>
                        <th scope="col">Return</th>
                        <th scope="col">Total</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <?php
                        // Кнопку отмены показываем, только если правила аренды её разрешают.
                        $canCancel = can_transition_booking(
                            $booking['status'], 'cancelled', 'customer', true,
                            $booking['pickup_date'], $booking['return_date']
                        );
                        $canReview = $booking['status'] === 'completed' && $booking['review_rating'] === null;
                        $bookingId = (int) $booking['id'];
                        ?>
                        <tr>
                            <td><?= $bookingId ?></td>
                            <td><?= h($booking['brand'] . ' ' . $booking['model']) ?></td>
                            <td><?= h($booking['pickup_date']) ?></td>
                            <td><?= h($booking['return_date']) ?></td>
                            <td>$<?= h($booking['total']) ?></td>
                            <td><span class="status status--<?= h($booking['status']) ?>"><?= h($booking['status']) ?></span></td>
                            <td>
                                <?php if ($canCancel): ?>
                                    <form method="post" action="/profile.php" data-confirm="Cancel booking #<?= $bookingId ?>?">
                                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="cancel_booking">
                                        <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                                        <button class="button button--secondary button--small" type="submit">Cancel</button>
                                    </form>
                                <?php elseif ($booking['review_rating'] !== null): ?>
                                    Reviewed: <?= (int) $booking['review_rating'] ?>/5
                                <?php elseif ($canReview): ?>
                                    <details class="review-box" <?= $reviewBookingId === $bookingId ? 'open' : '' ?>>
                                        <summary>Leave a review</summary>
                                        <?php $boxErrors = $reviewBookingId === $bookingId ? $reviewErrors : []; ?>
                                        <form method="post" action="/profile.php" novalidate data-validate="review">
                                            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="create_review">
                                            <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                                            <div class="form-field">
                                                <label for="rating-<?= $bookingId ?>">Rating</label>
                                                <select class="input" id="rating-<?= $bookingId ?>" name="rating" required<?= field_error_attributes($boxErrors, 'rating', 'rating-' . $bookingId) ?>>
                                                    <option value="">Choose…</option>
                                                    <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                                                        <option value="<?= $stars ?>"><?= $stars ?></option>
                                                    <?php endfor; ?>
                                                </select>
                                                <?= field_error($boxErrors, 'rating', 'rating-' . $bookingId) ?>
                                            </div>
                                            <div class="form-field">
                                                <label for="comment-<?= $bookingId ?>">Comment</label>
                                                <textarea class="input" id="comment-<?= $bookingId ?>" name="comment" rows="3"
                                                          maxlength="1000" required<?= field_error_attributes($boxErrors, 'comment', 'comment-' . $bookingId) ?>></textarea>
                                                <?= field_error($boxErrors, 'comment', 'comment-' . $bookingId) ?>
                                            </div>
                                            <button class="button button--primary button--small" type="submit">Send review</button>
                                        </form>
                                    </details>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
