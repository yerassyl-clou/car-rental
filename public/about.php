<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);

$pageTitle = 'About';
$activePage = 'about';
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container">
    <h1>About DriveGo</h1>
    <p>DriveGo is a student project that brings car browsing, rental dates and booking management into one website.</p>
    <p><a class="button button--primary" href="/cars.php">Browse cars</a></p>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
