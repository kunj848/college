# Rollback Guide (`data/releases/v<N>/`)

Both local and remote releases keep the newest **5** versioned snapshots under `data/releases/v<N>/` (and `data/bca/repository-v<N>.json`).

## Option 1 — From Admin Dashboard
Open `admin/dashboard.php` → **Live Website Sync** → click **Restore Previous Release**.

## Option 2 — From CLI
```powershell
# Restore immediately previous version
C:\xampp\php\php.exe deployment\rollback.php

# Restore a specific version (e.g. v3)
C:\xampp\php\php.exe deployment\rollback.php --version=3
```

*(Note: Never use `rollback.php` on the old `ndnakumcollege.rf.gd` domain; the target root guard enforces `ndnakuminstitute.ct.ws`.)*
