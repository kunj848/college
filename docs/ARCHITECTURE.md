# N.D. Nakum Campus Admin — Architecture

## 1. High-Level Centralized Architecture

N.D. Nakum Campus Admin is a **centralized multi-user Windows desktop administration client** connected over HTTPS to the existing **database-free static PHP 8+ administration backend**. No client PC stores a local database, XAMPP stack, PHP runtime, or Node.js service.

```mermaid
flowchart LR
    subgraph PC["Department PCs (Windows 11 x64)"]
        APP["NakumCampusAdmin.exe (.NET 10 WinForms + WebView2)"]
        PROF["%LOCALAPPDATA%\\NDNakumCampusAdmin (WebView2 Profile + Logs)"]
    end

    subgraph SRV["Central PHP Server (Apache / Nginx + HTTPS)"]
        HEALTH["admin/api/health.php (No-Store Health Probe)"]
        ADMIN["admin/ (RBAC, CSRF, Auth, Syllabus & Activity CRUD)"]
        STORE["storage/ (Atomic flock JSON + Audit Logs)"]
        UPLOADS["uploads/ (Protected PDFs & Media)"]
        PUB["Public College Website (index.php, bca.php, nursing.php)"]
    end

    APP -->|"HTTPS GET/HEAD Probe"| HEALTH
    APP -->|"HTTPS Session + Strict TLS"| ADMIN
    APP <--> PROF
    ADMIN <--> STORE
    ADMIN <--> UPLOADS
    PUB -->|"Read-Only"| STORE
    PUB -->|"Read-Only"| UPLOADS
```

## 2. Desktop Application Stack (`desktop-app/`)

- **Runtime:** `.NET 10 LTS` (`net10.0-windows`, `win-x64`, self-contained publish).
- **UI Shell:** Windows Forms with `ApplicationHighDpiMode=PerMonitorV2`, custom original college icon assets (`Assets/app.ico`, `Assets/college-logo.png`, `Assets/splash-logo.png`).
- **Browser Engine:** `Microsoft.Web.WebView2` (`1.0.3912.50`) using the Microsoft Edge Evergreen WebView2 Runtime.
- **Installer:** Inno Setup 6 (`desktop-app/Installer/Setup.iss` -> `desktop-app/dist/NakumCampusAdmin-Setup.exe`).
- **Single-Instance:** Per-Windows-user Named Mutex + Win32 restore message brings the existing window forward instead of launching duplicates.
- **Local State:** Isolated under `%LOCALAPPDATA%\NDNakumCampusAdmin\` (WebView2 user data folder, multi-monitor window bounds, and rolling diagnostic logs).

## 3. Core Services & Forms

| Component | Responsibility |
| --- | --- |
| `Program.cs` | Single-instance guard, global exception handlers, config/log bootstrap, async startup flow |
| `ConfigurationService` | Loads `appsettings.json` + environment overlay (`Development`, `Lan`, `Production`) |
| `ConnectionService` | Probes `admin/api/health.php` (GET/HEAD) with timeout, TLS enforcement, and Diagnostic Reference IDs |
| `NavigationService` | Enforces strict URI origin allowlist before any WebView2 navigation |
| `WebViewService` | Hardens WebView2 (disables password autosave, general autofill, host objects, release DevTools), wires downloads and status events |
| `DownloadService` | Routes PDF/CSV exports cleanly to the user's `Downloads` folder with progress reporting |
| `SessionService` | Manages clean desktop session teardown and cookie/storage handling |
| `UpdateService` | Reads optional update manifest metadata without executing unsigned installers |
| `LoggingService` | Structured rolling logs under `%LOCALAPPDATA%\NDNakumCampusAdmin\Logs` (no passwords/tokens logged) |
| `MainWindow` / `SplashScreen` / `ConnectionErrorForm` / `AboutForm` | Branded WinForms UI, `F5` safe reload, `F11` fullscreen, retry & diagnostics UX |

## 4. Environment Configuration Profiles

| File | Purpose | Hardcoded `localhost` Allowed? |
| --- | --- | --- |
| `Configuration/appsettings.json` | Base non-secret defaults & environment selector | **No** |
| `Configuration/appsettings.Development.json` | Local XAMPP development (`http://localhost:8080/ND.NAKUM.clg/admin/`) | **Yes** (CI allowlisted exclusively here) |
| `Configuration/appsettings.Lan.json` | College LAN HTTPS server template | **No** |
| `Configuration/appsettings.Production.json` | Public HTTPS production server (preserved across Inno Setup upgrades) | **No** |

## 5. Backend Integration Contract

- **Health Check:** `GET` / `HEAD` `admin/api/health.php` returns JSON with `Cache-Control: no-store`, zero credentials/secrets, and performs a real temp-file write+unlink probe in `ND_STORAGE_DIR` (compatible with Windows ACLs).
- **Empty-Password Startup:** When `admin/login.php` detects `NakumCampusAdmin` in the User-Agent (and in general startup defaults), the password input renders empty with `autocomplete="off"` / `autocomplete="new-password"` and `data-lpignore="true"`.
- **Optimistic Concurrency:** Syllabus edits carry `expected_updated_at` and validate inside `flock(LOCK_EX)` in `admin/actions/syllabus-actions.php`, returning HTTP `409 Conflict` if another administrator modified the same record.
- **Role-Based Access Control:** `admin/includes/auth.php` enforces `view_department` and mutation permissions across `admin/bca-syllabus.php`, `admin/bca-repository.php`, `admin/nursing-syllabus.php`, and action endpoints.

## 6. Storage Architecture

All data remains in the existing **database-free** atomic JSON files under `storage/` (`admin.json`, `syllabus.json`, `activities.json`, `audit_logs.json`, `rate_limits.json`, `remember_tokens.json`, `settings.json`) and uploaded files under `uploads/`.
