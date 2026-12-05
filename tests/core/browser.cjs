const assert = require('node:assert/strict');
const { mkdir } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium } = require('playwright');

const base = process.argv[2] || 'http://localhost:8080';
const screenshots = process.argv[3];
assert.match(base, /^http:\/\/(localhost|127\.0\.0\.1):\d+$/);
const password = 'BrowserPass12';
const run = Date.now();

// Заполняем обычную форму по подписям, как пользователь.
async function fillRegistration(page, email) {
  await page.getByLabel('First name').fill('Taylor');
  await page.getByLabel('Last name').fill('Demo');
  await page.getByLabel('Email', { exact: true }).fill(email);
  await page.getByLabel('Password', { exact: true }).fill(password);
  await page.getByLabel('Confirm password').fill(password);
}

// На каждом размере проверяем страницы модуля и сохраняем два снимка регистрации.
async function checkLayout(page) {
  const routes = ['register', 'login', 'about', 'contact'];
  for (const width of [360, 390, 768, 1280, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    for (const route of routes) {
      const response = await page.goto(base + '/' + route + '.php');
      assert.equal(response.status(), 200);
      assert(await page.getByRole('heading', { level: 1 }).isVisible());
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth > innerWidth);
      assert.equal(overflow, false, route + ' width ' + width);
      if (screenshots && route === 'register' && [390, 1440].includes(width)) {
        await page.screenshot({ path: join(screenshots, 'register-' + width + '.png'), fullPage: true });
      }
    }
  }
  assert.equal(await page.getByRole('link', { name: 'Open GitHub Issues' }).getAttribute('href'),
    'https://github.com/yerassyl-clou/car-rental/issues');
  await page.goto(base + '/login.php');
  await page.keyboard.press('Tab');
  assert.equal(await page.evaluate(() => document.activeElement.textContent), 'Skip to content');
  assert.equal(await page.evaluate(() => getComputedStyle(document.activeElement).outlineStyle), 'solid');
  await page.keyboard.press('Enter');
  assert.equal(await page.evaluate(() => document.activeElement.id), 'main');
  console.log('PASS T28 all core pages at 360, 390, 768, 1280, 1440 px, GitHub link and keyboard focus');
}

// С выключенным JS сервер проверяет форму и выполняет три операции с сессией.
async function checkWithoutScript(browser) {
  const context = await browser.newContext({ javaScriptEnabled: false });
  const page = await context.newPage();
  const email = 'browser-' + run + '@example.test';
  await page.goto(base + '/register.php');
  await fillRegistration(page, email);
  await page.getByLabel('Confirm password').fill('DifferentPassword');
  const submit = page.getByRole('button', { name: 'Create account' });
  await submit.click();
  assert(await page.getByText('The passwords do not match.').isVisible());
  await page.getByLabel('Password', { exact: true }).fill(password);
  await page.getByLabel('Confirm password').fill(password);
  await submit.click();
  await page.waitForURL('**/index.php');
  await page.getByRole('button', { name: 'Log out' }).click();
  await page.waitForURL('**/index.php');
  await page.getByRole('link', { name: 'Log in' }).click();
  await page.getByLabel('Email', { exact: true }).fill(email);
  await page.getByLabel('Password', { exact: true }).fill(password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL('**/index.php');
  await page.getByRole('button', { name: 'Log out' }).click();
  await page.waitForURL('**/index.php');
  assert(await page.getByRole('link', { name: 'Log in' }).isVisible());
  await context.close();
  console.log('PASS T31 registration, validation, login and logout with JavaScript disabled');
}

// С JS проверяем обратную связь формы и сохранённый формат общего API.
async function checkWithScript(page) {
  let posts = 0;
  page.on('request', (request) => {
    if (request.method() === 'POST') {
      posts++;
    }
  });

  await page.goto(base + '/register.php');
  await fillRegistration(page, 'browser-js-' + run + '@example.test');
  await page.getByLabel('Password', { exact: true }).fill('é'.repeat(37));
  await page.getByLabel('Confirm password').fill('Mismatch');
  const submit = page.getByRole('button', { name: 'Create account' });
  await submit.click();
  const passwordMessage = await page.locator('#password').evaluate((input) => input.validationMessage);
  assert.match(passwordMessage, /12 to 72 bytes/);
  assert.equal(posts, 0);
  await page.getByLabel('Password', { exact: true }).fill(password);
  const matchMessage = await page.locator('#password_confirm').evaluate((input) => input.validationMessage);
  assert.equal(matchMessage, 'The passwords do not match.');
  await submit.click();
  assert.equal(posts, 0);
  await page.getByLabel('Confirm password').fill(password);
  await submit.click();
  await page.waitForURL('**/index.php');
  assert.equal(posts, 1);

  const result = await page.evaluate(async () => {
    const response = await fetch('/api/cars.php');
    return { status: response.status, body: await response.json() };
  });
  assert.equal(result.status, 501);
  assert.equal(result.body.ok, false);
  assert.equal(result.body.data, null);
  assert.equal(result.body.error.code, 'not_implemented');
  assert.deepEqual(result.body.error.fields, {});
  console.log('PASS JS validation and foundation JSON response via Fetch');
}

async function runChecks() {
  if (screenshots) {
    await mkdir(screenshots, { recursive: true });
  }

  const browser = await chromium.launch({ channel: 'chrome' });
  try {
    console.log('Chrome ' + browser.version());
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    await checkLayout(page);
    await checkWithoutScript(browser);
    await checkWithScript(page);
    assert.deepEqual(errors, []);
  } finally {
    await browser.close();
  }
}

runChecks().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
