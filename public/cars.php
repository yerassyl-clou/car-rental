<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);

$pageTitle = 'Cars';
$activePage = 'cars';
$message = 'The full catalog, filters and availability search are in development.';
$links = ['/index.php#fleet-title' => 'See featured cars'];
require dirname(__DIR__) . '/app/stub-page.php';
