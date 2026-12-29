# Changelog — Nakum Admin Pro & Campus Admin

## [1.1.0] - 2026-12-29
### Added
- **N.D. Nakum Campus Admin** Windows 11 x64 desktop application (`desktop-app/`) built with **C# .NET 10 LTS**, **Windows Forms**, and **Microsoft Edge WebView2** (`1.0.3912.50`), replacing the earlier uncompiled Tauri 2.0 wrapper (backed up to `backups/pre-dotnet-desktop/`).
- Original college desktop icon assets (`app.ico`, `college-logo.png`, `splash-logo.png`) generated from `assets/images/logo/nd-nakum-logo.png`.
- Environment configuration profiles (`appsettings.json`, `appsettings.Development.json`, `appsettings.Lan.json`, `appsettings.Production.json`).
- Zero-dependency `.NET 10` automated test runner (`desktop-app/NakumCampusAdmin.Tests/`, `23/23 PASS`).
- Inno Setup 6 installer script (`desktop-app/Installer/Setup.iss`), PowerShell build/publish/test/installer scripts (`desktop-app/Scripts/*.ps1`), and updated `.github/workflows/desktop-build.yml`.
- Server-side `admin/api/health.php` (`no-store`, Windows-safe write probe, zero sensitive leakage).
- Optimistic concurrency protection (`expected_updated_at` + HTTP `409 Conflict` inside `flock(LOCK_EX)`) for syllabus edits.
- Complete desktop/system documentation (`ARCHITECTURE.md`, `USER_MANUAL.md`, `TROUBLESHOOTING.md`, plus refreshed `PROJECT_AUDIT.md`, `INSTALLATION_GUIDE.md`, `DEPLOYMENT_GUIDE.md`, `SECURITY_REPORT.md`, `BACKUP_RECOVERY.md`, and `TEST_REPORT.md`).
- Self-contained `win-x64` publish (`desktop-app/dist/publish/NakumCampusAdmin.exe`), clean server deployment archive (`desktop-app/dist/ND-Nakum-Server-Deployment-Package.zip`), and `desktop-app/dist/SHA256SUMS.txt`.

### Fixed
- Fixed RBAC role validation bug in `admin/users.php` and `admin/actions/user-actions.php` (`array_keys(nd_admin_roles())`) that silently downgraded created department admins to `Read-Only Viewer`.
- Added direct-URL department guards (`nd_require_permission('view_department', ...)`) on `admin/bca-syllabus.php`, `admin/bca-repository.php`, and `admin/nursing-syllabus.php`.
- Removed hardcoded password prefill on `admin/login.php` and disabled password saving/autofill inside WebView2.
- Fixed audit log key lookups and added IST (`Asia/Kolkata`) timestamp formatting across `admin/includes/header.php`, `admin/security.php`, and `admin/includes/auth.php`.
- Hardened root `.htaccess` to block `desktop-app|ai-service|tests|Release`.

## [1.0.0] - 2026-12-29
### Added
- 5-role RBAC (`Super Administrator`, `BCA Administrator`, `Nursing Administrator`, `Content Editor`, `Read-Only Viewer`) with server-side enforcement across all admin mutation endpoints.
- Persistent **Remember Me** (`NDNAKUM_REMEMBER`) with hashed selector:validator token rotation, Trusted Devices tracking, and remote revocation (`admin/security.php`).
- Tamper-resistant secret-scrubbing audit log (`storage/audit_logs.json`, capped at 500 entries).
- CLI recovery utility (`scripts/admin-recover.php`) and verified ZIP backup tool (`scripts/backup-storage.php`).
- Installable PWA (`admin/manifest.webmanifest`, `admin/service-worker.js`, `admin/offline.html`, and generated app icons).
- Cross-device sync heartbeat and `Ctrl+K` Global Search API (`api/admin-sync.php`).
- Upgraded SaaS shell with Light/Dark/System theme cycling, Quick Add popover, Fullscreen toggle, Offline/Sync banners, and Audit Notifications.
- Interactive **Chart.js** dashboard analytics (`admin/dashboard.php`) and CSV exports (`admin/reports.php`).
- Full suite of working inner SaaS pages: `departments.php`, `courses.php`, `academic-years.php`, `subjects.php`, `syllabus.php`, `media.php`, `users.php`, `reports.php`, `security.php`, and upgraded `settings.php`.
- Optional FastAPI AI syllabus extraction microservice (`ai-service/`) with env-gated 8s proxy hook in `api/syllabus-extract.php`.
- Tauri 2.0 desktop wrapper source (`desktop-app/`), icons, and GitHub Actions build workflow (`.github/workflows/desktop-build.yml`).
- Sample production configs (`deployment/nginx.conf`, `deployment/apache-vhost.conf`).
- Playwright E2E specs (`tests/playwright/`) and executable verification suite (`tests/run_tc001_tc080.py`).

### Fixed
- Resolved live login error diagnosis (`ND.NAKUM` hash matched lowercase `nd nakum`, plus cleared active 5-attempt rate-limit lockout).
- Fixed `api/admin-sync.php` search endpoint to call `getDepartmentCourses(null)` with correct catalog keys.
- Added exact browser password-manager autofill attributes (`autocomplete="on"`, `username`, `current-password`), Caps Lock warning, and `-webkit-autofill` styling on compact `100dvh` login page.
