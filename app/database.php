<?php

declare(strict_types=1);

// Открываем одно PDO-соединение на запрос. Повторные вызовы используют его снова.
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    // Локальный файл переопределяет пример конфигурации, сокет имеет приоритет над TCP.
    $path = __DIR__ . '/config.local.php';
    $config = is_file($path) ? require $path : require __DIR__ . '/config.example.php';
    $transport = empty($config['socket'])
        ? 'host=' . $config['host'] . ';port=' . $config['port']
        : 'unix_socket=' . $config['socket'];
    // Включаем исключения и параметры MySQL, строки получаем как массивы по именам колонок.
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
    // Временные метки в БД читаем и записываем в UTC.
    $connection->exec("SET time_zone = '+00:00'");
    $pdo = $connection;

    return $pdo;
}
