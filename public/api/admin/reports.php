<?php

declare(strict_types=1);

const DRIVEGO_JSON_REQUEST = true;
require dirname(__DIR__, 3) . '/app/bootstrap.php';
require_method(['GET'], true);
require_admin(true);

json_error('not_implemented', 'The reports API is in development.', 501);
