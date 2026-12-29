# Progressive Web App (PWA) Guide

## Included PWA Assets
- Web App Manifest: `admin/manifest.webmanifest` (`display: standalone`, `start_url: ./dashboard.php`)
- Service Worker: `admin/service-worker.js` (`nakum-admin-pro-v1`)
- Offline Fallback: `admin/offline.html`
- App Icons: `admin/assets/icons/icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `apple-touch-icon.png`

## Caching Safety Rules
- Static assets only (`css`, `js`, images, icons, `manifest.webmanifest`, `offline.html`).
- **Never** caches `.php` pages, `/api/`, `/actions/`, `/storage/`, or `/uploads/` so authenticated college data is never exposed offline or stale across devices.
- Includes `SKIP_WAITING` update handling and an in-app reload toast when a newer service worker installs.

## Installing on Devices
- **Desktop (Chrome / Edge):** Requires HTTPS. Click the browser Install icon or the topbar download button.
- **Android (Chrome):** Menu &rarr; **Install app** / **Add to Home screen**.
- **iOS (Safari):** Share button &rarr; **Add to Home Screen**.
