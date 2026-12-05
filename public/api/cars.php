<?php

declare(strict_types=1);

const DRIVEGO_JSON_REQUEST = true;
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/catalog.php';
require_method(['GET'], true);

// Та же проверка и выборка, что и для обычной HTML-формы.
[$filters, $errors] = catalog_filters($_GET);
if ($errors) {
    json_error('validation_error', 'Check the search fields.', 422, $errors);
}
json_ok(catalog_search($filters));
