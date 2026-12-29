# Project Audit — Local Workspace vs GitHub `origin/main`

**Audit Date:** 2026-12-29  
**Local Workspace:** `c:\xampp\htdocs\ND.NAKUM.clg`  
**GitHub Repository:** `https://github.com/kunj848/college` (`main` at `3ee461e`)  
**Production Hosting:** InfinityFree (`if0_43801930`) — `https://ndnakumcollege.rf.gd/`  
**Desktop Client:** `N.D. Nakum Campus Admin` (`C#` / `.NET 10 LTS` / WinForms / `Microsoft.Web.WebView2 1.0.3912.50`)

---

## 1. Local Workspace vs GitHub `origin/main` (`3ee461e`) Diff Summary

| Area | GitHub `origin/main` (`3ee461e`) | Current Local Workspace |
| --- | --- | --- |
| **Git History** | Single initial commit (`Initial commit - N.D. Nakum College Website`) | Preserved cleanly; new changes committed on branch `feature/desktop-production-deployment` (no `reset --hard`, no force push) |
| **Public Website** | Older static PHP pages & legacy `assets/images/*.jpg` files | Upgraded 22 PHP pages (`anm.php`, `gnm.php`, `pb-bsc-nursing.php`, `bsc-nursing.php`, `msc-nursing.php`, `events.php`, `faculty.php`, `gallery.php`, `notices.php`, `achievements.php`, `student-activities.php`, `management.php`, `principal.php`, `vision-mission.php`, `403.php`, `404.php`, `500.php`), new 3D `.glb` models, campus/logo assets, WhatsApp admission inquiry, and `sitemap.xml` |
| **Admin Portal (`admin/`)** | **Absent** on `origin/main` | Complete minimalist + soft Neumorphism PHP admin suite with 5-role RBAC, CSRF, rate limiting, audit logs, syllabus auto-extraction, `admin/api/health.php`, optimistic concurrency HTTP `409`, and empty-password login |
| **Windows Desktop App** | **Absent** on `origin/main` | Complete `.NET 10 LTS` WinForms + WebView2 solution in `desktop-app/` configured for `https://ndnakumcollege.rf.gd/admin/` with GitHub Releases update checking and Inno Setup `Setup.iss` |
| **CI/CD Workflows** | **Absent** on `origin/main` | 5 pinned GitHub Actions workflows (`website-ci.yml`, `website-deploy.yml`, `desktop-ci.yml`, `desktop-release.yml`, `rollback.yml`) using verified upstream commit SHAs |
| **Runtime Data & Secrets** | Absent on `origin/main` | **Kept strictly out of Git** via `.gitignore` (`.env`, `storage/*.json`, `uploads/` runtime files, `backups/`, `desktop-app/dist/`, 2 oversized/duplicate unused raw assets) |

---

## 2. Backend & Hosting Fixes Applied

1. **`includes/env.php` (`open_basedir` Safety):** Changed `!is_file($file)` to `!@is_file($file)` to prevent InfinityFree warnings when probing outside `/htdocs/`.
2. **`scripts/verify-ci.php`:** Added InfinityFree 10 MB deployable file limit check and `appsettings.Production.json` HTTPS/no-`localhost` check.
3. **`admin/users.php` & `admin/actions/user-actions.php`:** Fixed `array_keys(nd_admin_roles())` bug so department admins retain their assigned role.
4. **`admin/bca-syllabus.php`, `admin/bca-repository.php`, `admin/nursing-syllabus.php`:** Added direct-URL `nd_require_permission('view_department', ...)` guards.
5. **`admin/api/health.php`:** Windows-compatible temp-file write probe returning HTTP `200` + `no-store` headers with zero sensitive data.
6. **`admin/login.php` & `admin/logout.php`:** Removed password prefill; added `autocomplete="off"` / `new-password` for desktop UA and `no-store` logout headers.
7. **`admin/includes/syllabus-form.php` & `admin/actions/syllabus-actions.php`:** Added `expected_updated_at` optimistic concurrency guard returning HTTP `409 Conflict` inside `flock(LOCK_EX)`.
8. **Audit Log Display (`admin/includes/header.php`, `admin/security.php`, `admin/includes/auth.php`):** Normalized keys and formatted timestamps in `Asia/Kolkata` (IST).
