# GitHub Actions CI/CD Configuration

## 1. Continuous Integration (`.github/workflows/ci.yml`)
- **Triggers:** Push/PR on `main` & `development`, plus `workflow_dispatch`.
- **Checks Executed:**
  1. PHP 8.2 syntax validation (`php -l`) across all non-backup `.php` files + required extension verification (`scripts/check-php.sh`).
  2. JSON syntax checks, required file check, committed secrets scan, hardcoded `localhost`/`C:\xampp` URL check, Linux case-sensitivity validation on `asset()`/`page_url()`, Course Master validation, and Node.js `node --check` syntax validation (`scripts/check-project.sh`).
  3. Hard block if any `.env` file exists in Git.

## 2. Continuous Deployment (`.github/workflows/deploy.yml`)
- **Safety State:** Disabled by default (`vars.DEPLOY_ENABLED == 'true'` and manual confirmation input `DEPLOY` required).
- **Data Protection:** Transfers only application code via `rsync` with explicit `--exclude` protections so server-side `.env`, `storage/*.json`, `storage/logs/`, and uploaded files (`uploads/syllabus/`, `uploads/activities/`) are never deleted or overwritten.

## 3. Repository Variables & Secrets (Configure Only After Purchasing Hosting)
| Kind | Name | Example / Purpose |
| :--- | :--- | :--- |
| Variable | `DEPLOY_ENABLED` | Set `true` only when ready to deploy |
| Variable | `DEPLOY_PATH` | Target webroot path (e.g. `/home/user/public_html`) |
| Variable | `PRODUCTION_URL` | Trusted HTTPS domain (`https://YOUR_COLLEGE_DOMAIN`) |
| Secret | `DEPLOY_HOST` | SSH/SFTP server hostname |
| Secret | `DEPLOY_PORT` | SSH port (commonly `22` or Hostinger `65002`) |
| Secret | `DEPLOY_USERNAME` | Hosting SSH username |
| Secret | `DEPLOY_PRIVATE_KEY` | Ed25519/RSA private key for automated deploy |
| Secret | `DEPLOY_KNOWN_HOSTS` | Output of `ssh-keyscan -p PORT HOST` |
