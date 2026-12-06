<?php // Общие ссылки доступны с любой страницы и работают без JavaScript. ?>
<footer class="site-footer">
  <div class="container footer-inner">
    <div>
      <a class="brand" href="/index.php"><img src="/assets/images/logo.svg" alt="" width="32" height="32"> DriveGo</a>
      <p>A student car rental project.</p>
    </div>
    <nav aria-label="Footer navigation">
      <a href="/cars.php">Cars</a>
      <a href="/about.php">About</a>
      <a href="/contact.php">Contact</a>
      <a href="https://github.com/yerassyl-clou/car-rental/blob/main/docs/ASSETS.md">Photo credits</a>
    </nav>
    <small>© <?= date('Y') ?> DriveGo</small>
  </div>
</footer>
</body>
</html>
