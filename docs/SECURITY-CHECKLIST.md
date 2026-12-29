# Production Security Checklist

## Implemented Protections
- [x] `APP_ENV=production` disables `display_errors` and writes logs to `storage/logs/php-error.log`.
- [x] Session cookies use `httponly = true`, `samesite = Lax`, and automatic `secure = true` under HTTPS / SSL reverse proxies (`nd_is_https()`).
- [x] Admin authentication uses `strcmp()` + `password_verify()`, `session_regenerate_id(true)`, User-Agent binding, 30-min inactivity TTL, IP rate limiting, and CSRF tokens on all POST actions.
- [x] `.htaccess` denies direct HTTP access to `.env`, `.git`, `.github`, `storage/`, `uploads/`, `backups/`, `docs/`, `scripts/`, `tools/`, and `Options -Indexes`.
- [x] PDF uploads check `.pdf`, `finfo` MIME, `%PDF-` signature, and `20 MB` cap; activity images verify `JPG/PNG/WebP`, `getimagesize()`, and `5 MB` cap; `uploads/.htaccess` disables PHP execution and all downloads stream via `api/media.php` (`403` for drafts).
- [x] Security headers: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, and conditional HSTS on production HTTPS.

## Mandatory Pre-Launch Operator Actions
- [ ] Update the initial `ND.NAKUM` password (`ND Nakum`) via **Account Settings** (`admin/settings.php`).
- [ ] Place `.env` in `../ndnakum-secrets/.env` outside public webroot with `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE=true`, and verified `APP_URL`.
- [ ] Enable SSL on the domain before uncommenting the HTTPS redirect rule in `.htaccess`.
