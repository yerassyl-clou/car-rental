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

$fields = [
    'first_name' => ['First name', 'text', 'given-name'],
    'last_name' => ['Last name', 'text', 'family-name'],
    'email' => ['Email', 'email', 'email'],
    'password' => ['Password', 'password', 'new-password'],
    'password_confirm' => ['Confirm password', 'password', 'new-password'],
];
$values = [];
$errors = [];
foreach ($fields as $name => $field) {
    $values[$name] = '';
}

if ($isPost) {
    // Читаем только поля формы и оставляем пробелы в паролях.
    foreach ($fields as $name => $field) {
        $value = $_POST[$name] ?? '';
        if (is_string($value)) {
            $values[$name] = $field[1] === 'password' ? $value : trim($value, " \t\n\r\v");
        }
    }

    // Проверяем длину имён в символах UTF-8 и длину пароля в байтах.
    foreach (['first_name', 'last_name'] as $name) {
        if ($values[$name] === '') {
            $errors[$name] = 'This field is required.';
        } elseif (preg_match('/\A[^\p{Cc}]{1,60}\z/u', $values[$name]) !== 1
            || preg_match('/\S/u', $values[$name]) !== 1) {
            $errors[$name] = 'Enter a name with 1 to 60 characters.';
        }
    }

    $email = $values['email'];
    if ($email === '') {
        $errors['email'] = 'Enter your email address.';
    } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }

    $password = $values['password'];
    if ($password === '') {
        $errors['password'] = 'Enter a password.';
    } elseif (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        $errors['password'] = 'Use 12 to 72 bytes with no null characters.';
    }
    if ($values['password_confirm'] === '') {
        $errors['password_confirm'] = 'Confirm your password.';
    } elseif ($values['password_confirm'] !== $password) {
        $errors['password_confirm'] = 'The passwords do not match.';
    }

    if ($errors === []) {
        $userId = register_customer($values['first_name'], $values['last_name'], $email, $password);
        if ($userId !== null) {
            start_user_session($userId);
            redirect('/index.php');
        }
        http_response_code(409);
        $errors['email'] = 'An account already uses this email.';
    } else {
        http_response_code(422);
    }
}

$pageTitle = 'Create an account';
$activePage = 'register';
$pageScripts = ['/assets/js/site.js'];
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container core-page auth-page" tabindex="-1">
    <h1>Create an account</h1>
    <?php if ($errors !== []): ?>
        <p class="alert" role="alert">Check the fields below and enter your password again.</p>
    <?php endif; ?>
    <form class="card auth-form" id="register-form" method="post" action="/register.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <?php foreach ($fields as $name => [$label, $type, $autocomplete]): ?>
            <?php
            // Связываем подсказку и ошибку с полем для экранного диктора.
            $description = $name === 'password' ? 'password-hint' : '';
            if (isset($errors[$name])) {
                $description = trim($description . ' ' . $name . '-error');
            }
            ?>
            <div class="form-field">
                <label for="<?= h($name) ?>"><?= h($label) ?></label>
                <input class="input" id="<?= h($name) ?>" name="<?= h($name) ?>" type="<?= h($type) ?>"
                       autocomplete="<?= h($autocomplete) ?>" required
                       <?php if ($type !== 'password'): ?>value="<?= h($values[$name]) ?>"<?php endif; ?>
                       <?php if ($type === 'email'): ?>maxlength="254"<?php endif; ?>
                       <?php if ($description !== ''): ?>aria-describedby="<?= h($description) ?>"<?php endif; ?>
                       <?php if (isset($errors[$name])): ?>aria-invalid="true"<?php endif; ?>>
                <?php if ($name === 'password'): ?>
                    <p class="field-help" id="password-hint">Use 12 to 72 bytes. Some characters take more than one byte.</p>
                <?php endif; ?>
                <?php if (isset($errors[$name])): ?>
                    <p class="field-error" id="<?= h($name) ?>-error"><?= h($errors[$name]) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <button class="button button--primary" type="submit">Create account</button>
    </form>
    <p>Already registered? <a href="/login.php">Sign in</a></p>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
