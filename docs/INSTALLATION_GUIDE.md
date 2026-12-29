# N.D. Nakum Campus Admin — Installation Guide

## A. Department Computer Installation (End Users)

Department PCs do **not** need XAMPP, PHP, Apache, MySQL, Node.js, Visual Studio, or the `.NET SDK`.

### Prerequisites
- Windows 11 x64 (or supported Windows 10 x64).
- **Microsoft Edge Evergreen WebView2 Runtime** (preinstalled on Windows 11; the Inno Setup script checks the registry and prompts for installation if absent).
- Network access to the central HTTPS college server.

### Option 1 — Portable Self-Contained Folder (Available Now)
1. Copy the entire folder `desktop-app\dist\publish\` to the target PC (for example, `C:\Program Files\NDNakumCampusAdmin\` or `%LOCALAPPDATA%\Programs\NDNakumCampusAdmin\`).
2. Confirm `Configuration\appsettings.Production.json` points to the live college HTTPS admin URL.
3. Run `NakumCampusAdmin.exe`. (Optionally right-click -> *Send to* -> *Desktop* to create a shortcut.)

### Option 2 — Setup Installer (`NakumCampusAdmin-Setup.exe`)
> **Note:** On the current build workstation, Inno Setup 6 (`ISCC.exe`) is **not installed**, so `NakumCampusAdmin-Setup.exe` must be compiled once Inno Setup 6 is installed or via GitHub Actions (`.github/workflows/desktop-build.yml`).

Once compiled:
1. Run `NakumCampusAdmin-Setup.exe` (installs per-user to `%LOCALAPPDATA%\Programs\NDNakumCampusAdmin` by default — no admin elevation required).
2. Upgrades automatically preserve administrator edits to `Configuration\appsettings.Production.json`.
3. Launch **N.D. Nakum Campus Admin** from the Start Menu or Desktop shortcut.

---

## B. Developer & Release Build Setup

### Required Tools
- **.NET 10 LTS SDK** (`10.0.402` or compatible via `desktop-app/global.json`)
- **PHP 8.1+** (for backend verification & `scripts/verify-ci.php`)
- **Inno Setup 6** (`ISCC.exe`) for building `NakumCampusAdmin-Setup.exe`:
  ```powershell
  winget install JRSoftware.InnoSetup
  ```

### Build, Test & Package Commands

```powershell
# Check local toolchain
powershell -ExecutionPolicy Bypass -File desktop-app\Scripts\check-requirements.ps1

# Restore NuGet packages (Microsoft.Web.WebView2 1.0.3912.50)
powershell -ExecutionPolicy Bypass -File desktop-app\Scripts\restore-dependencies.ps1

# Build Release solution
powershell -ExecutionPolicy Bypass -File desktop-app\Scripts\build.ps1 -Configuration Release

# Run automated .NET unit & mock-HTTP tests
powershell -ExecutionPolicy Bypass -File desktop-app\Scripts\test.ps1 -Configuration Release

# Publish self-contained win-x64 release (~120 MB) & server package
powershell -ExecutionPolicy Bypass -File desktop-app\Scripts\publish.ps1 -Configuration Release

# Compile Inno Setup installer (requires ISCC.exe)
powershell -ExecutionPolicy Bypass -File desktop-app\Scripts\create-installer.ps1

# Full pipeline (check -> restore -> build -> test -> publish -> installer -> SHA256SUMS.txt)
powershell -ExecutionPolicy Bypass -File desktop-app\Scripts\build-all.ps1
```

### Automated Cloud Build (GitHub Actions)
The workflow [`.github/workflows/desktop-build.yml`](../.github/workflows/desktop-build.yml) builds the `.NET 10` solution, runs `NakumCampusAdmin.Tests`, publishes the self-contained `win-x64` release, compiles `NakumCampusAdmin-Setup.exe` with Inno Setup on `windows-latest`, and uploads artifacts with SHA-256 checksums.

### Low Disk Space Note
A full self-contained `win-x64` publish requires roughly **120 MB** in `desktop-app/dist/publish/` plus NuGet cache/intermediate files (~250 MB+ free on `C:` recommended before running `build-all.ps1`).
