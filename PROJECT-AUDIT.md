# N.D. Nakum Institute of Nursing & B.C.A. — Complete Project Audit (`PROJECT-AUDIT.md`)

**Audit Date:** 2026-12-30  
**Local Project Directory:** `C:\xampp\htdocs\ND.NAKUM.clg\`  
**Local Base URL:** `http://localhost:8080/ND.NAKUM.clg/`  
**New Production Domain:** `https://ndnakuminstitute.ct.ws/`  
**New Remote Document Root:** `/ndnakuminstitute.ct.ws/htdocs/`  
**InfinityFree Account:** `if0_43801930`  
**Old Production Domain (Untouched):** `https://ndnakumcollege.rf.gd/`

---

## 1. Existing Runtime Environment & Architecture

| Component | Verified Value |
| --- | --- |
| PHP Version | `8.1.25` (CLI, x64 ZTS, `C:\xampp\php\php.exe`) |
| Enabled PHP Extensions | `curl` (with `ftps` / `CURLUSESSL_ALL`), `ftp`, `openssl`, `fileinfo`, `mbstring`, `json`, `gd`, `zip`, `exif` |
| Node.js / npm | `v24.14.0` / `11.11.0` |
| Primary Storage Engine | **100% Database-Free Locked Atomic JSON** (`storage/*.json` + `data/*.json`) |
| MySQL Status | Not used by active PHP application. Additive non-destructive MySQL migrations supplied at `database/migrations/DATABASE-MIGRATION.sql`. |
| Frontend Libraries | Lenis, GSAP + ScrollTrigger/Flip/Observer, Three.js, Barba.js, Swiper.js, VanillaTilt, GLightbox |
| Public Form Integration | Dual-mode WhatsApp Click-to-Chat (`+91 9512688910`) + optional Cloud API (`api/send-admission-inquiry.php`) |

---

## 2. Discovered Public PHP Pages (23 Total)

| Page | Module Source of Truth | Dynamic / Static |
| --- | --- | --- |
| `index.php` | `data/college-info.json`, `storage/activities.json`, `data/notices.json`, `storage/settings.json` | Hybrid |
| `about.php` | `data/college-info.json`, `data/departments.json` | Static JSON |
| `vision-mission.php` | `data/leadership-faculty.json` | Static JSON |
| `management.php` | `data/leadership-faculty.json` | Static JSON |
| `principal.php` | `storage/principal.json` (+ fallback `data/leadership-faculty.json`) | **Dynamic** |
| `academics.php` | `data/departments.json`, `data/institutions.json` | Static JSON |
| `bca.php` | `data/bca.json`, `data/bca/manifest.json`, `data/releases/v<N>/bca.json`, `storage/syllabus.json` | **Dynamic** |
| `nursing.php` | `data/nursing/*.php`, `storage/activities.json` | **Dynamic** |
| `anm.php`, `gnm.php`, `pb-bsc-nursing.php`, `bsc-nursing.php`, `msc-nursing.php` | `data/nursing/*.php`, `data/releases/v<N>/nursing.json`, `storage/syllabus.json` | **Dynamic** |
| `faculty.php` | `data/releases/v<N>/faculty.json`, `storage/faculty.json` (privacy-sanitized) | **Dynamic** |
| `faculty-details.php` | `data/releases/v<N>/faculty.json`, `storage/faculty.json` (privacy-sanitized) | **Dynamic** |
| `events.php` | `data/events.json`, `data/releases/v<N>/activities.json`, `storage/activities.json` | **Dynamic** |
| `student-activities.php` | `data/events.json`, `data/releases/v<N>/activities.json`, `storage/activities.json` | **Dynamic** |
| `achievements.php` | `data/achievements.json` | Static JSON |
| `gallery.php` | `data/releases/v<N>/activities.json`, `storage/activities.json` | **Dynamic** |
| `notices.php` | `data/releases/v<N>/notices.json`, `data/notices.json` | **Dynamic** |
| `403.php`, `404.php`, `500.php` | Static error templates | Static |

**Public API Endpoints:**
- `api/media.php` — controlled PDF/image delivery with traversal protection, draft blocking, and immutable hash caching.
- `api/send-admission-inquiry.php` — CSRF + honeypot + rate-limited WhatsApp Cloud API inquiry handler.

---

## 3. Admin Module-to-Public-Page Synchronization Mapping

| Admin Module | Admin Handler(s) | Local Storage | Export Module | Target Public Page(s) |
| --- | --- | --- | --- | --- |
| BCA Syllabus | `admin/actions/syllabus-actions.php` | `storage/syllabus.json` + `uploads/syllabus/bca/` | `bca` | `bca.php` |
| Nursing Syllabus | `admin/actions/syllabus-actions.php` | `storage/syllabus.json` + `uploads/syllabus/nursing/` | `nursing` | `anm.php`, `gnm.php`, `pb-bsc-nursing.php`, `bsc-nursing.php`, `msc-nursing.php` |
| Faculty Directory | `admin/actions/faculty-*.php` | `storage/faculty.json` + `uploads/faculty/` | `faculty` | `faculty.php`, `faculty-details.php` |
| Principal's Desk | `admin/actions/principal-actions.php` | `storage/principal.json` + `uploads/principal/` | `principal` | `principal.php` |
| Activities & Gallery | `admin/actions/activity-actions.php` | `storage/activities.json` + `uploads/activities/` | `activities` | `index.php`, `gallery.php`, `events.php`, `student-activities.php`, `nursing.php` |
| Public Notices | `data/notices.json` (static seed / future CRUD) | `data/notices.json` | `notices` | `notices.php`, `index.php` |
| Home & Fees | `data/college-info.json`, `data/course-fees.json` | `data/*.json` + `storage/settings.json` | `home` | `index.php`, `about.php`, `bca.php`, `nursing.php` |
| Settings | `admin/actions/settings-actions.php` | `storage/settings.json` | `settings` | Global public header/footer metadata |

