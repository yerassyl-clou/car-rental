<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);

// Контакт ведёт в настоящий трекер проекта. Страница не принимает сообщения.
$pageTitle = 'Contact';
$activePage = 'contact';
$pageStyles = ['/assets/css/info.css'];
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container core-page info-page" tabindex="-1">
    <header class="info-intro">
        <h1>Contact</h1>
        <p>Find answers to common booking questions or share feedback about the DriveGo project.</p>
    </header>

    <div class="info-section info-columns contact-columns">
        <section class="contact-feedback" aria-labelledby="project-feedback">
            <h2 id="project-feedback">Project feedback</h2>
            <p>Use GitHub Issues to report a bug or suggest an improvement. To report a bug, sign in to GitHub and include the page and steps that led to the problem. Keep personal details out of the public issue.</p>
            <a class="button button--primary" href="https://github.com/yerassyl-clou/car-rental/issues">Open GitHub Issues</a>
        </section>

        <section aria-labelledby="rental-faq">
            <h2 id="rental-faq">Rental FAQ</h2>
            <dl class="rental-faq">
                <dt>How do I check availability and price?</dt>
                <dd>Pick your dates in the <a href="/cars.php">car catalog</a> to see available cars. The booking page shows the estimated total for the dates you choose. Rentals run from 1 to 30 days.</dd>
                <dt>Where can I see my booking status?</dt>
                <dd>Open your <a href="/profile.php">profile</a> to see the status. New requests start as pending until an administrator confirms or cancels them.</dd>
                <dt>Can I cancel a booking?</dt>
                <dd>Yes. You can cancel your own pending or confirmed bookings from your profile before the pickup date.</dd>
            </dl>
            <p><a class="text-link" href="/about.php">See how booking works</a></p>
        </section>
    </div>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
