<?php

declare(strict_types=1);

// Экранируем вывод в HTML, включая кавычки в значениях атрибутов.
function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Завершаем запрос редиректом. 303 отправляет браузер на GET после POST.
function redirect(string $path, int $status = 303): never
{
    header('Location: ' . $path, true, $status);
    exit;
}

// Успешный ответ использует согласованную структуру ответа API.
function json_ok(mixed $data, int $status = 200): never
{
    $payload = ['ok' => true, 'data' => $data, 'error' => null];
    send_json($payload, $status);
}

// Передаём код, сообщение и объект ошибок полей даже без полей.
function json_error(
    string $code,
    string $message,
    int $status,
    array $fields = []
): never {
    $payload = ['ok' => false, 'data' => null, 'error' => [
        'code' => $code,
        'message' => $message,
        'fields' => (object) $fields,
    ]];
    send_json($payload, $status);
}

// Отдаём UTF-8 JSON с HTTP-статусом и запрещаем хранить его в кеше.
function send_json(array $payload, int $status): never
{
    $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo $body;
    exit;
}

// Случайный токен создаём один раз и держим в сессии.
function csrf_token(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

// Сравниваем токены через hash_equals, который не выдаёт совпавшую часть по времени.
function verify_csrf(?string $token): bool
{
    return $token !== null && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Читаем токен из POST-формы или HTTP-заголовка JSON-запроса.
function require_csrf(bool $json = false): void
{
    $token = $json ? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null) : ($_POST['csrf_token'] ?? null);
    if (verify_csrf(is_string($token) ? $token : null)) {
        return;
    }

    if ($json) {
        json_error('invalid_csrf', 'Your session token is missing or expired.', 403);
    }

    abort_page(403, 'Your session token is missing or expired. Reload the page and try again.');
}

// Отклоняем неподдерживаемый метод и сообщаем разрешённые методы.
function require_method(array $methods, bool $json = false): void
{
    if (in_array($_SERVER['REQUEST_METHOD'] ?? '', $methods, true)) {
        return;
    }

    header('Allow: ' . implode(', ', $methods));
    if ($json) {
        json_error('method_not_allowed', 'This request method is unavailable.', 405);
    }

    abort_page(405, 'This request method is unavailable.');
}

// Проверяем строковый ID из URL или формы в диапазоне UNSIGNED INT.
function request_id(mixed $value): ?int
{
    if (!is_string($value)) {
        return null;
    }

    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    return $id === false ? null : $id;
}

// Завершаем запрос небольшой страницей ошибки, независимой от БД.
function abort_page(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>DriveGo</title><main><h1>DriveGo</h1><p>' . h($message)
        . '</p><a href="/index.php">Return home</a></main></html>';
    exit;
}

// Возвращаем безопасную ошибку 500 в формате текущего маршрута.
function handle_application_error(Throwable $error): void
{
    // В логах сохраняем место сбоя без SQL, параметров запроса или паролей.
    error_log(sprintf('DriveGo error: %s (%s:%d)', get_class($error), basename($error->getFile()), $error->getLine()));
    if (defined('DRIVEGO_JSON_REQUEST') && DRIVEGO_JSON_REQUEST) {
        json_error('internal_error', 'The request could not be completed.', 500);
    }

    abort_page(500, 'The request could not be completed. Try again later.');
}