**Explicitly Excluded Private Data:** `storage/admin.json`, `storage/audit_logs.json`, `storage/rate_limits.json`, `storage/trusted_devices.json`, `storage/password_resets.json`, faculty mobile numbers / CGPA / Nursing registration numbers, draft/inactive/deleted records, `.env*`, `sync.env`, backups, logs.

---

## 4. Root Causes & Gaps Found

1. **Old Domain / Placeholder URLs:**
   - `includes/env.php` and `admin/includes/auth.php` referenced `ndnakumcollege.rf.gd` instead of `ndnakuminstitute.ct.ws`.
   - `data/college-info.json`, `sitemap.xml`, and `robots.txt` contained `https://www.ndnakumcollege.example/`.
2. **Incomplete Multi-Module Sync:**
   - Only BCA syllabus CRUD was hooked to sync; Nursing syllabus, Faculty, Principal's Desk, Activities/Gallery, and Settings changes were not queued for publication.
3. **Missing Real-Time Push Layer:**
   - No Cloudflare Worker + Durable Object WebSocket server (`realtime/`), no HMAC-SHA256 signed webhook client, and no browser WebSocket + polling fallback orchestrator existed.
4. **Missing Unified Public Build / Deploy / Rollback Pipeline:**
   - No `deployment/build-public.php`, `deployment/deploy.php`, `deployment/verify.php`, `deployment/rollback.php`, or `deployment/deployment-allowlist.php` existed to package public-only files for `/ndnakuminstitute.ct.ws/htdocs/`.
5. **Windows PHP ACL Quirks:**
   - Earlier testing uncovered that `is_readable()` / `is_writable()` on Windows NTFS can falsely return `false`; fixed by using `@is_file()` and probe-write checks.

---

## 5. InfinityFree Hosting Compatibility Findings

| Constraint | Impact | Solution Implemented |
| --- | --- | --- |
| No persistent Node.js/WebSocket server | Cannot host WS on InfinityFree | External Cloudflare Worker + Durable Object (`realtime/`, WebSocket Hibernation API, free-tier compatible) |
| Anti-bot JS/cookie challenge | Automated HTTP requests may get HTML instead of JSON | Publish via Explicit FTPS (`AUTH TLS`); honest `"Published. Live browser verification pending."` status; browser JS detects HTML/invalid JSON cleanly |
| 10 MB single-file limit | Oversized PDFs/photos rejected | Pre-flight validator (`sync/validator.php`) & build scanner block files > 10 MB; unused >10 MB raw assets excluded |
| No remote MySQL / SSH | Cannot run remote SQL or daemons | Local PHP CLI worker (`sync/worker.php`) + versioned static JSON releases in `data/releases/v<N>/` |
| Shared `open_basedir` | Checking outside `/htdocs/` emits warnings | `@is_file()` used in `includes/env.php` |
| Old site safety | Must not modify `ndnakumcollege.rf.gd` | All new config, FTPS root guard, sitemap, canonicals & deploy scripts target `ndnakuminstitute.ct.ws` only |

---

## 6. Required Modifications (Implemented Next)

1. Domain & environment helpers targeting `https://ndnakuminstitute.ct.ws/` (`includes/env.php`, `includes/environment.php`, `includes/url-helper.php`, `sitemap.xml`, `robots.txt`, `data/college-info.json`).
2. Unified multi-module transactional outbox + modular public exporters + Explicit FTPS publisher + signed HMAC-SHA256 webhook client (`sync/`, `sync/modules/`, `database/migrations/DATABASE-MIGRATION.sql`).
3. Admin CRUD hooks for BCA, Nursing, Faculty, Principal's Desk, Activities/Gallery, and Settings.
4. Cloudflare Worker + Durable Object WebSocket & Webhook service (`realtime/`) with automated Node tests.
5. Browser `live-sync.js`, `websocket-client.js`, `sync-fallback.js`, `content-refresh.js` preserving GSAP/Lenis/Barba/Swiper/GLightbox & form inputs.
6. Public build/deploy/verify/rollback pipeline (`deployment/`) generating secret-free ZIP for `/ndnakuminstitute.ct.ws/htdocs/`.
7. Full **Live Website Sync** dashboard panel inside `admin/dashboard.php` + updated Windows Task Scheduler & service scripts (`scripts/`).
8. Complete documentation suite in `docs/sync/` + honest 50-test report.
