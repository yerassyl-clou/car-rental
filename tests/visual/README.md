# Home visual review

`before-1440.png` and `before-390.png` capture legacy `main` f9817c74ec1474b1d5c343b1d97c9fc28ffa7e8e. `after-1440.png` and `after-390.png` capture the redesigned guest Home with a fresh MySQL 8.4.11 schema and seed imported into an isolated test database. The seeded Camry, Civic and Tucson cards, prices and photos were visible; all three images loaded. Captured in Chrome at 1440 × 900 and 390 × 844.

Responsive checks: document width equals viewport at 1280, 768, 390 and 360 pixels; desktop 1440 and mobile 390 visually reviewed. With a seeded admin session, navigation fit at 390 and 768, the keyboard reached Log out with a visible 3px focus outline, and Profile/Admin links exposed the correct `aria-current`; guest Login also exposed its current state. The skip link was the first keyboard stop. Browser console reported no errors. These are focused checks, not a complete assistive technology audit.

Calculated contrast ratios: graphite on white 16.43:1; muted text on light gray 5.72:1; white on blue 10.60:1; footer secondary text on dark background 10.29:1; focus blue on white 4.91:1. These cover principal token pairs, not every possible future component combination.
