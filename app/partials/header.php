<?php
// Строим меню по текущим данным пользователя, которые возвращает БД.
$user = current_user();
$pageTitle = $pageTitle ?? 'DriveGo';
$activePage = $activePage ?? '';
$pageStyles = $pageStyles ?? [];
$pageScripts = $pageScripts ?? [];
// Подключаем только локальные файлы из /assets без перехода в другой каталог.
$isLocalAsset = static fn ($path): bool => is_string($path)
    && preg_match('#^/assets/[a-zA-Z0-9_./-]+$#', $path) === 1
    && !str_contains($path, '..');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($pageTitle) ?> | DriveGo</title>
  <link rel="icon" type="image/svg+xml" href="/assets/images/logo.svg">
  <link rel="stylesheet" href="/assets/css/style.css">
  <?php foreach ($pageStyles as $asset): ?>
    <?php if ($isLocalAsset($asset)): ?><link rel="stylesheet" href="<?= h($asset) ?>"><?php endif; ?>
  <?php endforeach; ?>
  <?php foreach ($pageScripts as $asset): ?>
    <?php if ($isLocalAsset($asset)): ?><script src="<?= h($asset) ?>" defer></script><?php endif; ?>
  <?php endforeach; ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="/index.php"><img src="/assets/images/logo.svg" alt="" width="32" height="32"> DriveGo</a>
    <nav aria-label="Main navigation">
      <a href="/index.php" <?= $activePage === 'home' ? 'aria-current="page"' : '' ?>>Home</a>
      <a href="/cars.php" <?= $activePage === 'cars' ? 'aria-current="page"' : '' ?>>Cars</a>
      <a href="/about.php" <?= $activePage === 'about' ? 'aria-current="page"' : '' ?>>About</a>
      <a href="/contact.php" <?= $activePage === 'contact' ? 'aria-current="page"' : '' ?>>Contact</a>
      <?php if ($user): ?>
        <a href="/profile.php" <?= $activePage === 'profile' ? 'aria-current="page"' : '' ?>>Profile</a>
        <?php if ($user['role'] === 'admin'): ?><a href="/admin/index.php" <?= $activePage === 'admin' ? 'aria-current="page"' : '' ?>>Admin</a><?php endif; ?>
        <?php // Выход отправляется обычной POST-формой с токеном сессии. ?>
        <form action="/logout.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <button class="nav-button" type="submit">Log out</button>
        </form>
      <?php else: ?>
        <a class="nav-login" href="/login.php" <?= $activePage === 'login' ? 'aria-current="page"' : '' ?>>Log in <span aria-hidden="true">↗</span></a>
      <?php endif; ?>
    </nav>
  </div>
</header>
