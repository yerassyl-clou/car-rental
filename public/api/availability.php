<?php

declare(strict_types=1);

const DRIVEGO_JSON_REQUEST = true;
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_method(['GET'], true);

json_error('not_implemented', 'The availability API is in development.', 501);
