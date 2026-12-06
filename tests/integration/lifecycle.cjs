const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {chromium} = require('playwright');

const base = new URL(process.env.DRIVEGO_TEST_URL || 'http://127.0.0.1:18080');
const {DRIVEGO_TEST_MYSQL_SOCKET: socket, DRIVEGO_TEST_DATABASE: database} = process.env;
assert.equal(base.protocol, 'http:');
assert.equal(base.hostname, '127.0.0.1');
assert.ok(socket?.startsWith('/'));
assert.match(database || '', /^drivego_t30_[a-z0-9_]+$/);

function sql(query) {
    return execFileSync('mysql', ['--no-defaults', '--socket=' + socket, '-u', 'root', '-NB',
        database, '-e', query], {encoding: 'utf8'}).trim();
}

// Дата совпадает с календарём аренды и датой импорта seed.
function day(offset) {
    const today = new Date().toLocaleDateString('en-CA', {timeZone: 'Asia/Almaty'});
    const date = new Date(today + 'T00:00:00Z');
    date.setUTCDate(date.getUTCDate() + offset);
    return date.toISOString().slice(0, 10);
}

const customer = {email: 't30-customer@example.test', password: 'T30Fixture!2026'};

async function login(page, email, password = 'DriveGoDemo2026!') {
    await page.goto('/index.php');
    await page.getByRole('link', {name: 'Log in'}).click();
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Password', {exact: true}).fill(password);
    await page.getByRole('button', {name: 'Sign in'}).click();
    await page.waitForURL('**/index.php');
}

function bookingRow(page, id) {
    return page.getByRole('row').filter({has: page.getByRole('cell', {name: String(id), exact: true})});
}

async function submit(page, path, button, expected) {
    const response = page.waitForResponse(item =>
        new URL(item.url()).pathname === path && item.request().method() === 'POST');
    await button.click();
    assert.equal((await response).status(), expected, path);
}

function timeline(id) {
    return sql(`
        SELECT GROUP_CONCAT(CONCAT(COALESCE(old_status, 'new'), '→', new_status, ':', actor_user_id) ORDER BY id)
        FROM booking_status_history WHERE booking_id = ${id}
    `);
}

