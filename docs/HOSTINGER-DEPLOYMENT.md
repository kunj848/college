# Hostinger hPanel Deployment Guide

1. **Select PHP 8.1 / 8.2:** In hPanel -> *Advanced -> PHP Configuration*, choose PHP `8.2` and confirm extensions `curl`, `fileinfo`, `gd`, `mbstring`, `openssl`, `zip` are active; set `upload_max_filesize = 32M` and `post_max_size = 32M`.
2. **Upload Application Files:** Extract source into `domains/YOUR_COLLEGE_DOMAIN/public_html/` (or configure SSH/SFTP keys via `.github/workflows/deploy.yml`). Never upload `backups/` or `.env`.
3. **Configure Private `.env` Outside `public_html`:**
   Place `.env` in `domains/YOUR_COLLEGE_DOMAIN/ndnakum-secrets/.env` (one folder above `public_html`):
   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://YOUR_COLLEGE_DOMAIN
   APP_TIMEZONE=Asia/Kolkata
   SESSION_SECURE=true
   ```
4. **Permissions & Initial Admin Password:** Ensure `storage/` and `uploads/` are writable (`750`), open `https://YOUR_COLLEGE_DOMAIN/admin/login.php`, and immediately change the initial setup password via **Account Settings**.
5. **SSL & HTTPS Redirect:** Enable Auto-SSL in hPanel -> *Security -> SSL*, then uncomment the HTTPS `RewriteCond` redirect block and `ErrorDocument` lines in `.htaccess`.
6. **Domain Canonical Update:** Update `data/college-info.json`, `robots.txt`, and `sitemap.xml` with your live domain (`https://YOUR_COLLEGE_DOMAIN`).
