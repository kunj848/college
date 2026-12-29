# Hosting Requirements & Compatibility

## Supported Hosting Types
- **PHP Shared Hosting:** Hostinger hPanel, cPanel Shared Hosting, Plesk, DirectAdmin.
- **Cloud / VPS:** Ubuntu/Debian Apache or Nginx+PHP-FPM VPS.
- **Incompatible / Unnecessary:** Static-only hosts without PHP (e.g. GitHub Pages, Netlify).

## Minimum Server Specifications
- **PHP Version:** PHP 8.1 or 8.2+ (tested on PHP 8.1.25; CI targets PHP 8.2).
- **Required PHP Extensions:** `curl`, `fileinfo`, `gd`, `json`, `mbstring`, `openssl`, `session`, `zlib`.
- **PHP Limits:** `upload_max_filesize >= 25M`, `post_max_size >= 30M`, `memory_limit >= 128M`.
- **Apache Modules:** `mod_rewrite`, `mod_headers`, `mod_deflate`, `mod_expires`, with `AllowOverride All` enabled so `.htaccess` locks `storage/`, `uploads/`, `.env`, `backups/`, `docs/`, and `scripts/`.
- **Persistence:** Writable permissions (`750`) on `storage/`, `storage/logs/`, `uploads/syllabus/bca/`, `uploads/syllabus/nursing/`, and `uploads/activities/`.
- **Databases / Workers:** None required (100% database-free JSON persistence, no Node.js or WebSocket daemon needed).
