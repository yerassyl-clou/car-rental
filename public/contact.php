<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);

// Контакт ведёт в настоящий трекер проекта. Страница не принимает сообщения.
$pageTitle = 'Contact';
$activePage = 'contact';
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container core-page info-page" tabindex="-1">
    <h1>Contact</h1>
    <p>To share feedback or report a problem, open GitHub Issues. Sign in to GitHub and submit your message there.</p>
    <p><a class="button button--primary" href="https://github.com/yerassyl-clou/car-rental/issues">Open GitHub Issues</a></p>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
