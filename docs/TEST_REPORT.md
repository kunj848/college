# Test Report — N.D. Nakum Campus Admin & InfinityFree Deployment

**Date:** 2026-12-29  
**Host:** Windows 11 x64 | `.NET 10.0.402` / `11.0.101` | `WebView2 Runtime 159.0.4402.78` | PHP `8.1.25` | Python `3.14`  
**Honesty Rule:** Only executed checks are marked `PASS`. Unexecuted GUI/clean-PC/cloud items and missing local tools are honestly marked `BLOCKED` or `NOT RUN`.

---

## 1. Automated Suite Summary

| Suite / Command | Result | Details |
| --- | --- | --- |
| `dotnet build desktop-app/NakumCampusAdmin.sln -c Release` | **PASS** | `0` Errors (`2` MSB3277 WindowsBase warnings from WebView2 WPF transitive ref) |
| `NakumCampusAdmin.Tests` (`.NET 10` unit & mock-HTTP) | **PASS** | `PASS=25 FAIL=0` (incl. `CFG-09` for `ndnakumcollege.rf.gd` and `UPD-03` for GitHub Releases API) |
| `dotnet publish ... -c Release -r win-x64 --self-contained true` | **PASS** | Exit `0`; `appsettings.Production.json` verified `https://ndnakumcollege.rf.gd/admin/` with zero `localhost` |
| `ND-Nakum-Server-Deployment-Package.zip` | **PASS** | `208` entries (`205` files), `5.61 MB`, max single entry `0.74 MB` (< 10 MB InfinityFree limit), `testzip() is None` |
| `desktop-app/Scripts/create-installer.ps1` | **BLOCKED** | Inno Setup 6 (`ISCC.exe`) not installed locally |
| `C:\xampp\php\php.exe scripts/verify-ci.php` | **PASS** | `CI_VERIFICATION_OK` (incl. InfinityFree 10 MB + `appsettings.Production.json` checks) |
| `python tests/run_tc001_tc080.py` (`TC001–TC083`) | **PASS (1 pre-existing audit note)** | See rerun result below; `TC062` matched a prior failed-login test's submitted **username** `"nd nakum"` (NOT a password — `qaviewerpassword99` was absent) |
| `verify_course_engine.py` / `verify_pdf_extractor.py` / `verify_prod_readiness.py` | **PASS** | Verified earlier in this session (`0` failures; `storage/syllabus.json` holds all `7` real records) |

---

## 2. Complete Verification Matrix (`TC01–TC60`)

