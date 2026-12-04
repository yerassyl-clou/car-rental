<?php

declare(strict_types=1);

// Страница принимает заголовок, активный пункт меню и описание незавершенного модуля.
require __DIR__ . '/partials/header.php';
?>
<main id="main" class="container">
    <h1><?= h($pageTitle) ?></h1>
    <p class="alert"><?= h($message) ?></p>
    <?php foreach ($links ?? [] as $path => $label): ?>
        <p><a class="button button--secondary" href="<?= h($path) ?>"><?= h($label) ?></a></p>
    <?php endforeach; ?>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
