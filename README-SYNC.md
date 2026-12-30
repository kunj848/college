# BCA Repository Automatic Synchronization — Setup & Operations Guide

> **Institution:** N.D. Nakum Institute of Nursing & B.C.A.  
> **Local Admin Repository:** `http://localhost:8080/ND.NAKUM.clg/admin/bca-repository.php`  
> **Production Live Page:** `https://ndnakumcollege.rf.gd/bca.php`  
> **Hosting Provider:** InfinityFree (`if0_43801930`)  
> **Architecture:** 100% Database-Free Locked Atomic JSON + Versioned Public Snapshots + Explicit FTPS

---

## 1. Architecture Overview

```text
LOCAL ADMIN PANEL (admin/bca-repository.php & admin/bca-syllabus.php)
        |
LOCAL ATOMIC JSON STORE (storage/syllabus.json & uploads/syllabus/bca/)
        |
TRANSACTIONAL SYNC QUEUE (storage/sync_queue.json & storage/sync_history.json)
        |
LOCAL PHP CLI WORKER (sync/sync-worker.php) — unlocked background + 1-min Task Scheduler
        |
SECURE EXPLICIT FTPS (cURL AUTH TLS, port 21, passive mode, strict cert verification)
        |
PRODUCTION PUBLIC FILES (/htdocs/data/bca/manifest.json + repository-v<N>.json + PDFs)
        |
LIVE BCA PAGE (https://ndnakumcollege.rf.gd/bca.php + repository-refresh.js 30s polling)
```

Because production reads **only** from its own uploaded `data/bca/` JSON snapshots and `uploads/syllabus/bca/` PDFs, **the live website keeps working even when your localhost PC is switched off**.

---

## 2. Quick Setup (InfinityFree Credentials — Masked & Outside Webroot)

Never paste your FTP password into chat, source code, or Git.

1. Run the interactive setup script in PowerShell:
   ```powershell
   powershell -ExecutionPolicy Bypass -File "C:\xampp\htdocs\ND.NAKUM.clg\scripts\configure-sync-secrets.ps1"
   ```
2. Enter your InfinityFree FTP details when prompted (password input is masked):
   - **Host:** `ftpupload.net`
   - **Port:** `21`
   - **Username:** `if0_43801930`
   - **Remote Root:** `/htdocs`
   - **Public URL:** `https://ndnakumcollege.rf.gd`
   - **Mode:** `ftps` *(Explicit FTP over TLS with strict certificate validation)*
3. Credentials are stored outside the public webroot at `C:\xampp\htdocs\ndnakum-secrets\sync.env` with restricted NTFS ACLs.

---

## 3. Install Background Retry Scheduler (Windows Task Scheduler)

Installs a limited-privilege task running `C:\xampp\php\php.exe -f C:\xampp\htdocs\ND.NAKUM.clg\sync\sync-worker.php` every minute and at logon (zero credentials in command arguments):

```powershell
powershell -ExecutionPolicy Bypass -File "C:\xampp\htdocs\ND.NAKUM.clg\scripts\install-sync-task.ps1"
```

To remove the task:

```powershell
powershell -ExecutionPolicy Bypass -File "C:\xampp\htdocs\ND.NAKUM.clg\scripts\remove-sync-task.ps1"
```

---

## 4. Production Files to Deploy (One-Time Code Deployment)

Deploy only the production-compatible public files to InfinityFree `/htdocs/`:

- `includes/bca/curriculum.php`
- `includes/repository-reader.php`
- `includes/repository-renderer.php`
- `includes/scripts.php`
- `assets/js/repository-refresh.js`
- `api/media.php`
- `.htaccess`
- `data/bca/.htaccess`

**Never upload to InfinityFree:** `sync/`, `database/`, `scripts/`, `admin/sync-status.php`, `admin/sync-dashboard.php`, `storage/*.json`, `ndnakum-secrets/`, or `.env.sync`.

---

## 5. Initial Data Migration

1. Open `http://localhost:8080/ND.NAKUM.clg/admin/sync-dashboard.php`.
2. Click **Test Connection** to confirm Explicit FTPS + TLS certificate validation + `/htdocs` access.
3. Click **Preview Initial Migration** to inspect local vs. remote versions and check for any production-only PDFs (nothing is overwritten).
4. Click **Full Repository Sync** to upload all published BCA PDFs, versioned JSON, and atomically publish `manifest.json`.
5. Click **Open Live BCA Page** to verify rendering on `https://ndnakumcollege.rf.gd/bca.php`.

---

## 6. InfinityFree Hosting Notes & Honest Verification

- **Per-File Size Limit:** InfinityFree enforces a **10 MB** per-file limit. `sync/sync-validator.php` blocks any PDF > 10 MB before transfer and reports a clear error.
- **Anti-Bot Challenge:** Automated cURL HTTP requests to `https://ndnakumcollege.rf.gd/data/bca/manifest.json` may receive an HTML JS-cookie challenge page instead of JSON. When this occurs, the sync panel truthfully reports:  
  **"Published files uploaded. Live verification pending (hosting browser verification active)."**  
  Always open the live URL in a real browser to confirm visual rendering when this note appears.
- **Database Note:** This application uses locked atomic JSON files in `storage/`, not MySQL. An optional non-destructive MySQL companion schema is provided at `database/migrations/create-sync-tables.sql`.

---

## 7. Backup & Rollback

- Before making any sync test changes, `scripts/test-sync.php` saves backups inside `backups/sync-test-backup-<timestamp>/`.
- Both local `data/bca/` and remote `/htdocs/data/bca/` retain the newest **5** `repository-v<N>.json` snapshots.
- To roll back locally or remotely, point `manifest.json`'s `repository_file` field to the previous `repository-v<N>.json` snapshot and set matching `version` and `content_hash`.

---

## 8. Running Local Verification Tests

```powershell
C:\xampp\php\php.exe scripts\verify-ci.php
C:\xampp\php\php.exe scripts\test-sync.php
```

`scripts/test-sync.php` runs completely against an isolated temp staging directory and automatically restores original `storage/*.json` and `data/bca/*.json` files afterward.

---

## 9. Troubleshooting

| Symptom | Likely Cause | Fix |
| --- | --- | --- |
| Status **Grey / Disabled** | `SYNC_ENABLED=false` or missing `sync.env` | Run `scripts\configure-sync-secrets.ps1` |
| **Authentication failed** | Incorrect FTP username or password | Re-run `scripts\configure-sync-secrets.ps1` with credentials from InfinityFree Control Panel |
| **TLS certificate validation failed** | CA bundle or FTPS host mismatch | Verify `ftpupload.net` and `C:\xampp\apache\bin\curl-ca-bundle.crt` |
| **Exceeds 10 MB limit** | PDF larger than InfinityFree cap | Compress PDF under 10 MB and re-upload |
| **Offline / Queued** | No internet or InfinityFree temporarily down | Do nothing — changes are saved locally and retried automatically every minute |
| **Uploaded (Unverified)** | InfinityFree anti-bot challenge blocked PHP cURL probe | Open `https://ndnakumcollege.rf.gd/bca.php` in Chrome/Edge to verify live display |
