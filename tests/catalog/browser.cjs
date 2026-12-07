const assert = require('node:assert/strict');
const path = require('node:path');
const {chromium} = require('playwright');

const base = process.env.DRIVEGO_TEST_URL || 'http://127.0.0.1:18083';
const screenshots = process.env.DRIVEGO_TEST_SCREENSHOTS;
const suvFilters = 'category_id=2&max_price=75&sort=price_asc&per_page=2';

// Дата совпадает с локальным календарём сервера, а не часовым поясом браузера.
function day(offset) {
    const today = new Date().toLocaleDateString('en-CA', {timeZone: 'Asia/Almaty'});
    const date = new Date(today + 'T00:00:00Z');
    date.setUTCDate(date.getUTCDate() + offset);
    return date.toISOString().slice(0, 10);
}

// Ждём конкретный результат после обновления DOM.
async function status(page, selector, expected) {
    await page.locator(selector).filter({hasText: expected}).waitFor();
}

// Сравниваем карточки браузера с той же страницей JSON-каталога.
async function catalogPage(page, query = '') {
    const response = await page.request.get(base + '/api/cars.php?' + query);
    assert.equal(response.status(), 200, query);
    const result = await response.json();
    assert.equal(result.ok, true, query);
    return result.data;
}

async function assertCatalogCards(page, expected) {
    const ids = expected.items.map(car => String(car.id));
    assert.notEqual(ids.length, 0);
    await page.locator(`[data-car-id="${ids[0]}"]`).waitFor();
    assert.deepEqual(await page.locator('[data-car-id]').evaluateAll(nodes => nodes.map(node => node.dataset.carId)), ids);
}

// Входим через настоящую форму с CSRF и session cookie.
async function login(page, user) {
    await page.goto(base + '/login.php');
    await page.getByLabel('Email').fill(user + '@example.test');
    await page.getByLabel('Password', {exact: true}).fill('DriveGoDemo2026!');
    await page.getByRole('button', {name: 'Sign in'}).click();
    await page.waitForURL('**/index.php');
}

// Покрываем ширины из T28 и базовую клавиатурную навигацию.
async function checkLayout(page, routes) {
    const badAssets = [];
    function checkAsset(response) {
        if (new URL(response.url()).pathname.startsWith('/assets/') && response.status() >= 400) {
            badAssets.push(response.url());
        }
    }
    page.on('response', checkAsset);
    for (const width of [1440, 1280, 768, 390, 360]) {
        await page.setViewportSize({width, height: 900});
        for (const route of routes) {
            const response = await page.goto(base + route);
            assert.equal(response.status(), 200, route);
            const overflow = await page.evaluate(() => document.documentElement.scrollWidth > innerWidth);
            assert.equal(overflow, false, route + ' at ' + width);
            await page.keyboard.press('Tab');
            assert.equal(await page.locator(':focus').getAttribute('class'), 'skip-link');
            assert.equal(await page.locator(':focus').evaluate(node => getComputedStyle(node).outlineStyle), 'solid');
            await page.keyboard.press('Enter');
            assert.equal(new URL(page.url()).hash, '#main');
            assert.equal(await page.locator('main').count(), 1);
        }
    }
    page.off('response', checkAsset);
    assert.deepEqual(badAssets, []);
    console.log('PASS T28: five page routes at 1440, 1280, 768, 390 and 360 px; skip link and no horizontal overflow');
}

