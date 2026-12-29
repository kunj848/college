# cPanel Shared Hosting Deployment Guide

1. **MultiPHP Manager & INI Editor:** Switch your domain to PHP `8.1` or `8.2`, then in *MultiPHP INI Editor* set `upload_max_filesize = 32M`, `post_max_size = 32M`, and `display_errors = Off`.
2. **Upload Source to `public_html/`:** Deploy via SFTP/SSH (or upload clean source ZIP excluding `.git/`, `backups/`, and `.env`). Keep `public_html/.htaccess`.
3. **External Secrets File:** Create `/home/YOUR_CPANEL_USER/ndnakum-secrets/.env` outside `public_html` with `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://YOUR_COLLEGE_DOMAIN`, `SESSION_SECURE=true`, and optional `WA_*` keys.
4. **Subdirectory vs Root:**
   - Root (`https://YOUR_COLLEGE_DOMAIN/`): All `base_url()`, `asset()`, `page_url()` paths resolve cleanly at `/`, and `ErrorDocument 403/404/500` in `.htaccess` can be uncommented.
   - Subdirectory (`https://YOUR_COLLEGE_DOMAIN/college/`): Leave `APP_URL=https://YOUR_COLLEGE_DOMAIN/college`; PHP path resolution automatically detects subdirectory depth.
5. **SSL (AutoSSL):** Issue SSL certificate in cPanel, verify `https://` loads cleanly, then uncomment the HTTPS redirect rules in `.htaccess`.
