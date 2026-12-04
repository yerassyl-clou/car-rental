<?php

declare(strict_types=1);

const DRIVEGO_JSON_REQUEST = true;
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_method(['POST'], true);
require_customer(true);
require_csrf(true);

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
if ($contentType !== 'application/json') {
    json_error('unsupported_media_type', 'Send an application/json request.', 415);
}

json_error('not_implemented', 'Booking creation is in development.', 501);
