<?php

declare(strict_types=1);

// Админка: dashboard с отчётами Q07–Q10. Работает без JS через обычную GET-форму периода.
// С JS admin.js загружает те же данные из /api/admin/reports.php и строит график.
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/admin.php';
require_once dirname(__DIR__, 2) . '/app/reports.php';
require_method(['GET', 'HEAD']);
require_admin();

// Тот же разбор периода, что и в JSON API.
$period = report_period($_GET['from'] ?? null, $_GET['to'] ?? null);
$reports = null;
if ($period['errors'] !== []) {
    http_response_code(422);
} else {
    $reports = get_reports($period['from'], $period['to']);
}

// Описание четырёх таблиц: ключ в $reports, заголовок и колонки [поле => подпись].
$tables = [
    'popular' => ['Popular cars (Q07)', ['brand' => 'Brand', 'model' => 'Model', 'booking_count' => 'Bookings']],
    'revenue' => ['Revenue by category and month (Q08)', ['category' => 'Category', 'month' => 'Month', 'booking_count' => 'Bookings', 'total' => 'Revenue, USD']],
    'ratings' => ['Average rating, 2+ reviews (Q09)', ['brand' => 'Brand', 'model' => 'Model', 'review_count' => 'Reviews', 'average_rating' => 'Average']],
    'max_bookings' => ['Largest booking per category (Q10)', ['category' => 'Category', 'max_total' => 'Max total, USD']],
];

$pageTitle = 'Admin';
$activePage = 'admin';
$pageStyles = ['/assets/css/profile.css', '/assets/css/admin.css'];
$pageScripts = ['/assets/js/admin.js'];
require dirname(__DIR__, 2) . '/app/partials/header.php';
?>
<main id="main" class="container admin-page">
    <h1>Admin dashboard</h1>
    <?php render_admin_nav('index'); ?>

    <section class="card admin-card" aria-labelledby="period-title">
        <h2 id="period-title">Report period</h2>
        <form id="report-form" class="inline-form" method="get" action="/admin/index.php" novalidate>
            <div class="form-field">
                <label for="from">From (return date)</label>
                <input class="input" id="from" name="from" type="date" value="<?= h($period['from']) ?>" required>
                <?= field_error($period['errors'], 'from') ?>
            </div>
            <div class="form-field">
                <label for="to">To (not included)</label>
                <input class="input" id="to" name="to" type="date" value="<?= h($period['to']) ?>" required>
                <?= field_error($period['errors'], 'to') ?>
            </div>
            <button class="button button--primary" type="submit">Show reports</button>
        </form>
        <p id="report-status" class="report-status" role="status" aria-live="polite"></p>
    </section>

    <section aria-labelledby="chart-title">
        <h2 id="chart-title">Bookings per car</h2>
        <p class="form-note">The chart needs JavaScript. The same numbers are in the Popular cars table below.</p>
        <ul id="report-chart" class="bar-chart"></ul>
    </section>

    <?php if ($reports === null): ?>
        <p id="report-period-error" class="alert alert--error" role="alert">Fix the period above to see the reports.</p>
    <?php endif; ?>
    <div class="report-grid">
        <?php foreach ($tables as $key => $table): ?>
            <section class="report" aria-labelledby="<?= h($key) ?>-title">
                <h2 id="<?= h($key) ?>-title"><?= h($table[0]) ?></h2>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                        <tr>
                            <?php foreach ($table[1] as $label): ?>
                                <th scope="col"><?= h($label) ?></th>
                            <?php endforeach; ?>
                        </tr>
                        </thead>
                        <?php
                        // При ошибке периода строк нет. data-columns подсказывает admin.js порядок колонок.
                        $rows = $reports === null ? [] : $reports[$key];
                        ?>
                        <tbody id="<?= h($key) ?>-body" data-columns="<?= h(json_encode(array_keys($table[1]))) ?>">
                        <?php if ($rows === []): ?>
                            <tr><td colspan="<?= count($table[1]) ?>">No data for this period.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <?php foreach ($table[1] as $field => $label): ?>
                                    <td><?= h((string) $row[$field]) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
</main>
<?php require dirname(__DIR__, 2) . '/app/partials/footer.php'; ?>
