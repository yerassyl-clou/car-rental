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
