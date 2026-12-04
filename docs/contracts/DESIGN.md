# Shared design contract

Home v1 uses a white and light-gray base, graphite text, deep blue actions, system sans-serif typography, and editorial photography. Tokens in `public/assets/css/style.css`: `--ink`, `--muted`, `--blue`, `--blue-dark`, `--paper`, `--soft`, `--line`, `--radius`, `--width`. Contrast and focus states should remain legible when changing them.

Shared PHP pages set `$pageTitle` and `$activePage`, include `app/partials/header.php`, provide `<main id="main">`, and include `app/partials/footer.php`. Header uses `current_user()` and a CSRF-protected POST to `/logout.php`. The layout supports guest, customer, and admin navigation.

Reusable classes include `.container`, `.button`, `.button--primary`, `.button--secondary`, `.form-field`, `.input`, `.alert`, `.card`, `.table`, and `.pagination`. Example:

```html
<div class="form-field"><label for="email">Email</label><input class="input" id="email" name="email" type="email"></div>
<button class="button button--primary" type="submit">Continue</button>
```

Use semantic landmarks, explicit labels, descriptive links and alt text, visible keyboard focus, and responsive layouts. Missing fleet images have a text fallback; empty and unavailable database states have separate messages. Search uses GET `/cars.php` with `pickup_date`, `return_date`, and optional `category_id`; catalog and booking remain pending.

After foundation, Yerassyl owns shared layout and tokens; Danaya owns Home content and catalog styling; Sabit owns profile/admin module styling. Put module-specific CSS in separate files rather than modifying shared styles concurrently. Coordinate shared design changes before changing this contract; visual changes must not change PHP, route, or API contracts implicitly.

## Page-specific assets

Set `$pageStyles` and `$pageScripts` before including the header. Each is an array of root-relative local paths under `/assets/`. The header loads styles after the shared stylesheet and scripts with `defer`; invalid paths are ignored. For example:

```php
$pageStyles = ['/assets/css/catalog.css'];
$pageScripts = ['/assets/js/catalog.js'];
require dirname(__DIR__) . '/app/partials/header.php';
```

Set `$activePage` to `home`, `cars`, `about`, `contact`, `login`, `profile`, or `admin` to mark the corresponding visible navigation link with `aria-current="page"`. Home accepts fleet photos under `/assets/images/` and `/assets/images/cars/`; missing files use the fallback. Empty GET date and category values mean no filter; catalog implementation must treat empty values as absent.
