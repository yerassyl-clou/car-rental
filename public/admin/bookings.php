<?php

declare(strict_types=1);

// Админка: все брони (Q06), история статусов и смена статуса в транзакции.
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/admin.php';
require_method(['GET', 'HEAD', 'POST']);
$admin = require_admin();

$conflict = null;

// POST action=change_status: проверка формы, затем общая транзакция change_booking_status().
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (post_text('action') !== 'change_status') {
        abort_page(400, 'Unknown action.');
    }

    $bookingId = request_id($_POST['booking_id'] ?? null);
    $newStatus = post_text('status');
    if ($bookingId === null) {
        abort_page(404, 'Booking not found.');
    }

    // Новый статус только из белого списка. pending назначить нельзя — бронь уже создана.
    if (!in_array($newStatus, ['confirmed', 'completed', 'cancelled'], true)) {
        http_response_code(422);
        $conflict = 'Choose confirmed, completed or cancelled.';
    } else {
        $result = change_booking_status($bookingId, $newStatus, $admin, false);
        if ($result === 'not_found') {
            abort_page(404, 'Booking not found.');
        }
        if ($result === 'ok') {
            set_flash('Booking #' . $bookingId . ' is now ' . $newStatus . '.');
            redirect('/admin/bookings.php');
        }
        // Запрещённый переход или пересечение дат — 409, история не меняется.
        http_response_code(409);
        if ($result === 'conflict') {
            $conflict = 'Booking #' . $bookingId . ' overlaps another active booking for this car and cannot be confirmed.';
        } else {
            $conflict = 'Booking #' . $bookingId . ' cannot change to ' . $newStatus . ' from its current status or dates.';
        }
    }
}

$flash = take_flash();
$bookings = get_bookings(null);
$history = get_status_history();

$pageTitle = 'Admin · Bookings';
$activePage = 'admin';
$pageStyles = ['/assets/css/profile.css', '/assets/css/admin.css'];
$pageScripts = ['/assets/js/admin.js'];
require dirname(__DIR__, 2) . '/app/partials/header.php';
?>
<main id="main" class="container admin-page">
    <h1>Bookings</h1>
    <?php render_admin_nav('bookings'); ?>

    <?php if ($flash !== null): ?>
        <p class="alert alert--success" role="status"><?= h($flash) ?></p>
    <?php endif; ?>
    <?php if ($conflict !== null): ?>
        <p class="alert alert--error" role="alert"><?= h($conflict) ?></p>
    <?php endif; ?>

    <p class="form-note">Allowed: pending → confirmed or cancelled; confirmed → cancelled before pickup; confirmed → completed from the return date.</p>

    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th scope="col">#</th>
                <th scope="col">Customer</th>
                <th scope="col">Car</th>
                <th scope="col">Pickup</th>
                <th scope="col">Return</th>
                <th scope="col">Total</th>
                <th scope="col">Status</th>
                <th scope="col">Change status</th>
                <th scope="col">History</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($bookings as $booking): ?>
                <?php
                $bookingId = (int) $booking['id'];
                $isFinal = in_array($booking['status'], ['completed', 'cancelled'], true);
                ?>
                <tr>
                    <td><?= $bookingId ?></td>
                    <td><?= h($booking['first_name'] . ' ' . $booking['last_name']) ?><br><small><?= h($booking['email']) ?></small></td>
                    <td><?= h($booking['brand'] . ' ' . $booking['model']) ?></td>
                    <td><?= h($booking['pickup_date']) ?></td>
                    <td><?= h($booking['return_date']) ?></td>
                    <td>$<?= h($booking['total']) ?></td>
                    <td><span class="status status--<?= h($booking['status']) ?>"><?= h($booking['status']) ?></span></td>
                    <td>
                        <?php if ($isFinal): ?>
                            Final
                        <?php else: ?>
                            <form class="row-form" method="post" action="/admin/bookings.php"
                                  data-confirm="Change the status of booking #<?= $bookingId ?>?">
                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="action" value="change_status">
                                <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                                <label class="visually-hidden" for="status-<?= $bookingId ?>">New status for booking <?= $bookingId ?></label>
                                <select class="input" id="status-<?= $bookingId ?>" name="status">
                                    <option value="confirmed">confirmed</option>
                                    <option value="completed">completed</option>
                                    <option value="cancelled">cancelled</option>
                                </select>
                                <button class="button button--secondary button--small" type="submit">Apply</button>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td>
                        <details>
                            <summary>Show history (<?= count($history[$bookingId] ?? []) ?>)</summary>
                            <ol class="history-list">
                                <?php foreach ($history[$bookingId] ?? [] as $step): ?>
                                    <li>
                                        <?= h($step['old_status'] ?? 'new') ?> → <?= h($step['new_status']) ?>
                                        <small>by <?= h($step['first_name'] . ' ' . $step['last_name']) ?>, <?= h($step['created_at']) ?> UTC</small>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<?php require dirname(__DIR__, 2) . '/app/partials/footer.php'; ?>
