<?php

declare(strict_types=1);

// Админка: CRUD машин, архив и возврат в каталог.
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/admin.php';
require_method(['GET', 'HEAD', 'POST']);
require_admin();

$errors = [];
$conflict = null;
$editId = null;
$car = empty_car();

// GET ?edit=id открывает форму редактирования существующей машины.
if (isset($_GET['edit'])) {
    $editId = request_id($_GET['edit']);
    $found = $editId === null ? null : get_car($editId);
    if ($found === null) {
        abort_page(404, 'Car not found.');
    }
    $car = $found;
}

// Обработка POST: action = create | update | delete | archive | reactivate.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_text('action');

    if ($action === 'create' || $action === 'update') {
        // Создание и изменение используют одну проверку формы.
        [$car, $errors] = read_car_form();
        if ($action === 'update') {
            $editId = request_id($_POST['id'] ?? null);
            if ($editId === null) {
                abort_page(404, 'Car not found.');
            }
        }
        if ($errors === []) {
            try {
                if ($action === 'create') {
                    $newId = create_car($car);
                    set_flash('Car #' . $newId . ' was added.');
                } else {
                    if (!update_car($editId, $car)) {
                        abort_page(404, 'Car not found.');
                    }
                    set_flash('Car #' . $editId . ' was updated.');
                }
                redirect('/admin/cars.php');
            } catch (PDOException $error) {
                // Категория могла исчезнуть между проверкой формы и записью машины.
                if ((int) ($error->errorInfo[1] ?? 0) !== 1452
                    || !str_contains($error->errorInfo[2] ?? '', 'fk_cars_category')
                ) {
                    throw $error;
                }
                $errors['category_id'] = 'Choose a category from the list.';
            }
        }
        if ($editId !== null && !is_array($_POST['feature_ids'] ?? [])) {
            $storedCar = get_car($editId);
            $car['feature_ids'] = $storedCar['feature_ids'] ?? [];
        }
        http_response_code(422);
    } elseif ($action === 'delete') {
        $id = request_id($_POST['id'] ?? null);
        $result = $id === null ? 'not_found' : delete_car($id);
        if ($result === 'not_found') {
            abort_page(404, 'Car not found.');
        }
        if ($result === 'ok') {
            set_flash('Car #' . $id . ' was deleted.');
            redirect('/admin/cars.php');
        }
        // У машины есть брони: удалять нельзя, чтобы не потерять историю. Предлагаем архив.
        http_response_code(409);
        $conflict = 'Car #' . $id . ' has bookings and cannot be deleted. Archive it instead.';
    } elseif ($action === 'archive' || $action === 'reactivate') {
        $id = request_id($_POST['id'] ?? null);
        if ($id === null || !set_car_active($id, $action === 'reactivate')) {
            abort_page(404, 'Car not found.');
        }
        set_flash($action === 'archive' ? 'Car #' . $id . ' was archived.' : 'Car #' . $id . ' is back in the catalog.');
        redirect('/admin/cars.php');
    } else {
        abort_page(400, 'Unknown action.');
    }
}

$flash = take_flash();
$cars = get_admin_cars();
$brands = get_brands();
$categories = get_categories();
$features = get_features();

