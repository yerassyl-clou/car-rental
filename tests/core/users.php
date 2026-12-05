<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/database.php';

if (($argv[1] ?? '') === 'count') {
    echo db()->query('SELECT COUNT(*) FROM users')->fetchColumn(), "\n";
    exit;
}

$prefix = getenv('TEST_USER_PREFIX');
if ($prefix === false) {
    exit(1);
}

// Сверяем данные с сервером и проверяем хеши, не выводя их в отчёт.
$statement = db()->prepare(
    'SELECT first_name, last_name, role, password_hash
     FROM users
     WHERE email = :email'
);
$passwords = [
    'a' => 'CorePass1234',
    'b' => 'CorePass1234',
    '72' => str_repeat('0', 72),
    'spaces' => ' CorePass1234 ',
];
$hashes = [];
foreach ($passwords as $suffix => $password) {
    $statement->execute(['email' => "$prefix-$suffix@example.test"]);
    $user = $statement->fetch();
    if ($user === false || $user['role'] !== 'customer') {
        fwrite(STDERR, "FAIL expected customer row\n");
        exit(1);
    }

    if ($suffix === 'a' && ($user['first_name'] !== "O'Neil" || $user['last_name'] !== 'A&B')) {
        fwrite(STDERR, "FAIL stored name is different from the input\n");
        exit(1);
    }

    $hash = $user['password_hash'];
    $info = password_get_info($hash);
    if ($info['algoName'] !== 'bcrypt' || $info['options']['cost'] !== 12 || !password_verify($password, $hash)) {
        fwrite(STDERR, "FAIL expected a matching bcrypt hash with cost 12\n");
        exit(1);
    }
    $hashes[$suffix] = $hash;
}

if ($hashes['a'] === $hashes['b']) {
    fwrite(STDERR, "FAIL identical passwords have identical hashes\n");
    exit(1);
}

echo "PASS four customer rows, bcrypt cost 12, password_verify and different salts\n";
