# Security Report — N.D. Nakum Campus Admin & Backend

**Date:** 2026-12-29  
**Scope:** PHP 8+ Admin Backend (`admin/`, `api/`, `.htaccess`) and `.NET 10` WinForms + WebView2 Desktop Client (`desktop-app/`)

---

## 1. Desktop Client Hardening

| Control | Implementation |
| --- | --- |
| **No Credential Storage** | Zero usernames/passwords hardcoded in C#, `appsettings*.json`, scripts, or installer files |
| **Autofill & Password Save Disabled** | `WebViewService` sets `IsPasswordAutosaveEnabled = false` and `IsGeneralAutofillEnabled = false` |
| **Host Object & Script Surface** | `AreHostObjectsAllowed = false`; Release builds disable WebView2 DevTools |
| **Strict TLS / Certificate Validation** | Desktop client never ignores or bypasses TLS/SSL certificate errors (`HttpClient` and WebView2) |
| **Origin Allowlist** | `NavigationService` restricts navigation strictly to configured origins in `appsettings*.json` |
| **Per-User Isolated State** | WebView2 profile and rolling logs live under `%LOCALAPPDATA%\NDNakumCampusAdmin\` |
| **Log Sanitization** | `LoggingService` writes diagnostic events and Reference IDs only — never passwords, CSRF tokens, or cookies |
| **Single-Instance Guard** | Named Mutex scoped per Windows user session prevents duplicate overlapping sessions |

## 2. PHP Backend Hardening

| Control | Implementation |
| --- | --- |
| **Empty-Password Startup** | `admin/login.php` renders `value=""` with `autocomplete="off"`, `autocomplete="new-password"`, and `data-lpignore="true"` for the desktop UA |
| **Sign-Out Cache Purge** | `admin/logout.php` emits `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` (and `Clear-Site-Data` over HTTPS) |
| **Health Probe Privacy** | `admin/api/health.php` returns minimal JSON health status only with `no-store` headers and zero paths/versions/secrets |
| **RBAC Fix & Direct-URL Guards** | Fixed `array_keys(nd_admin_roles())` bug in `admin/users.php` and `admin/actions/user-actions.php`; added `nd_require_permission('view_department', ...)` on `bca-syllabus.php`, `bca-repository.php`, and `nursing-syllabus.php` |
| **Optimistic Concurrency** | `expected_updated_at` checked inside `flock(LOCK_EX)` in `admin/actions/syllabus-actions.php`, returning HTTP `409 Conflict` |
| **Audit Log Integrity** | Secret-scrubbing JSON audit trail rendered with IST timestamps (`Asia/Kolkata`) |
| **Web Exposure Guard** | Root `.htaccess` blocks direct access to `desktop-app|ai-service|tests|Release`; server deployment ZIP excludes `.env`, `backups/`, `tests/`, `desktop-app/`, `ai-service/`, and `.git/` |
| **CI Localhost Hygiene** | `scripts/verify-ci.php` passed (`code_scanned=170`, `localhost` permitted solely in `appsettings.Development.json`) |

## 3. Open Pre-Production Items (Must Complete Before Go-Live)

1. Change the initial `ND.NAKUM` setup password in `storage/admin.json` (`must_change=true`).
2. Provision production HTTPS hosting with a trusted CA TLS certificate and restrict `/admin/` by static IP or VPN if practical.
3. Obtain an EV/OV Authenticode certificate to code-sign `NakumCampusAdmin.exe` and `NakumCampusAdmin-Setup.exe`.
4. Compile `NakumCampusAdmin-Setup.exe` with Inno Setup 6 (`ISCC.exe`) or GitHub Actions CI before department-wide rollout.
