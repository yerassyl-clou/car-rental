<?php

declare(strict_types=1);

function current_user(): ?array
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId)) {
        return null;
    }

    $statement = db()->prepare('SELECT id, first_name, last_name, email, role FROM users WHERE id = :id');
    $statement->execute(['id' => $userId]);
    $user = $statement->fetch();
    if ($user === false) {
        unset($_SESSION['user_id']);
        return null;
    }

    $user['id'] = (int) $user['id'];
    return $user;
}

function require_login(bool $json = false): array
{
    $user = current_user();
    if ($user !== null) {
        header('Cache-Control: no-store');
        return $user;
    }

    if ($json) {
        json_error('authentication_required', 'Sign in to continue.', 401);
    }

    redirect('/login.php');
}

function require_admin(bool $json = false): array
{
    return require_role('admin', $json);
}

function require_customer(bool $json = false): array
{
    return require_role('customer', $json);
}

function require_role(string $role, bool $json): array
{
    $user = require_login($json);
    if ($user['role'] === $role) {
        return $user;
    }

    if ($json) {
        json_error('forbidden', 'Your account cannot access this resource.', 403);
    }

    abort_page(403, 'Your account cannot access this resource.');
}

// Создаём клиента. MySQL проверяет уникальность даже при двух одновременных запросах.
function register_customer(string $firstName, string $lastName, string $email, string $password): ?int
{
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    // Явно задаём роль клиента, а значения формы передаём отдельно от SQL.
    $statement = db()->prepare(
        "INSERT INTO users (first_name, last_name, email, password_hash, role)
         VALUES (:first_name, :last_name, :email, :password_hash, 'customer')"
    );
    try {
        $statement->execute([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => strtolower($email),
            'password_hash' => $hash,
        ]);
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) === 1062) {
            return null;
        }
        throw $error;
    }

    return (int) db()->lastInsertId();
}

// После входа или регистрации создаём новый ID и очищаем гостевые данные сессии.
function start_user_session(int $userId): void
{
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Could not renew the session.');
    }

    $_SESSION = ['user_id' => $userId];
}

function sign_in(string $email, string $password): bool
{
    // Постоянная нагрузка проверки пароля для неизвестного адреса.
    $dummyHash = '$2y$12$SInbOYmX9R7BZY5fCYHMdOb0RaYEcNAmjRJ.in/C2VKkXTxzZd4cS';
    $statement = db()->prepare('SELECT id, password_hash FROM users WHERE email = :email LIMIT 1');
    $statement->execute(['email' => strtolower(trim($email))]);
    $user = $statement->fetch();
    $valid = password_verify($password, $user['password_hash'] ?? $dummyHash);
    if ($user === false || !$valid) {
        return false;
    }

    start_user_session((int) $user['id']);
    return true;
}

function sign_out(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
    session_destroy();
}
