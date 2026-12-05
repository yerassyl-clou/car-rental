<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/catalog.php';
require_method(['GET', 'HEAD']);
$pageTitle = 'Home';
$activePage = 'home';
$cars = [];
$categories = [];
$fleetUnavailable = false;
$today = rental_today()->format('Y-m-d');
try {
    // Выбираем три активные машины и названия для карточек главной.
    $cars = db()->query('
        SELECT cars.id, cars.model, cars.daily_rate, cars.image_path,
               brands.name AS brand_name, categories.name AS category_name
        FROM cars
        JOIN brands ON brands.id = cars.brand_id
        JOIN categories ON categories.id = cars.category_id
        WHERE cars.is_active = 1
        ORDER BY cars.id
        LIMIT 3')->fetchAll();
    // Справочник заполняет список категорий в GET-форме.
    $categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
} catch (Throwable $e) {
    $fleetUnavailable = true;
    error_log('Home fleet query failed.');
}
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main">
  <section class="hero container" aria-labelledby="hero-title">
    <div class="hero-copy">
<h1 id="hero-title">Find the right car for the road ahead.</h1>
<p>Explore the fleet, choose your dates, and find a car that fits your journey.</p>
<a class="button button--primary" href="/cars.php">Browse cars <span aria-hidden="true">↗</span>
</a>
</div>
    <div class="hero-image">
<img src="/assets/images/camry.jpg" alt="White Toyota Camry parked outdoors">
</div>
  </section>
  <section class="search-section container" aria-labelledby="search-title">
    <div class="search-heading">
<div>
<h2 id="search-title">Start with your dates.</h2>
</div>
<p>Choose dates and a category to take to the catalog.</p>
</div>
    <form class="search-form" action="/cars.php" method="get">
      <div class="form-field">
<label for="pickup">Pickup date</label>
<input class="input" type="date" id="pickup" name="pickup_date" min="<?= h($today) ?>">
</div>
      <div class="form-field">
<label for="return">Return date</label>
<input class="input" type="date" id="return" name="return_date" min="<?= h($today) ?>">
</div>
      <div class="form-field">
<label for="category">Category <span>(optional)</span>
</label>
<select class="input" id="category" name="category_id">
<option value="">All categories</option>

<?php foreach ($categories as $category): ?>
<option value="<?= (int)$category['id'] ?>">
<?= h($category['name']) ?>
</option>

<?php endforeach; ?>
</select>
</div>
      <button class="button button--primary" type="submit">Find a car <span aria-hidden="true">→</span>
</button>
    </form>
  </section>
  <section class="fleet-section container" aria-labelledby="fleet-title">
    <div class="section-heading">
<div>
<h2 id="fleet-title">Find your kind of drive.</h2>
</div>
<a class="text-link" href="/cars.php">View all cars <span aria-hidden="true">↗</span>
</a>
</div>

<?php if ($fleetUnavailable): ?>
<p class="alert">The fleet is unavailable right now. Please try again later.</p>

<?php elseif (!$cars): ?>
<p class="alert">There are no cars to show right now.</p>

<?php else: ?>
<div class="fleet-grid">

<?php foreach ($cars as $car):
      $name = $car['brand_name'] . ' ' . $car['model'];
      // Для отсутствующего локального фото показываем текстовую заглушку.
      $image = catalog_image($car['image_path']);
    ?>
<article class="fleet-card">
<div class="car-image">

<?php if ($image !== null): ?>
<img src="<?= h($image) ?>" alt="<?= h($name) ?>">

<?php else: ?>
<span>Image unavailable</span>
<?php endif; ?>
</div>
<div class="car-info">
<p class="car-category">
<?= h($car['category_name']) ?>
</p>
<h3>
<?= h($name) ?>
</h3>
<div class="car-bottom">
<p>
<strong>$<?= number_format((float)$car['daily_rate'], 2) ?>
</strong> / day</p>
<a href="/car-details.php?id=<?= (int)$car['id'] ?>" aria-label="View <?= h($name) ?> details">Details <span aria-hidden="true">↗</span>
</a>
</div>
</div>
</article>

<?php endforeach; ?>
</div>
<?php endif; ?>
  </section>
  <section class="steps-section">
<div class="container">
<div class="section-heading">
<div>
<h2>From search to the road.</h2>
</div>
<p>Three steps to plan your rental.</p>
</div>
<div class="steps-grid">
<article>
<span>01</span>
<h3>Choose your car</h3>
<p>Browse the catalog and compare the cars available.</p>
</article>
<article>
<span>02</span>
<h3>Set your dates</h3>
<p>Pick your rental period and review the details.</p>
</article>
<article>
<span>03</span>
<h3>Confirm your booking</h3>
<p>Reserve your car and save your booking reference.</p>
</article>
</div>
</div>
</section>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
