<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD', 'POST']);
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    abort_page(501, 'Profile changes, booking cancellations and reviews are in development.');
}

$pageTitle = 'Profile';
$activePage = 'profile';
$message = 'Profile editing, booking history and reviews are in development.';
$links = ['/cars.php' => 'Browse cars'];
require dirname(__DIR__) . '/app/stub-page.php';
