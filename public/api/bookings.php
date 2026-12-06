<?php

declare(strict_types=1);

const DRIVEGO_JSON_REQUEST = true;
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/booking_create.php';
require_method(['POST'], true);

// Роль проверяем по сессии, токен JSON-запроса приходит в заголовке.
$user = require_customer(true);
require_csrf(true);
session_write_close();

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
if ($contentType !== 'application/json') {
    json_error('unsupported_media_type', 'Send an application/json request.', 415);
}

$input = json_decode(file_get_contents('php://input'));
if (!is_object($input)) {
    json_error('invalid_json', 'Send a valid JSON object.', 400);
}

// Цена, статус и владелец не принимаются из JSON.
$result = booking_create(
    $user['id'],
    is_int($input->car_id ?? null) ? $input->car_id : null,
    is_string($input->pickup_date ?? null) ? $input->pickup_date : '',
    is_string($input->return_date ?? null) ? $input->return_date : '',
    is_string($input->request_key ?? null) ? $input->request_key : ''
);
if (isset($result['data'])) {
    json_ok($result['data'], $result['status']);
}
json_error($result['code'], $result['message'], $result['status'], $result['fields']);
