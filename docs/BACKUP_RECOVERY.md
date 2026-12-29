# Backup & Recovery Guide

## 1. Pre-Upgrade Checkpoints

- **Before `.NET 10` Desktop Upgrade:** `backups/pre-dotnet-desktop/` (contains the prior uncompiled Tauri `desktop-app/` source and modified PHP/config files prior to the `.NET 10` WinForms + WebView2 upgrade).
- **Before Nakum Admin Pro Upgrade:** `backups/pre-nakum-admin-pro/` (68 files covering `admin/`, `includes/`, `api/`, `.env.example`, `.htaccess`, `README.md`, and `docs/ADMIN_SYSTEM_GUIDE.md`).

> Never commit environment secrets (`.env`) or production `storage/admin.json` hashes to public Git repositories.

## 2. Automated Storage & Uploads Backup Utility

Create a SHA-256 verified ZIP archive of `storage/` and `uploads/`:

```powershell
php scripts/backup-storage.php
```

Verify archive integrity before restoring:

```powershell
php scripts/backup-storage.php --verify backups/nakum_backup_YYYYMMDD_HHMMSS.zip
```

## 3. Restoring a Backup

1. Pause administrator edits (or enable maintenance window).
2. Extract `storage/` and `uploads/` from the verified ZIP archive into the web root.
3. Verify the PHP/web-server process user has read/write permissions on `storage/`, `storage/logs/`, and `uploads/`.
4. Probe `admin/api/health.php` and confirm HTTP `200` (`"status": "ok"`).
5. Run `php scripts/admin-recover.php --status` to confirm account records and zero stale lockout buckets.

## 4. Desktop Client Rollback

If a newer desktop build introduces an issue on a department PC, reinstall the previous verified `NakumCampusAdmin-Setup.exe` (or restore the previous `publish/` folder). `Configuration\appsettings.Production.json` is preserved automatically during Inno Setup upgrades (`onlyifdoesntexist uninsneveruninstall`).
