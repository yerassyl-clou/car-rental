<?php

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $path = __DIR__ . '/config.local.php';
    $config = is_file($path) ? require $path : require __DIR__ . '/config.example.php';
    $transport = empty($config['socket'])
        ? 'host=' . $config['host'] . ';port=' . $config['port']
        : 'unix_socket=' . $config['socket'];
    $connection = new PDO(
        'mysql:' . $transport . ';dbname=' . $config['database'] . ';charset=utf8mb4',
        $config['user'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $connection->exec("SET time_zone = '+00:00'");
    $pdo = $connection;

    return $pdo;
}