// Браузер без JS проходит Home, каталог, Details и реальный HTML POST.
async function checkWithoutJs(browser) {
    const context = await browser.newContext({javaScriptEnabled: false});
    const page = await context.newPage();
    await login(page, 'ben');
    await page.getByLabel('Pickup date').fill(day(14));
    await page.getByLabel('Return date').fill(day(16));
    await page.getByRole('button', {name: /Find a car/}).click();
    assert.equal(new URL(page.url()).searchParams.get('pickup_date'), day(14));
    await page.getByLabel('Category').selectOption('2');
    await page.getByLabel('Maximum daily price ($)').fill('75');
    await page.getByLabel('Sort by').selectOption('price_asc');
    await page.getByLabel('Cars per page').fill('2');
    await page.getByRole('button', {name: 'Apply filters'}).click();
    const datedSuvFilters = suvFilters + '&pickup_date=' + day(14) + '&return_date=' + day(16);
    await assertCatalogCards(page, await catalogPage(page, datedSuvFilters + '&page=1'));
    await page.getByRole('link', {name: 'Next'}).click();
    assert.equal(new URL(page.url()).searchParams.get('page'), '2');
    await assertCatalogCards(page, await catalogPage(page, datedSuvFilters + '&page=2'));
    // Ищем конкретную машину для стабильной проверки цены и бронирования.
    await page.getByLabel('Search brand or model').fill('Tucson');
    await page.getByRole('button', {name: 'Apply filters'}).click();
    await page.getByRole('link', {name: 'View Hyundai Tucson details'}).click();
    await page.getByRole('link', {name: 'Book this car'}).click();
    assert.equal(await page.getByLabel('Pickup date').inputValue(), day(14));
    assert.equal(await page.getByLabel('Return date').inputValue(), day(16));
    assert.equal(await page.getByRole('button', {name: 'Check availability'}).isVisible(), false);
    await page.getByRole('button', {name: 'Request booking'}).press('Enter');
    await page.waitForURL('**/confirmation.php?id=*');
    await page.getByRole('heading', {name: 'Booking confirmation'}).waitFor();
    await page.getByText('$150.00 USD', {exact: true}).waitFor();
    console.log('PASS T32 browser with JavaScript disabled: Home dates, SUV pages, Tucson search, Details and HTML booking');
    await context.close();
}

// Настоящий Fetch каталога обновляет текущий документ, поддерживает историю и ошибки.
async function checkCatalogAjax(page) {
    const [first, second, unfiltered] = await Promise.all([
        catalogPage(page, suvFilters + '&page=1'),
        catalogPage(page, suvFilters + '&page=2'),
        catalogPage(page),
    ]);
    await page.goto(base + '/cars.php?' + suvFilters);
    await assertCatalogCards(page, first);
    await page.evaluate(() => { window.catalogDocumentMarker = 'same document'; });
    await page.getByRole('link', {name: 'Next'}).click();
    await assertCatalogCards(page, second);
    assert.equal(await page.evaluate(() => window.catalogDocumentMarker), 'same document');
    await page.goBack();
    await assertCatalogCards(page, first);
    assert.equal(await page.getByLabel('Maximum daily price ($)').inputValue(), '75');

    await page.getByRole('link', {name: 'Reset filters'}).click();
    await status(page, '#catalog-status', `${unfiltered.total} cars found.`);
    assert.equal(await page.getByLabel('Maximum daily price ($)').inputValue(), '');
    assert.equal(await page.getByLabel('Category').inputValue(), '');
    assert.equal(await page.getByLabel('Cars per page').inputValue(), '12');

    // Задерживаем старый запрос: свежий результат не должен исчезнуть после его ответа.
    const slow = '**/api/cars.php?q=Camry&*';
    await page.route(slow, async route => {
        await new Promise(resolve => setTimeout(resolve, 400));
        await route.continue();
    });
    await page.getByLabel('Search brand or model').fill('Camry');
    await page.getByRole('button', {name: 'Apply filters'}).click();
    await status(page, '#catalog-status', 'Loading cars…');
    await page.getByLabel('Search brand or model').fill('no matches');
    await page.getByRole('button', {name: 'Apply filters'}).click();
    await status(page, '#catalog-status', 'No cars match your filters.');
    await page.waitForLoadState('networkidle');
    await status(page, '#catalog-status', 'No cars match your filters.');
    await page.unroute(slow);

    const carsApi = '**/api/cars.php?*';
    await page.route(carsApi, route => route.abort());
    await page.getByRole('link', {name: 'Reset filters'}).click();
    await status(page, '#catalog-status', 'Could not load cars. Please try again.');
    await page.unroute(carsApi);
    await page.getByLabel('Minimum daily price ($)').fill('-5');
    await page.getByRole('button', {name: 'Apply filters'}).click();
    await page.locator('#error-min_price').filter({hasText: 'Enter a price with up to two decimal places.'}).waitFor();
    await page.getByRole('link', {name: 'Reset filters'}).click();
    await status(page, '#catalog-status', `${unfiltered.total} cars found.`);
    assert.equal(await page.evaluate(() => window.catalogDocumentMarker), 'same document');

    if (screenshots) {
        await page.setViewportSize({width: 1440, height: 900});
        await page.screenshot({path: path.join(screenshots, 'catalog-desktop.jpg'), type: 'jpeg', quality: 72});
    }
    console.log('PASS T17/T34 browser: Fetch loading, success, empty, validation, network error, stale response and history');
}

