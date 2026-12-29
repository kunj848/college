# Backup & Rollback Strategy

## 1. Local Pre-Upgrade Backups (Inside Workspace Development Only)
- `backups/pre-admin-upgrade/` — Original files prior to Mini Admin upgrade.
- `backups/pre-course-engine/` — Files prior to Intelligent Course Master integration.
- `backups/pre-prod-upgrade/` — Files prior to production environment & CI/CD hardening.
*(Note: `.htaccess` blocks HTTP access to `backups/` and `.gitignore` excludes `backups/` from Git.)*

## 2. Production Backup Policy (Never Store Publicly)
Store all server archives outside public webroot (`../ndnakum-backups/`):
1. **Automated Pre-Deploy Source Snapshot:** `.github/workflows/deploy.yml` archives existing source (excluding `uploads/` & `storage/`) into `../ndnakum-backups/source_pre_TIMESTAMP.tar.gz` before each release.
2. **Runtime Data & Uploads Backup:** Schedule a weekly hosting backup or cron job archiving `storage/*.json` and `uploads/` to off-server storage.

## 3. Rollback Procedures
- **Code Rollback on Server:** Extract the latest `source_pre_TIMESTAMP.tar.gz` back into `DEPLOY_PATH` (`tar -xzf ... -C $DEPLOY_PATH`). Because `storage/` and `uploads/` are untouched, zero syllabi or photos are lost.
- **Git Rollback:** Run `git revert <bad_commit>` locally/on `main` and re-run verified deployment.
- **Data Recovery:** `includes/storage-helper.php` creates `.corrupt.TIMESTAMP.bak` snapshots before flagging malformed JSON; restore from the latest clean `storage/*.json` backup if needed.
