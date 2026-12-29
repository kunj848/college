# N.D. Nakum College — Dynamic Syllabus & Activity Admin System

## Access & Initial Credentials

- **Admin Login URL (XAMPP):** `http://localhost:8080/ND.NAKUM.clg/admin/login.php`
- **Admin Dashboard URL:** `http://localhost:8080/ND.NAKUM.clg/admin/dashboard.php`
- **Username:** `ND.NAKUM` *(case-sensitive)*
- **Password:** `nd nakum` *(case-sensitive, lowercase, contains a space)*
- **Role:** `Super Administrator` *(legacy `Administrative` auto-normalized)*

> **Forgot Password / Lockout Recovery (Server Owner CLI):** Run `php scripts/admin-recover.php --status`, `php scripts/admin-recover.php --unlock-rate-limits`, or `php scripts/admin-recover.php --reset-password ND.NAKUM <new_password>`.

> **Production Security Requirement:** Upon first login, open **Account Settings** (`admin/settings.php`) and update the initial setup password before deploying to a live server.

---

## Architecture, Storage & Upload Configuration

### Private JSON Storage (`storage/`)
- `storage/admin.json` — Administrative account record storing `password_hash()` (Bcrypt/Argon2), role, timestamps, and `must_change_password` flag.
- `storage/syllabus.json` — Dynamic BCA (Semesters 1–6) and Nursing (GNM, P.B.B.Sc., B.Sc., M.Sc.) syllabus metadata.
- `storage/activities.json` — Dynamic college activity metadata, gallery image arrays, cover selections, and ordering.
- `storage/rate_limits.json` — IP-hashed failed login attempt buckets (max 5 failed attempts per 10-minute window).
- **Concurrency & Safety:** `includes/storage-helper.php` enforces exclusive `flock()` locking during mutations, atomic write-to-temp + rename commits, automatic `.corrupt.*.bak` snapshot creation if malformed JSON is encountered, and rollback of uploaded files if metadata saving fails.
- **Direct Access Lock:** Protected by `storage/.htaccess` (`Require all denied`), `storage/index.php` (`403 Forbidden`), and root `.htaccess` rewrite denial.

### Controlled File Storage (`uploads/` + `api/media.php`)
- `uploads/syllabus/bca/` & `uploads/syllabus/nursing/` — PDFs only, max `20 MB`, verified by `finfo` MIME detection + `%PDF-` signature + randomized filenames (`syl_YYYYMMDDHHMMSS_random.pdf`).
- `uploads/activities/` — JPG, JPEG, PNG, and WebP images only, max `5 MB` per image, verified by `finfo` MIME + `getimagesize()` dimensions + randomized filenames (`act_YYYYMMDDHHMMSS_random.<ext>`).
- `uploads/.htaccess` disables PHP engine execution and denies direct HTTP file access; all previews, downloads, and gallery images stream through `api/media.php`, which serves unpublished items (`draft`) **only** to authenticated administrators and blocks unauthenticated visitors with `HTTP 403 Forbidden`.

---

## Localhost & Production Deployment Instructions

### Localhost (XAMPP / PHP 8+)
1. Ensure Apache runs with PHP `8.1+` (`fileinfo` and `gd` extensions enabled, `upload_max_filesize >= 20M`, `post_max_size >= 25M` inside `php.ini`).
2. Confirm `storage/` and `uploads/` folders are writable by Apache / PHP.
3. Visit `http://localhost:8080/ND.NAKUM.clg/admin/login.php` and sign in.

### Production Checklist
1. Enable HTTPS and ensure `AllowOverride All` (or equivalent Nginx rules blocking `/storage`, `/uploads`, `/backups`) is active so `.htaccess` denies direct file access.
2. Sign in and change the default `ND Nakum` password immediately via `admin/settings.php`.
3. Schedule periodic backups of `storage/` and `uploads/`.

---

## Backup & Rollback Instructions

Pre-upgrade copies of every modified existing file are preserved inside:
`backups/pre-admin-upgrade/`

To roll back a modified public template, copy the original file back from `backups/pre-admin-upgrade/<relative-path>` to the project root.
