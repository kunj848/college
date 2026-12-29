# Local Development Setup (Windows 11 + XAMPP)

## Prerequisites
- **OS:** Windows 11
- **Stack:** XAMPP with PHP 8.1+ (Apache + extensions `curl`, `fileinfo`, `gd`, `json`, `mbstring`, `openssl`, `session`, `zlib`).

## Setup Steps
1. Place or clone the project folder inside `C:\xampp\htdocs\ND.NAKUM.clg\`.
2. Ensure `php.ini` sets `upload_max_filesize = 40M`, `post_max_size = 40M`, and enables `extension=fileinfo`, `extension=gd`, `extension=curl`.
3. Create `.env` from `.env.example` (never commit `.env`):
   ```ini
   APP_ENV=development
   APP_DEBUG=true
   APP_URL=http://localhost:8080/ND.NAKUM.clg
   APP_TIMEZONE=Asia/Kolkata
   SESSION_SECURE=false
   ```
4. Confirm write permissions on `storage/`, `storage/logs/`, and `uploads/`.
5. Start Apache in XAMPP Control Panel and open:
   - Public site: `http://localhost:8080/ND.NAKUM.clg/`
   - Admin login: `http://localhost:8080/ND.NAKUM.clg/admin/login.php`
   - Verification check: run `php scripts/verify-ci.php` in terminal.