async function run() {
    assert.equal(sql(`SELECT (SELECT COUNT(*) FROM bookings), (SELECT COUNT(*) FROM booking_status_history),
        (SELECT COUNT(*) FROM reviews), (SELECT COUNT(*) FROM users)`), '7\t15\t2\t3', 'Use a fresh, isolated schema and seed.');
    const browser = await chromium.launch({executablePath: process.env.DRIVEGO_TEST_CHROME});
    try {
        const options = {baseURL: base.origin, javaScriptEnabled: false};
        const renter = await browser.newPage(options);
        const ben = await browser.newPage(options);
        const admin = await browser.newPage(options);

        await renter.goto('/index.php');
        await renter.getByRole('link', {name: 'Log in'}).click();
        await renter.getByRole('link', {name: 'Create an account'}).click();
        await renter.getByLabel('First name').fill('Taylor');
        await renter.getByLabel('Last name').fill("O'Neil");
        await renter.getByLabel('Email').fill(customer.email);
        await renter.getByLabel('Password', {exact: true}).fill(customer.password);
        await renter.getByLabel('Confirm password').fill(customer.password);
        await submit(renter, '/register.php', renter.getByRole('button', {name: 'Create account'}), 303);
        await renter.waitForURL('**/index.php');
        const [user, role] = sql(`SELECT id, role FROM users WHERE email = '${customer.email}'`).split('\t');
        const userId = Number(user);
        assert.ok(Number.isSafeInteger(userId) && userId > 3);
        assert.equal(role, 'customer');
        await submit(renter, '/logout.php', renter.getByRole('button', {name: 'Log out'}), 303);
        const guest = await renter.request.get('/profile.php', {maxRedirects: 0});
        assert.equal(guest.status(), 303);
        assert.equal(guest.headers().location, '/login.php');
        await login(renter, customer.email, customer.password);
        await renter.getByRole('link', {name: 'Profile', exact: true}).waitFor();
        console.log(`PASS T30 registration created customer #${userId}; logout denied guest Profile; fresh login succeeded`);
        await renter.getByLabel('Pickup date').fill(day(6));
        await renter.getByLabel('Return date').fill(day(8));
        await renter.getByRole('button', {name: 'Find a car'}).click();
        await renter.getByLabel('Search brand or model').fill('Tucson');
        await renter.getByRole('button', {name: 'Apply filters'}).click();
        await renter.getByRole('link', {name: 'View Hyundai Tucson details'}).click();
        await renter.getByRole('link', {name: 'Book this car'}).click();
        await submit(renter, '/booking.php', renter.getByRole('button', {name: 'Request booking'}), 303);
        await renter.waitForURL('**/confirmation.php?id=*');
        const id = Number(new URL(renter.url()).searchParams.get('id'));
        assert.ok(Number.isSafeInteger(id) && id > 7);
        await renter.getByText('$150.00 USD', {exact: true}).waitFor();
        assert.equal(sql(`SELECT user_id, car_id, total, status FROM bookings WHERE id = ${id}`),
            `${userId}\t3\t150.00\tpending`);
        assert.equal(timeline(id), `new→pending:${userId}`);
        await renter.getByRole('link', {name: 'Open profile'}).click();
        await bookingRow(renter, id).getByRole('cell', {name: 'pending', exact: true}).waitFor();
        assert.equal((await renter.goto('/admin/bookings.php')).status(), 403);
        await login(ben, 'ben@example.test');
        assert.equal((await ben.goto('/confirmation.php?id=' + id)).status(), 404);
        assert.equal((await renter.request.post('/profile.php', {
            form: {action: 'cancel_booking', booking_id: id},
        })).status(), 403);
        assert.equal(timeline(id), `new→pending:${userId}`);
        console.log(`PASS T30 Home → Cars → Details → Booking → Confirmation → Profile, #${id} 150.00 USD; Admin 403, foreign receipt 404, missing CSRF 403`);

        await login(admin, 'admin@example.test');
        await admin.getByRole('link', {name: 'Admin', exact: true}).click();
        await admin.getByRole('link', {name: 'Bookings', exact: true}).click();
        const row = bookingRow(admin, id);
        const status = row.getByRole('combobox');
        const apply = row.getByRole('button', {name: 'Apply'});
        await status.selectOption('confirmed');
        await submit(admin, '/admin/bookings.php', apply, 303);
        await row.getByRole('cell', {name: 'confirmed', exact: true}).waitFor();
        await status.selectOption('completed');
        await submit(admin, '/admin/bookings.php', apply, 409);
        assert.equal(timeline(id), `new→pending:${userId},pending→confirmed:3`);

        // В этой одноразовой БД переносим только даты новой брони, сохраняя срок и сумму.
        // Это моделирует наступление даты возврата без смены часов или кода приложения.
        assert.equal(sql(`UPDATE bookings SET pickup_date = '${day(-2)}', return_date = '${day(0)}'
            WHERE id = ${id} AND user_id = ${userId} AND car_id = 3 AND status = 'confirmed'
              AND pickup_date = '${day(6)}' AND return_date = '${day(8)}';
            SELECT ROW_COUNT()`), '1');
        await status.selectOption('completed');
        await submit(admin, '/admin/bookings.php', apply, 303);
        await row.getByRole('cell', {name: 'completed', exact: true}).waitFor();
        await row.getByText('Show history (3)', {exact: true}).click();
        await row.getByText('confirmed → completed', {exact: false}).waitFor();
        assert.equal(timeline(id), `new→pending:${userId},pending→confirmed:3,confirmed→completed:3`);
        console.log(`PASS T30 Admin confirmed #${id}; completion before return 409, completion on return 303; three history rows`);

        await renter.goto('/profile.php');
        const review = bookingRow(renter, id);
        await review.getByText('Leave a review', {exact: true}).click();
        await review.getByLabel('Rating').selectOption('5');
        await review.getByLabel('Comment').fill("O'Neil & family enjoyed the rental.");
        await submit(renter, '/profile.php', review.getByRole('button', {name: 'Send review'}), 303);
        await review.getByText('Reviewed: 5/5', {exact: true}).waitFor();
        assert.equal(sql(`SELECT rating, comment FROM reviews WHERE booking_id = ${id}`),
            "5\tO'Neil & family enjoyed the rental.");

        const period = new URLSearchParams({from: day(-45), to: day(1)});
        const report = await admin.request.get('/api/admin/reports.php?' + period);
        assert.equal(report.status(), 200);
        const payload = await report.json();
        assert.equal(payload.ok, true);
        const suv = payload.data.revenue.filter(item => item.category === 'SUV');
        assert.equal(suv.reduce((sum, item) => sum + Number(item.total), 0), 525);
        assert.equal(suv.reduce((sum, item) => sum + item.booking_count, 0), 3);
        assert.deepEqual(payload.data.ratings.find(item => item.car_id === 3),
            {car_id: 3, brand: 'Hyundai', model: 'Tucson', review_count: 3, average_rating: '4.67'});

        const reportPage = await admin.goto('/admin/index.php?' + period);
        assert.equal(reportPage.status(), 200);
        const ratings = admin.locator('#ratings-body tr').filter({hasText: 'Tucson'});
        await ratings.getByRole('cell', {name: '3', exact: true}).waitFor();
        await ratings.getByRole('cell', {name: '4.67', exact: true}).waitFor();

        const returnDay = new URLSearchParams({from: day(0), to: day(1)});
        assert.equal((await admin.goto('/admin/index.php?' + returnDay)).status(), 200);
        const revenue = admin.locator('#revenue-body tr').filter({hasText: 'SUV'});
        await revenue.getByRole('cell', {name: '150.00', exact: true}).waitFor();
        console.log('PASS T30 new customer review 5/5; Q08 SUV 525.00 across 3 bookings; Q09 Tucson 4.67 across 3 reviews in JSON/HTML');
    } finally {
        await browser.close();
    }
}

run().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
