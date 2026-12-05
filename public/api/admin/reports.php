<?php

declare(strict_types=1);

// JSON API отчётов Q07–Q10 для admin.js. GET ?from=YYYY-MM-DD&to=YYYY-MM-DD.
const DRIVEGO_JSON_REQUEST = true;
require dirname(__DIR__, 3) . '/app/bootstrap.php';
require_once dirname(__DIR__, 3) . '/app/reports.php';
require_method(['GET'], true);
require_admin(true);

// Проверяем период той же функцией, что и HTML-страница.
$period = report_period($_GET['from'] ?? null, $_GET['to'] ?? null);
if ($period['errors'] !== []) {
    json_error('validation_error', 'Check the report period.', 422, $period['errors']);
}

// Отдаём данные в общем формате {ok, data, error}.
json_ok(get_reports($period['from'], $period['to']));
