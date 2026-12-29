# Project Architecture & Real-Time Audit Analysis

## 1. Technology Stack
- **Backend:** Procedural PHP 8.1+ (`curl`, `fileinfo`, `gd`, `json`, `mbstring`, `openssl`, `session`, `zlib`).
- **Storage Architecture:** 100% database-free locked atomic JSON storage (`storage/admin.json`, `storage/syllabus.json`, `storage/activities.json`, `storage/rate_limits.json`) via `includes/storage-helper.php` (`flock` locking + atomic temp-rename).
- **Controlled Media:** `uploads/` is HTTP-blocked by `.htaccess` + `index.php`; all PDFs and activity photos stream safely through `api/media.php`.
- **Frontend:** Semantic HTML5, CSS3 design system (`tokens.css`, `base.css`, `pages.css`), Vanilla JS, GSAP 3 + ScrollTrigger, Three.js + GLTFLoader, Lenis, Barba.js, Swiper.js, GLightbox.

## 2. WebSocket, Webhook & AJAX Audit
| Technology | Detected? | Implementation / Finding | Shared Hosting Compatible? |
| :--- | :---: | :--- | :--- |
| **WebSockets (`ws://`, `wss://`, `Ratchet`, `socket.io`)** | No | `0` occurrences across PHP/JS. No persistent socket server required. | Yes (N/A) |
| **Webhooks (`webhook`, `callback_url`, `notification_url`)** | No | `0` inbound webhook endpoints exist. | Yes (N/A) |
| **Server-Sent Events (`EventSource`)** | No | `0` occurrences. | Yes (N/A) |
| **AJAX / Fetch API (`fetch()`)** | Yes | `assets/js/admission-inquiry.js` posts CSRF-protected JSON to `api/send-admission-inquiry.php` (optional outbound Meta Cloud API via PHP `curl`, automatic fallback to WhatsApp `wa.me`). | **Yes — 100% Compatible** |

## 3. Recommendation
Standard synchronous PHP HTTP requests + `fetch()` AJAX (`api/send-admission-inquiry.php` and form submissions in `admin/actions/`) fulfill all institutional requirements reliably without Node.js daemons, Ratchet workers, or VPS-only background processes.
