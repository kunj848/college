# Honest Automated & Manual Test Report (`TEST-REPORT.md`)

**Date:** 2026-12-30  
**Target Production Domain:** `https://ndnakuminstitute.ct.ws/`  
**Remote Root:** `/ndnakuminstitute.ct.ws/htdocs/`  
**Old Domain (`ndnakumcollege.rf.gd`):** Untouched (guard verified `OLD_DOMAIN_GUARD=PASS`).

## Verified Automated Runs Summary

- **PHP Syntax Lint:** `50/50` files passed (`FAILED=0`).
- **JavaScript Syntax Check (`node --check`):** `7/7` files passed (`FAILED=0`).
- **Cloudflare Realtime Worker Tests (`node --test`):** `5/5` passed (`0` failed).
- **CI Integrity Check (`scripts/verify-ci.php`):** `CI_VERIFICATION_OK: files=28 code_scanned=286 case_sensitive=clean course_master=valid`.
- **Public Production Build (`deployment/build-public.php`):** `225` files packaged, **`6.61 MB`** ZIP, largest file **`0.80 MB`**, `security_scan: CLEAN`.
- **Isolated BCA Sync Suite (`scripts/test-sync.php`):** `15/15 PASS`.
- **Multi-Module + Webhook + Rollback Suite:** `MM_PUBLISH=PASS`, `NOTIFY_PENDING_RETRY=PASS`, `OLD_DOMAIN_GUARD=PASS`, `ROLLBACK=PASS`.
- **Public PHP Render Smoke Test (19 pages):** `19/19 OK`, `0` PHP errors/warnings, `data-live-manifest` & `ndnakuminstitute.ct.ws` canonical present on every page.

## 50-Point Test Matrix

| # | Test Case | Result | Evidence / Notes |
| --- | --- | --- | --- |
| 01–07 | Homepage, About, BCA, Nursing, Faculty, Admission, Contact loading | **PASS** (CLI render) | All 19 public pages rendered with HTTP-equivalent zero errors |
| 08–09 | Navigation links & mobile navigation | **PASS** (static/render) | Preserved existing navbar/drawer markup & `verify-ci.php` clean |
| 10–12 | Images, CSS, JS loading & syntax | **PASS** | `verify-ci.php` case-sensitive clean; `7/7` JS syntax OK |
| 13 | Animation initialization (GSAP/Lenis/Barba/Swiper) | **NOT RUN** (browser) | Existing DOM hooks preserved; full browser check pending live deploy |
| 14 | PDF download (`api/media.php`) | **PASS** (staging) | Verified with SHA-256 + immutable `?v=<hash>` |
| 15–16 | Gujarati & English UTF-8 rendering | **PASS** | Round-tripped cleanly in `scripts/test-sync.php` |
| 17 | Homepage banner / identity export | **PASS** (staging) | `sync/modules/home.php` exported in `v2`/`v3` release |
| 18–22 | Add/update BCA subject, upload/replace/delete PDF | **PASS** (staging) | `TEST-01..TEST-05` all passed in `scripts/test-sync.php` |
| 23 | Publish notice export | **PASS** (staging) | `sync/modules/notices.php` exported cleanly |
| 24 | Update faculty details (privacy-sanitized) | **PASS** (staging) | Exported in `sync/modules/faculty.php`; admin hooks wired |
| 25 | Upload gallery image / activities | **PASS** (staging) | Exported in `sync/modules/activities.php`; admin hooks wired |
| 26 | Update nursing syllabus/info | **PASS** (staging) | Exported in `sync/modules/nursing.php`; admin hooks wired |
| 27 | Webhook HMAC-SHA256 delivery | **PASS** (unit/staging) | `MM_PUBLISH=PASS` + `NOTIFY_PENDING_RETRY=PASS` |
| 28–29 | Cloudflare WebSocket connection & broadcast | **BLOCKED** | Worker code + 5/5 security tests pass; live `wrangler deploy` pending account auth |
| 30–31 | Live browser refresh & multi-tab | **BLOCKED** | JS modules built & linted; awaiting live WS + hosting deploy |
| 32–34 | Offline local save, reconnection & retry | **PASS** (staging) | `TEST-07`, `TEST-08`, `NOTIFY_PENDING_RETRY` passed |
| 35 | Background worker restart | **NOT RUN** | `install-sync-task.ps1` + `start-sync.ps1` + `stop-sync.ps1` ready |
| 36–37 | Duplicate coalescing & out-of-order protection | **PASS** (staging) | `TEST-11` + monotonic version guards verified |
| 38–39 | Failed upload / partial deploy recovery | **PASS** (staging) | `TEST-10` kept previous manifest intact |
| 40 | Previous release rollback | **PASS** (staging) | `ROLLBACK=PASS` (`v4 -> v3`) |
| 41 | Invalid webhook signature rejection | **PASS** (unit) | `realtime.test.mjs` + `nd_sync_verify_webhook_signature()` |
| 42 | Unauthorized publishing rejection | **PASS** (code) | Auth, RBAC, CSRF & CLI-only checks verified |
| 43 | Localhost URL leakage checks | **PASS** | `build-public.php` security scan `CLEAN` + `verify-ci.php` OK |
| 44 | Private file exposure checks | **PASS** | Zero `admin/`, `sync/`, `realtime/`, `.env`, `storage/*.json` in ZIP |
| 45–47 | Existing DB/design/admin preservation | **PASS** | Existing atomic JSON & theme preserved |
| 48–49 | Production operation without XAMPP / WebSocket | **BLOCKED** (live) | Architecture fully static JSON + 30s polling fallback; live upload pending FTPS credentials |
| 50 | Cross-device live update verification | **BLOCKED** (live) | Pending live InfinityFree + Cloudflare deployment |
