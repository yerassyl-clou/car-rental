<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_method(['GET', 'HEAD', 'POST']);
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    abort_page(501, 'Administrative changes are in development.');
}

$pageTitle = 'Admin';
$activePage = 'admin';
$message = 'Fleet management, booking moderation and reports are in development.';
$links = ['/index.php' => 'Return home'];
require dirname(__DIR__, 2) . '/app/stub-page.php';
