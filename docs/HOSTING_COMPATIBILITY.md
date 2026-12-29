# InfinityFree Hosting Compatibility Report

**Target Host:** InfinityFree (`if0_43801930`)  
**Production Domain:** `https://ndnakumcollege.rf.gd/`  
**Remote Document Root:** `/htdocs/`  
**Audit Date:** 2026-12-29

---

## 1. Compatibility Matrix

| Requirement / Limit | Status | Implementation / Notes |
| --- | --- | --- |
| **PHP Version (8.x)** | **Compatible** | Codebase tested on PHP `8.1.25` locally and validated on PHP `8.2` in GitHub Actions CI |
| **Database Independence** | **Compatible** | 100% database-free atomic JSON (`storage/*.json`) — zero MySQL dependency or remote DB credentials exposed |
| **Single File Size Limit (10 MB)** | **Fixed & Enforced** | Excluded unused 23.14 MB raw photo (`Collage Building Elivation Photo_page-0001.jpg.jpeg`) and duplicate PDF from Git, server ZIP, and FTPS deploy. Max deployable file is **0.74 MB**; total ZIP is **5.61 MB**. Enforced by `scripts/verify-ci.php` and `website-ci.yml`. |
| **`open_basedir` Restriction** | **Fixed** | Updated `includes/env.php` line 32 from `!is_file($file)` to `!@is_file($file)` so checking outside `/htdocs/` never triggers warnings |
| **No SSH / Root / Daemons** | **Compatible** | Zero background Node.js/Python daemons required; FTPS (`lftp`, Explicit `AUTH TLS`, port 21, passive mode) used for deployment |
| **Apache `.htaccess` Directives** | **Compatible** | Standard `mod_rewrite`, `mod_headers`, `mod_deflate`, `mod_expires`, `Options -Indexes`. HTTPS redirect rules remain commented until SSL certificate is active on `ndnakumcollege.rf.gd`. |
| **Browser JS / Cookie Verification** | **Handled Safely** | Raw `HttpClient` probes (such as `curl` or desktop startup checks) may be challenged or closed by InfinityFree anti-bot verification (`schannel: server closed abruptly`). The desktop app treats non-TLS probe failures as advisory only and lets **WebView2** load `https://ndnakumcollege.rf.gd/admin/login.php` directly, executing legitimate browser JavaScript/cookies without bypassing security. An **Open in Browser** fallback is also provided on the Connection Error screen. |
| **SSL / TLS Certificate** | **Pending Activation Check** | InfinityFree dashboard hosts an **SSL Certificates** tab. Verify a trusted SSL certificate is issued and installed for `ndnakumcollege.rf.gd` before rolling out the desktop app — the desktop app strictly validates TLS and never bypasses invalid certificates. |
| **DNS Propagation** | **Pending** | Per InfinityFree dashboard notice, new domains can take up to 72 hours for full global DNS propagation. |

## 2. Files Excluded From InfinityFree Deployment

- `.git/`, `.github/`, `backups/`, `desktop-app/`, `ai-service/`, `tests/`, `Release/`, `docs/`, `scripts/`, `tools/`, `deployment/`, `node_modules/`
- `.env`, `.env.*`
- `storage/*.json`, `storage/*.lock`, `storage/logs/*.log` (runtime data preserved on server)
- `uploads/syllabus/*`, `uploads/activities/*` (uploaded files preserved on server)
- Unused raw files: `assets/images/campus/Collage Building Elivation Photo_page-0001.jpg.jpeg` and `assets/BCA    Major1   Office automation    sem - 1     2023-24.pdf`

## 3. Verified Package Stats

- **Archive:** `desktop-app/dist/ND-Nakum-Server-Deployment-Package.zip`
- **Entries:** `208` (`205` files + empty upload directory stubs)
- **Compressed Size:** `5.61 MB`
- **Largest Single File:** `0.74 MB` (well below InfinityFree's `10 MB` limit)
