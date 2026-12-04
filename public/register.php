<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD', 'POST']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    abort_page(501, 'Registration is in development.');
}

$pageTitle = 'Create an account';
$activePage = 'login';
$message = 'Account registration is in development. Existing accounts can sign in.';
$links = ['/login.php' => 'Sign in'];
require dirname(__DIR__) . '/app/stub-page.php';
