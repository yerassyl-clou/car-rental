<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);

// Эти данные задают заголовок и активную ссылку в общей шапке.
$pageTitle = 'About';
$activePage = 'about';
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container core-page info-page" tabindex="-1">
    <h1>About DriveGo</h1>
    <p>DriveGo is a student project from the Web Programming course at KBTU. It explores how a car rental service can bring a vehicle catalog, rental dates and booking management together.</p>
    <p><a class="button button--primary" href="/cars.php">Browse cars</a></p>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
