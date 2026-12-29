# B.C.A. Department Testing Report

## Checks Executed & Observed Results
1. **PHP Syntax (`php -l`):** Passed with zero syntax errors across all 46 `.php` files in the project.
2. **JavaScript Syntax (`node --check`):** Passed across all 9 files in `assets/js/bca/*.js`.
3. **HTTP & HTML Output Verification (PHP 8.1.25 dev server):**
   - `bca.php` (`HTTP 200`, `82902` bytes, `Err: False`)
   - `index.php`, `nursing.php`, `faculty.php?dept=bca` (`HTTP 200`, `Err: False`)
   - All 6 CSS files (`assets/css/bca/*.css`) and 9 JS files (`assets/js/bca/*.js`) returned `HTTP 200`.
   - Public developer-only text scan on rendered `bca.php`: `Has dev leak: False`.
4. **Browser / Lighthouse / Cross-Browser Matrix (Untested):**
   - Automated Chrome QA against `http://localhost:8080/ND.NAKUM.clg/bca.php` could not connect (`DevToolsActivePort` missing — Chrome remote debugging not enabled at `chrome://inspect/#remote-debugging`).
   - Live WebGL rendering, JS console errors, 404 checks, before/after screenshots, Barba back/forward memory checks, responsive widths (320px–2560px), WebGL-off/reduced-motion/JS-disabled modes, Safari, physical mobile devices, and Lighthouse scores remain **untested** in a live browser and must be checked once remote debugging or Playwright is enabled.
