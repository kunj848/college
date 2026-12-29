# Performance Report — Nakum Admin Pro

## Optimizations Applied
- `defer` loading on `admin/assets/js/admin.js`, Chart.js (loaded **only** on `dashboard.php` and `reports.php`), PDF.js, and Tesseract.js (loaded **only** on syllabus manager pages).
- Static-only Service Worker caching (`stale-while-revalidate`) for CSS, JS, icons, and manifest while bypassing PHP/API responses.
- Compact JSON sync payload via `api/admin-sync.php?action=heartbeat` returning only counts and a 16-char SHA-256 `state_hash` (45s polling, paused when tab is hidden or offline).
- Sample Nginx/Apache configs enable 30-day cache headers on immutable static assets.

## Lighthouse Audit Status
Live Lighthouse CLI / Chrome DevTools scoring is **NOT TESTED** in this environment because Chrome `DevToolsActivePort` and Lighthouse CLI are unavailable.
