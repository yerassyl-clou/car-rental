<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD']);

$pageTitle = 'Contact';
$activePage = 'contact';
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container">
    <h1>Contact</h1>
    <p>Share project feedback or report a problem through GitHub Issues.</p>
    <p><a class="button button--primary" href="https://github.com/yerassyl-clou/car-rental/issues">Open GitHub Issues</a></p>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
