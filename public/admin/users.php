<?php

declare(strict_types=1);

// Админка: список пользователей и количество их броней (Q04, LEFT JOIN + COUNT). Только чтение.
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/admin.php';
require_method(['GET', 'HEAD']);
require_admin();

$users = get_users_with_booking_counts();

$pageTitle = 'Admin · Users';
$activePage = 'admin';
$pageStyles = ['/assets/css/profile.css', '/assets/css/admin.css'];
require dirname(__DIR__, 2) . '/app/partials/header.php';
?>
<main id="main" class="container admin-page">
    <h1>Users</h1>
    <?php render_admin_nav('users'); ?>

    <div class="table-wrap">
        <table class="table">
            <caption>All accounts with their number of bookings</caption>
            <thead>
            <tr>
                <th scope="col">#</th>
                <th scope="col">Name</th>
                <th scope="col">Email</th>
                <th scope="col">Role</th>
                <th scope="col">Bookings</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $row): ?>
                <tr>
                    <td><?= (int) $row['id'] ?></td>
                    <td><?= h($row['first_name'] . ' ' . $row['last_name']) ?></td>
                    <td><?= h($row['email']) ?></td>
                    <td><?= h($row['role']) ?></td>
                    <td><?= (int) $row['booking_count'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="form-note">Roles cannot be changed here. Accounts are never deleted, so their bookings and history stay intact.</p>
</main>
<?php require dirname(__DIR__, 2) . '/app/partials/footer.php'; ?>
