<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/catalog.php';
require_method(['GET', 'HEAD']);

// Даже без JavaScript GET проверяет поля и выводит реальные результаты.
[$filters, $errors] = catalog_filters($_GET);
if ($errors) {
    http_response_code(422);
    $results = ['items' => [], 'total' => 0, 'total_pages' => 0, 'page' => $filters['page']];
} else {
    $results = catalog_search($filters);
}

// Справочники показывают все варианты, включая категории без машин.
$brands = db()->query('SELECT id, name FROM brands ORDER BY name')->fetchAll();
$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$sortLabels = ['name_asc' => 'Name', 'price_asc' => 'Lowest price',
    'price_desc' => 'Highest price', 'year_desc' => 'Newest year'];
$today = rental_today()->format('Y-m-d');

// Ссылка меняет номер страницы и сохраняет остальные параметры.
function catalog_page_url(array $filters, int $page): string
{
    $filters['page'] = $page;
    return '/cars.php?' . http_build_query($filters);
}

// Привязываем сообщение к полю, чтобы его мог прочитать экранный диктор.
function catalog_field_error(array $errors, string $key): void
{
    $error = $errors[$key] ?? '';
    ?>
    <span class="field-error" id="error-<?= h($key) ?>"<?= $error === '' ? ' hidden' : '' ?>><?= h($error) ?></span>
    <?php
}

$pageTitle = 'Cars';
$activePage = 'cars';
$pageStyles = ['/assets/css/catalog.css'];
$pageScripts = ['/assets/js/catalog.js'];
require dirname(__DIR__) . '/app/partials/header.php';
?>
<main id="main" class="container catalog-page">
    <h1>Find a car</h1>
    <form id="catalog-filters" class="catalog-filters" action="/cars.php" method="get">
        <div class="form-field">
            <label for="q">Search brand or model</label>
            <input class="input" id="q" name="q" type="search" maxlength="100" value="<?= h($filters['q']) ?>" aria-describedby="error-q">
            <?php catalog_field_error($errors, 'q'); ?>
        </div>
        <?php foreach (['category_id' => $categories, 'brand_id' => $brands] as $key => $options): ?>
            <div class="form-field">
                <label for="<?= $key ?>"><?= $key === 'brand_id' ? 'Brand' : 'Category' ?></label>
                <select class="input" id="<?= $key ?>" name="<?= $key ?>" aria-describedby="error-<?= $key ?>">
                    <option value="">All</option>
                    <?php foreach ($options as $option): ?>
                        <option value="<?= (int) $option['id'] ?>"<?= $filters[$key] === (string) $option['id'] ? ' selected' : '' ?>><?= h($option['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php catalog_field_error($errors, $key); ?>
            </div>
        <?php endforeach; ?>
        <?php foreach (['min_price' => 'Minimum daily price ($)', 'max_price' => 'Maximum daily price ($)'] as $key => $label): ?>
            <div class="form-field">
                <label for="<?= $key ?>"><?= $label ?></label>
                <input class="input" id="<?= $key ?>" name="<?= $key ?>" inputmode="decimal" value="<?= h($filters[$key]) ?>" aria-describedby="error-<?= $key ?>">
                <?php catalog_field_error($errors, $key); ?>
            </div>
        <?php endforeach; ?>
        <?php foreach (['pickup_date' => 'Pickup date', 'return_date' => 'Return date'] as $key => $label): ?>
            <div class="form-field">
                <label for="<?= $key ?>"><?= $label ?></label>
                <input class="input" id="<?= $key ?>" name="<?= $key ?>" type="date" min="<?= h($today) ?>" value="<?= h($filters[$key]) ?>" aria-describedby="error-<?= $key ?>">
                <?php catalog_field_error($errors, $key); ?>
            </div>
        <?php endforeach; ?>
        <div class="form-field">
            <label for="sort">Sort by</label>
            <select class="input" id="sort" name="sort" aria-describedby="error-sort">
                <?php foreach ($sortLabels as $value => $label): ?>
                    <option value="<?= $value ?>"<?= $filters['sort'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <?php catalog_field_error($errors, 'sort'); ?>
        </div>
        <div class="form-field">
            <label for="per_page">Cars per page</label>
            <input class="input" id="per_page" name="per_page" type="number" min="1" max="24" required value="<?= $filters['per_page'] ?>" aria-describedby="error-per_page">
            <?php catalog_field_error($errors, 'per_page'); ?>
        </div>
        <div class="catalog-actions">
            <button class="button button--primary" type="submit">Apply filters</button>
            <a class="text-link" id="catalog-reset" href="/cars.php">Reset filters</a>
        </div>
    </form>

    <?php catalog_field_error($errors, 'page'); ?>
    <p id="catalog-status" role="status" aria-live="polite">
        <?php if ($errors): ?>
            Check the search fields.
        <?php elseif ($results['total'] === 0): ?>
            No cars match your filters.
        <?php elseif (!$results['items']): ?>
            <?= $results['total'] ?> cars found. No cars on this page.
        <?php else: ?>
            <?= $results['total'] ?> cars found.
        <?php endif; ?>
    </p>
    <div class="fleet-grid" id="catalog-results">
        <?php foreach ($results['items'] as $car): ?>
            <?php $name = $car['brand'] . ' ' . $car['model']; ?>
            <article class="fleet-card" data-car-id="<?= $car['id'] ?>">
                <div class="car-image">
                    <?php if ($car['image_path'] !== null): ?>
                        <img src="<?= h($car['image_path']) ?>" alt="<?= h($name) ?>" loading="lazy">
                    <?php else: ?>
                        <span>Image unavailable</span>
                    <?php endif; ?>
                </div>
                <div class="car-info">
                    <p class="car-category"><?= h($car['category']) ?></p>
                    <h2><?= h($name) ?></h2>
                    <p><?= $car['model_year'] ?> · <?= $car['seats'] ?> seats · <?= h($car['transmission']) ?></p>
                    <div class="car-bottom">
                        <p><strong>$<?= h($car['daily_rate']) ?></strong> / day</p>
                        <a href="<?= h(catalog_car_link('/car-details.php', 'id', $car['id'], $filters)) ?>" aria-label="View <?= h($name) ?> details">Details</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <nav class="pagination catalog-pagination" id="catalog-pagination" aria-label="Catalog pages"<?= $results['total_pages'] < 2 && (!$results['total_pages'] || $results['page'] === 1) ? ' hidden' : '' ?>>
        <?php if ($results['total_pages'] > 0): ?>
            <?php if ($results['page'] > 1): ?>
                <a class="button button--secondary" href="<?= h(catalog_page_url($filters, min($results['page'] - 1, $results['total_pages']))) ?>">Previous</a>
            <?php endif; ?>
            <span>Page <?= $results['page'] ?> of <?= $results['total_pages'] ?></span>
            <?php if ($results['page'] < $results['total_pages']): ?>
                <a class="button button--secondary" href="<?= h(catalog_page_url($filters, $results['page'] + 1)) ?>">Next</a>
            <?php endif; ?>
        <?php endif; ?>
    </nav>

    <template id="catalog-card">
        <article class="fleet-card">
            <div class="car-image">
                <img alt="" loading="lazy" hidden>
                <span>Image unavailable</span>
            </div>
            <div class="car-info">
                <p class="car-category"></p>
                <h2></h2>
                <p class="catalog-specs"></p>
                <div class="car-bottom">
                    <p><strong></strong> / day</p>
                    <a>Details</a>
                </div>
            </div>
        </article>
    </template>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
