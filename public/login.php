<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require_method(['GET', 'HEAD', 'POST']);
header('Cache-Control: no-store');

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) {
    require_csrf();
}
if (current_user() !== null) {
    redirect('/index.php');
}

$email = '';
$error = null;
if ($isPost) {
    // Принимаем только строки. Пароль сохраняем в исходном виде.
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) && sign_in($email, $password)) {
        redirect('/index.php');
    }

    // Одно сообщение для неизвестного адреса и неверного пароля.
    http_response_code(422);
    $error = 'The email or password is incorrect.';
}

$pageTitle = 'Sign in';
$activePage = 'login';
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container core-page auth-page" tabindex="-1">
    <h1>Sign in</h1>
    <?php if ($error !== null): ?>
        <p class="alert" id="login-error" role="alert"><?= h($error) ?></p>
    <?php endif; ?>
    <form class="card auth-form" method="post" action="/login.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <div class="form-field">
            <label for="email">Email</label>
            <input class="input" id="email" name="email" type="email" autocomplete="username" maxlength="254"
                   value="<?= h($email) ?>" required
                   <?php if ($error !== null): ?>aria-describedby="login-error"<?php endif; ?>>
        </div>
        <div class="form-field">
            <label for="password">Password</label>
            <input class="input" id="password" name="password" type="password" autocomplete="current-password" required
                   <?php if ($error !== null): ?>aria-describedby="login-error"<?php endif; ?>>
        </div>
        <button class="button button--primary" type="submit">Sign in</button>
    </form>
    <p><a href="/register.php">Create an account</a></p>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
