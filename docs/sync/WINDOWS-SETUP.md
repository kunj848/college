# Windows Background Sync Worker Setup

## Scripts (`scripts/`)
- `configure-sync-secrets.ps1` — Masked credential input stored outside webroot (`..\ndnakum-secrets\sync.env`) with locked NTFS ACLs.
- `install-sync-task.ps1` — Registers Windows Task Scheduler job `NDNakumLiveSync` (every 1 min + logon, Limited privileges, zero passwords in arguments).
- `start-sync.ps1` — Starts persistent background daemon (`sync/worker.php --daemon`, 3-second polling).
- `stop-sync.ps1` — Cleanly stops the daemon.
- `uninstall-sync-task.ps1` — Removes the scheduled task.
- `test-sync.ps1` — Runs CI verification, Cloudflare security tests, isolated staging sync tests, and builds the public ZIP.

## Quick Commands
```powershell
powershell -ExecutionPolicy Bypass -File scripts\configure-sync-secrets.ps1
powershell -ExecutionPolicy Bypass -File scripts\install-sync-task.ps1
powershell -ExecutionPolicy Bypass -File scripts\test-sync.ps1
```
