<?php

declare(strict_types=1);

// Админка: CRUD категорий машин.
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/admin.php';
require_method(['GET', 'HEAD', 'POST']);
require_admin();

$errors = [];
$conflict = null;
$newName = '';

// Обработка POST: action = create | update | delete.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_text('action');
    $name = post_text('name');

    if ($action === 'create' || $action === 'update') {
        $id = null;
        if ($action === 'update') {
            $id = request_id($_POST['id'] ?? null);
            if ($id === null) {
                abort_page(404, 'Category not found.');
            }
        }
        $errors = validate_category_name($name);
        if ($errors === []) {
            try {
                if ($id === null) {
                    create_category($name);
                    set_flash('Category "' . $name . '" was created.');
                } else {
                    if (!update_category($id, $name)) {
                        abort_page(404, 'Category not found.');
                    }
                    set_flash('Category was renamed to "' . $name . '".');
                }
                redirect('/admin/categories.php');
            } catch (PDOException $error) {
                // UNIQUE обрабатывает и одновременные записи одного имени.
                if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                    throw $error;
                }
                $errors['name'] = 'A category with this name already exists.';
            }
        }
        http_response_code(422);
        if ($id === null) {
            $newName = $name;
        } else {
            $conflict = 'Category #' . $id . ' was not renamed: ' . $errors['name'];
            $errors = [];
        }
    } elseif ($action === 'delete') {
        $id = request_id($_POST['id'] ?? null);
        $result = $id === null ? 'not_found' : delete_category($id);
        if ($result === 'not_found') {
            abort_page(404, 'Category not found.');
        }
        if ($result === 'ok') {
            set_flash('Category was deleted.');
            redirect('/admin/categories.php');
        }
        // Категорию с машинами удалить нельзя — 409 Conflict.
        http_response_code(409);
        $conflict = 'This category still has cars. Move or delete those cars first.';
    } else {
        abort_page(400, 'Unknown action.');
    }
}

$flash = take_flash();
$categories = get_categories();

$pageTitle = 'Admin · Categories';
$activePage = 'admin';
$pageStyles = ['/assets/css/profile.css', '/assets/css/admin.css'];
$pageScripts = ['/assets/js/admin.js'];
require dirname(__DIR__, 2) . '/app/partials/header.php';
?>
<main id="main" class="container admin-page">
    <h1>Categories</h1>
    <?php render_admin_nav('categories'); ?>

    <?php if ($flash !== null): ?>
        <p class="alert alert--success" role="status"><?= h($flash) ?></p>
    <?php endif; ?>
    <?php if ($conflict !== null): ?>
        <p class="alert alert--error" role="alert"><?= h($conflict) ?></p>
    <?php endif; ?>

    <section class="card admin-card" aria-labelledby="new-category-title">
        <h2 id="new-category-title">Add a category</h2>
        <form class="inline-form" method="post" action="/admin/categories.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <div class="form-field">
                <label for="new-name">Name</label>
                <input class="input" id="new-name" name="name" maxlength="100" required value="<?= h($newName) ?>">
                <?= field_error($errors, 'name') ?>
            </div>
            <button class="button button--primary" type="submit">Add category</button>
        </form>
    </section>

    <section aria-labelledby="category-list-title">
        <h2 id="category-list-title">All categories</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Name</th>
                    <th scope="col">Cars</th>
                    <th scope="col">Delete</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <?php $categoryId = (int) $category['id']; ?>
                    <tr>
                        <td><?= $categoryId ?></td>
                        <td>
                            <form class="row-form" method="post" action="/admin/categories.php">
                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= $categoryId ?>">
                                <label class="visually-hidden" for="name-<?= $categoryId ?>">Name of category <?= $categoryId ?></label>
                                <input class="input" id="name-<?= $categoryId ?>" name="name" maxlength="100" required
                                       value="<?= h($category['name']) ?>">
                                <button class="button button--secondary button--small" type="submit">Rename</button>
                            </form>
                        </td>
                        <td><?= (int) $category['car_count'] ?></td>
                        <td>
                            <form method="post" action="/admin/categories.php"
                                  data-confirm="Delete category &quot;<?= h($category['name']) ?>&quot;?">
                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $categoryId ?>">
                                <button class="button button--secondary button--small button--danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="form-note">A category that still has cars cannot be deleted.</p>
    </section>
</main>
<?php require dirname(__DIR__, 2) . '/app/partials/footer.php'; ?>