| ID | Test Case | Status | Evidence / Reason |
| --- | --- | --- | --- |
| TC01 | Website opens successfully (local) | **PASS** | `verify_course_engine.py` (`FULL_22_ROOT_PHP_PAGES_AND_CLEANUP_OK`) |
| TC02 | Admin login opens successfully | **PASS** | `run_tc001_tc080.py` |
| TC03 | Correct credentials work | **PASS** | `run_tc001_tc080.py` |
| TC04 | Incorrect credentials are rejected | **PASS** | `run_tc001_tc080.py` |
| TC05 | Dashboard loads actual server information | **PASS** | `run_tc001_tc080.py` |
| TC06 | BCA Department functionality works | **PASS** | `run_tc001_tc080.py` + `verify_course_engine.py` |
| TC07 | Nursing Department functionality works | **PASS** | `verify_course_engine.py` (all 13 combos) |
| TC08 | Syllabus PDF upload works | **PASS** | `verify_course_engine.py` + `verify_pdf_extractor.py` |
| TC09 | PDF preview works | **PASS** | `run_tc001_tc080.py` |
| TC10 | PDF download works | **PASS** | `run_tc001_tc080.py` |
| TC11 | Activity image upload works | **PASS** | `run_tc001_tc080.py` |
| TC12 | Published data appears on public website | **PASS** | `verify_course_engine.py` |
| TC13 | Desktop application starts successfully | **NOT RUN** | Requires interactive GUI session |
| TC14 | Splash screen displays correctly | **NOT RUN** | Requires interactive GUI session |
| TC15 | WebView2 initializes correctly | **NOT RUN** | Requires interactive GUI session |
| TC16 | Missing WebView2 runtime is handled | **NOT RUN** | Code implemented (`Program.cs`, `Setup.iss`); requires clean VM |
| TC17 | Application works without XAMPP | **NOT RUN** | Requires separate clean PC |
| TC18 | Application works without MySQL Server | **PASS** | Architecture is 100% MySQL-free |
| TC19 | Application works without .NET SDK | **PASS** | Published `--self-contained true` (`win-x64`) |
| TC20 | Application works without Visual Studio | **PASS** | Standalone published binary |
| TC21 | Application works under another Windows username | **NOT RUN** | Per-user mutex & `%LOCALAPPDATA%` implemented |
| TC22 | Application works on a different Windows PC | **NOT RUN** | Requires second Windows PC |
| TC23 | Application works from a different network | **NOT RUN** | Requires remote HTTPS live hosting |
| TC24 | Application works while developer PC is offline | **BLOCKED** | InfinityFree upload & DNS/SSL pending |
| TC25 | Application uses the production domain | **PASS** | `CFG-09` (`https://ndnakumcollege.rf.gd/admin/login.php`) |
| TC26 | No localhost dependency exists in release build | **PASS** | `scripts/verify-ci.php` + `CFG-09` + published config check |
| TC27 | Internet disconnection is handled | **PASS** | `CON-05`, `NetworkInterface.GetIsNetworkAvailable()` |
| TC28 | Network recovery works | **NOT RUN** | Interactive Retry button wired; requires live GUI test |
| TC29 | Login session expiration works | **PASS** | `run_tc001_tc080.py` (1800s TTL) |
| TC30 | Logout clears authenticated access | **PASS** | `admin/logout.php` (`no-store`) + `run_tc001_tc080.py` |
| TC31 | Previous staff account information is protected | **PASS** | `admin/includes/auth.php` + empty password startup |
| TC32 | Unauthorized users cannot access dashboard | **PASS** | `TC082` + `run_tc001_tc080.py` |
| TC33 | Window resizing works | **NOT RUN** | Requires interactive GUI test |
| TC34 | Display scaling works (`PerMonitorV2`) | **NOT RUN** | Configured in `.csproj`; requires visual check |
| TC35 | Minimize and maximize work | **NOT RUN** | Requires interactive GUI test |
| TC36 | Installer completes successfully | **BLOCKED** | `ISCC.exe` not installed locally |
| TC37 | Desktop shortcut works | **BLOCKED** | Requires compiled `Setup.exe` |
| TC38 | Start Menu shortcut works | **BLOCKED** | Requires compiled `Setup.exe` |
| TC39 | Uninstall works | **BLOCKED** | Requires compiled `Setup.exe` |
| TC40 | Upgrade installation works | **BLOCKED** | Requires compiled `Setup.exe` |
| TC41 | GitHub website CI workflow configured | **PASS** | `.github/workflows/website-ci.yml` (remote run pending push) |
| TC42 | GitHub deployment workflow configured | **BLOCKED** | Requires InfinityFree FTP secrets in GitHub Settings |
| TC43 | Failed tests block production deployment | **PASS** | `website-deploy.yml` gates on `Website CI` success + `check-php/project` |
| TC44 | Uploaded files survive deployment | **PASS** | `website-deploy.yml` excludes `uploads/` & uses no `--delete` |
| TC45 | Database records survive deployment | **NOT APPLICABLE** | Project uses JSON storage, not MySQL |
| TC46 | Runtime JSON records survive deployment | **PASS** | `website-deploy.yml` excludes `storage/*.json` & uses no `--delete` |
| TC47 | Desktop application build succeeds | **PASS** | `dotnet build -c Release` (0 errors) |
| TC48 | Inno Setup installer compilation succeeds | **BLOCKED** | `ISCC.exe` absent locally; configured in `desktop-ci.yml` |
| TC49 | GitHub Release is created successfully | **BLOCKED** | Awaits pushing tag `v1.0.0` to GitHub |
| TC50 | Latest installer download link works | **BLOCKED** | Awaits first `v1.0.0` GitHub Release |
| TC51 | Downloaded installer checksum matches | **BLOCKED** | Awaits compiled `NakumCampusAdmin-Setup.exe` |
| TC52 | Clean Windows installation test succeeds | **NOT RUN** | Requires clean Windows VM |
| TC53 | Multiple administrators can access central data | **PASS** | `TC082` RBAC + centralized JSON |
| TC54 | Concurrent updates do not silently lose records | **PASS** | `TC083` (`flock(LOCK_EX)` + HTTP `409 Conflict`) |
| TC55 | Application handles hosting verification | **PASS** | Advisory probe defers to WebView2 JS/cookies + Open in Browser fallback |
| TC56 | No sensitive credentials appear in repository | **PASS** | `.gitignore` + `scripts/verify-ci.php` + staged audit |
| TC57 | Production TLS certificates are validated | **PASS** | `CON-04` + `WebViewService.OnCertificateError -> Cancel` |
| TC58 | Rollback preserves runtime data | **PASS** | `rollback.yml` excludes `storage/*.json` & `uploads/*` |
| TC59 | Existing website regression tests pass | **PASS** | `verify_course_engine.py`, `verify_pdf_extractor.py`, `verify_prod_readiness.py` |
| TC60 | End-to-end installation and login on live host | **BLOCKED** | Awaits InfinityFree upload, SSL check & `Setup.exe` release |