// Проверяем цену, устаревание quote, сетевой отказ и отправку JSON через браузер.
async function checkBookingAjax(page) {
    await page.goto(base + '/booking.php?car_id=11&pickup_date=' + day(20) + '&return_date=' + day(22));
    const button = page.getByRole('button', {name: 'Check availability'});
    const quoteApi = '**/api/availability.php?*';
    await page.route(quoteApi, async route => {
        await new Promise(resolve => setTimeout(resolve, 350));
        await route.continue();
    });
    await button.click();
    await status(page, '#quote-status', 'Checking availability…');
    await page.getByLabel('Return date').fill(day(23));
    await page.waitForLoadState('networkidle');
    assert.equal((await page.locator('#quote-status').textContent()).trim(), '');
    await page.unroute(quoteApi);

    await page.getByLabel('Return date').fill(day(20));
    await button.click();
    await page.locator('#booking-error-return_date').waitFor();
    await page.getByLabel('Return date').fill(day(22));
    await button.click();
    await status(page, '#quote-status', /Estimated total/);
    await page.route(quoteApi, route => route.abort());
    await button.click();
    await status(page, '#quote-status', 'Could not check availability. You can still request a booking.');
    await page.unroute(quoteApi);

    const postApi = '**/api/bookings.php';
    await page.route(postApi, route => route.abort());
    await page.getByRole('button', {name: 'Request booking'}).click();
    await status(page, '#booking-status', 'Could not submit your booking. Try again to check the same request.');
    const previousKey = await page.locator('[name=request_key]').inputValue();
    await page.unroute(postApi);
    const posted = page.waitForRequest(request => request.url().endsWith('/api/bookings.php'));
    const created = page.waitForResponse(response => response.url().endsWith('/api/bookings.php'));
    await page.getByRole('button', {name: 'Request booking'}).click();
    assert.equal((await posted).postDataJSON().request_key, previousKey);
    assert.equal((await created).status(), 201);
    await page.waitForURL('**/confirmation.php?id=*');
    const receipt = new URL(page.url()).pathname + new URL(page.url()).search;
    await page.getByRole('heading', {name: 'Booking confirmation'}).waitFor();
    if (screenshots) {
        await page.setViewportSize({width: 390, height: 844});
        await page.screenshot({path: path.join(screenshots, 'confirmation-mobile.jpg'), type: 'jpeg', quality: 72});
    }
    console.log('PASS T34 browser: availability JSON, stale quote, error states and JSON booking retry with the same key');
    return receipt;
}

// Изолируем два режима браузера и собираем необработанные ошибки страницы.
async function run() {
    const browser = await chromium.launch({headless: true, executablePath: process.env.DRIVEGO_TEST_CHROME});
    try {
        await checkWithoutJs(browser);
        const context = await browser.newContext({viewport: {width: 1440, height: 900}});
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await login(page, 'alice');
        await checkCatalogAjax(page);
        const receipt = await checkBookingAjax(page);
        await checkLayout(page, ['/index.php', '/cars.php', '/car-details.php?id=1',
            '/booking.php?car_id=1', receipt]);
        assert.deepEqual(errors, []);
        await context.close();
    } finally {
        await browser.close();
    }
}

run().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
