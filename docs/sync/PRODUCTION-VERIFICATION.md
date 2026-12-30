# Production Verification Status (`PRODUCTION-VERIFICATION.md`)

**Date:** 2026-12-30  
**Target Production Domain:** `https://ndnakuminstitute.ct.ws/`  
**Expected Remote Root:** `/ndnakuminstitute.ct.ws/htdocs/`  
**Old Production Website (`https://ndnakumcollege.rf.gd/`):** Untouched.

## Current Status: **READY TO DEPLOY — BLOCKED ON CREDENTIALS / ACCOUNT AUTH**

| Layer | Status | Details |
| --- | --- | --- |
| Clean Public Build ZIP | **READY** | `backups/deploy-builds/ndnakuminstitute-public-latest.zip` (`225` files, `6.61 MB`, max `0.80 MB`, security scan `CLEAN`) |
| Dry-Run FTPS Target Check | **READY** | `deployment/deploy.php --dry-run` verified target `/ndnakuminstitute.ct.ws/htdocs` |
| Live InfinityFree FTPS Upload | **BLOCKED** | `..\ndnakum-secrets\sync.env` not yet configured on this PC (run `scripts\configure-sync-secrets.ps1` with masked password) |
| Cloudflare Worker Deploy (`realtime/`) | **BLOCKED** | Requires `cd realtime; npm install; npx wrangler login; npx wrangler secret put WEBHOOK_SECRET; npm run deploy` |
| Live Browser Check on `ndnakuminstitute.ct.ws` | **NOT RUN** | Run after initial FTPS upload completes |

## Exact Actions Required to Go Live
1. Run `powershell -ExecutionPolicy Bypass -File scripts\configure-sync-secrets.ps1` (masked password entry — never paste passwords into chat).
2. *(Optional for instant push; polling fallback works immediately)* Deploy `realtime/` via Wrangler per `docs/sync/CLOUDFLARE-SETUP.md`.
3. Run `C:\xampp\php\php.exe deployment\deploy.php` to publish the 225 public files into `/ndnakuminstitute.ct.ws/htdocs/`.
4. Run `powershell -ExecutionPolicy Bypass -File scripts\install-sync-task.ps1` to enable automatic background sync every minute.
5. Run `C:\xampp\php\php.exe deployment\verify.php` and open `https://ndnakuminstitute.ct.ws/` & `https://ndnakuminstitute.ct.ws/bca.php` in a real browser.
