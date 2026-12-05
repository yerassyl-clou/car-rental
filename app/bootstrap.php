<?php

declare(strict_types=1);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/http.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/rental.php';

// Даты интерфейса считаем по Алматы, ошибки отправляем в закрытый лог.
date_default_timezone_set('Asia/Almaty');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler('handle_application_error');

// Встроенный PHP-сервер отправляет неизвестные пути в ближайший index.php.
if (!empty($_SERVER['PATH_INFO'])) {
    if (defined('DRIVEGO_JSON_REQUEST') && DRIVEGO_JSON_REQUEST) {
        json_error('not_found', 'This route does not exist.', 404);
    }
    abort_page(404, 'This route does not exist.');
}

if (PHP_SAPI !== 'cli') {
    // Идентификатор передаём только в cookie. Под HTTPS включаем Secure.
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $sessionStarted = session_start([
        'name' => 'drivego_session',
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'cookie_httponly' => true,
        'cookie_secure' => $secure,
        'cookie_samesite' => 'Lax',
        'cookie_path' => '/',
    ]);
    if (!$sessionStarted) {
        throw new RuntimeException('Could not start the session.');
    }
}