$pageTitle = 'Admin · Cars';
$activePage = 'admin';
$pageStyles = ['/assets/css/profile.css', '/assets/css/admin.css'];
$pageScripts = ['/assets/js/admin.js'];
require dirname(__DIR__, 2) . '/app/partials/header.php';
?>
<main id="main" class="container admin-page">
    <h1>Cars</h1>
    <?php render_admin_nav('cars'); ?>

    <?php if ($flash !== null): ?>
        <p class="alert alert--success" role="status"><?= h($flash) ?></p>
    <?php endif; ?>
    <?php if ($conflict !== null): ?>
        <p class="alert alert--error" role="alert"><?= h($conflict) ?></p>
    <?php endif; ?>

    <section class="card admin-card" aria-labelledby="car-form-title">
        <h2 id="car-form-title"><?= $editId === null ? 'Add a car' : 'Edit car #' . $editId ?></h2>
        <?php if ($errors !== []): ?>
            <p class="alert alert--error" role="alert">Please correct the highlighted fields.</p>
        <?php endif; ?>
        <form class="car-form" method="post" action="/admin/cars.php<?= $editId === null ? '' : '?edit=' . $editId ?>">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="<?= $editId === null ? 'create' : 'update' ?>">
            <?php if ($editId !== null): ?>
                <input type="hidden" name="id" value="<?= $editId ?>">
            <?php endif; ?>

            <div class="form-field">
                <label for="brand_id">Brand</label>
                <select class="input" id="brand_id" name="brand_id" required>
                    <option value="">Choose…</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= (int) $brand['id'] ?>" <?= (string) $car['brand_id'] === (string) $brand['id'] ? 'selected' : '' ?>><?= h($brand['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'brand_id') ?>
            </div>
            <div class="form-field">
                <label for="category_id">Category</label>
                <select class="input" id="category_id" name="category_id" required>
                    <option value="">Choose…</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (string) $car['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= h($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'category_id') ?>
            </div>
            <div class="form-field">
                <label for="model">Model</label>
                <input class="input" id="model" name="model" maxlength="100" required value="<?= h((string) $car['model']) ?>">
                <?= field_error($errors, 'model') ?>
            </div>
            <div class="form-field">
                <label for="model_year">Year</label>
                <input class="input" id="model_year" name="model_year" type="number" min="1886" max="2100" required
                       value="<?= h((string) $car['model_year']) ?>">
                <?= field_error($errors, 'model_year') ?>
            </div>
            <div class="form-field">
                <label for="seats">Seats</label>
                <input class="input" id="seats" name="seats" type="number" min="1" max="9" required value="<?= h((string) $car['seats']) ?>">
                <?= field_error($errors, 'seats') ?>
            </div>
            <div class="form-field">
                <label for="transmission">Transmission</label>
                <select class="input" id="transmission" name="transmission">
                    <option value="automatic" <?= $car['transmission'] === 'automatic' ? 'selected' : '' ?>>Automatic</option>
                    <option value="manual" <?= $car['transmission'] === 'manual' ? 'selected' : '' ?>>Manual</option>
                </select>
                <?= field_error($errors, 'transmission') ?>
            </div>
            <div class="form-field">
                <label for="daily_rate">Daily rate, USD</label>
                <input class="input" id="daily_rate" name="daily_rate" inputmode="decimal" required value="<?= h((string) $car['daily_rate']) ?>">
                <?= field_error($errors, 'daily_rate') ?>
            </div>
            <div class="form-field">
                <label for="image_path">Image path <span>(optional)</span></label>
                <input class="input" id="image_path" name="image_path" maxlength="255" placeholder="/assets/images/car.jpg"
                       value="<?= h((string) ($car['image_path'] ?? '')) ?>">
                <?= field_error($errors, 'image_path') ?>
            </div>
            <div class="form-field form-field--wide">
                <label for="description">Description</label>
                <textarea class="input" id="description" name="description" rows="3" maxlength="2000" required><?= h((string) $car['description']) ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>
            <fieldset class="form-field--wide feature-list">
                <legend>Features</legend>
                <?php foreach ($features as $feature): ?>
                    <?php $featureId = (int) $feature['id']; ?>
                    <label>
                        <input type="checkbox" name="feature_ids[]" value="<?= $featureId ?>"
                            <?= in_array($featureId, $car['feature_ids'], true) ? 'checked' : '' ?>>
                        <?= h($feature['name']) ?>
                    </label>
                <?php endforeach; ?>
                <?= field_error($errors, 'feature_ids') ?>
            </fieldset>
            <div class="form-field--wide form-actions">
                <button class="button button--primary" type="submit"><?= $editId === null ? 'Add car' : 'Save changes' ?></button>
                <?php if ($editId !== null): ?>
                    <a class="button button--secondary" href="/admin/cars.php">Cancel editing</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section aria-labelledby="car-list-title">
        <h2 id="car-list-title">Fleet</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Car</th>
                    <th scope="col">Category</th>
                    <th scope="col">Rate</th>
                    <th scope="col">Bookings</th>
                    <th scope="col">Active</th>
                    <th scope="col">State</th>
                    <th scope="col">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($cars as $row): ?>
                    <?php
                    $carId = (int) $row['id'];
                    $isActive = (int) $row['is_active'] === 1;
                    $hasBookings = (int) $row['booking_count'] > 0;
                    ?>
                    <tr>
                        <td><?= $carId ?></td>
                        <td><?= h($row['brand'] . ' ' . $row['model'] . ' (' . $row['model_year'] . ')') ?></td>
                        <td><?= h($row['category']) ?></td>
                        <td>$<?= h($row['daily_rate']) ?></td>
                        <td><?= (int) $row['booking_count'] ?></td>
                        <td><?= (int) $row['active_count'] ?></td>
                        <td><?= $isActive ? 'Active' : 'Archived' ?></td>
                        <td class="row-actions">
                            <a class="button button--secondary button--small" href="/admin/cars.php?edit=<?= $carId ?>">Edit</a>
                            <form method="post" action="/admin/cars.php"
                                  data-confirm="<?= $isActive ? 'Archive' : 'Return' ?> car #<?= $carId ?>?">
                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="action" value="<?= $isActive ? 'archive' : 'reactivate' ?>">
                                <input type="hidden" name="id" value="<?= $carId ?>">
                                <button class="button button--secondary button--small" type="submit"><?= $isActive ? 'Archive' : 'Reactivate' ?></button>
                            </form>
                            <?php if (!$hasBookings): ?>
                                <form method="post" action="/admin/cars.php" data-confirm="Delete car #<?= $carId ?> permanently?">
                                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $carId ?>">
                                    <button class="button button--secondary button--small button--danger" type="submit">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="form-note">Active = upcoming pending or confirmed bookings. Cars with bookings cannot be deleted. Archive them to hide them from the catalog and keep their history; existing bookings stay valid.</p>
    </section>
</main>
<?php require dirname(__DIR__, 2) . '/app/partials/footer.php'; ?>
