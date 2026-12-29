# Data Persistence & Storage Migration Guide (Database-Free Architecture)

## Storage Model
This website does **not** use MySQL, MariaDB, PostgreSQL, or MongoDB. No `.sql` file import is required.

All dynamic records live in locked atomic JSON files under private `storage/`:
- `storage/admin.json` — Administrator credentials (`password_hash()` Bcrypt/Argon2) and password change flag.
- `storage/syllabus.json` — Dynamic BCA Semesters 1–6 and Nursing (ANM, GNM, P.B.B.Sc., B.Sc., M.Sc.) syllabus entries.
- `storage/activities.json` — Campus activity albums and gallery photo metadata.
- `storage/rate_limits.json` — Hashed IP login retry throttling buckets.

## First-Time Production Initialization
1. If deploying fresh, `includes/storage-helper.php` initializes `storage/*.json` safely on first request (default initial login: `ND.NAKUM` / `ND Nakum` — change immediately in `admin/settings.php`).
2. If migrating existing local uploaded syllabi/activities to a new host for the first time, copy `storage/*.json` and `uploads/` manually over SFTP while keeping directory `.htaccess` and `index.php` guards intact.
3. Subsequent GitHub code deployments via `.github/workflows/deploy.yml` exclude `storage/*.json` and `uploads/` so admin uploads on the live site are never overwritten.
