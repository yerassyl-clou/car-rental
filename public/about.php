<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);

// Эти данные задают заголовок и активную ссылку в общей шапке.
$pageTitle = 'About';
$activePage = 'about';
$pageStyles = ['/assets/css/info.css'];
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container core-page info-page" tabindex="-1">
    <header class="info-intro">
        <h1>About DriveGo</h1>
        <p>DriveGo brings the car rental process online. Compare cars and daily rates, check availability for your dates, and manage your bookings in one place.</p>
        <a class="button button--primary" href="/cars.php">Browse cars</a>
    </header>

    <section class="info-section" aria-labelledby="rental-steps">
        <h2 id="rental-steps">How booking works</h2>
        <ol class="info-steps">
            <li>
                <h3>Choose a car</h3>
                <p>Filter the catalog by category or price and open a car to see its features.</p>
            </li>
            <li>
                <h3>Check your dates</h3>
                <p>Enter your pickup and return dates to check availability and see the estimated total.</p>
            </li>
            <li>
                <h3>Request a booking</h3>
                <p>Sign in as a customer and submit your request. It starts as pending while an administrator reviews it.</p>
            </li>
        </ol>
    </section>

    <div class="info-section info-columns">
        <section aria-labelledby="booking-tools">
            <h2 id="booking-tools">Manage your rental</h2>
            <p>Use your <a href="/profile.php">profile</a> to track booking status, view past rentals, cancel eligible bookings before pickup, and leave a review after a rental is completed.</p>
        </section>
        <section aria-labelledby="student-project">
            <h2 id="student-project">A KBTU student project</h2>
            <p>DriveGo was built for the Web Programming course at the Kazakh-British Technical University (KBTU). The site demonstrates how a catalog, customer accounts, and administrator tools work together in a car rental application.</p>
        </section>
    </div>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
