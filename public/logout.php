<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['POST']);
require_login();
require_csrf();
sign_out();
redirect('/index.php');
