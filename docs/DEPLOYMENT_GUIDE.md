# Deployment Guide — InfinityFree (`ndnakumcollege.rf.gd`) & GitHub Actions

## 1. Environments

| Environment | URL | Desktop Config |
| --- | --- | --- |
| **Development (XAMPP)** | `http://localhost:8080/ND.NAKUM.clg/admin/` | `appsettings.Development.json` |
| **Production (InfinityFree)** | `https://ndnakumcollege.rf.gd/admin/` | `appsettings.Production.json` |

## 2. Required GitHub Repository Secrets & Variables

Configure these in **GitHub → Repository → Settings → Secrets and variables → Actions** (never paste passwords into chat or source files):

### Secrets (Encrypted)
| Name | Value Source |
| --- | --- |
| `FTP_SERVER` | InfinityFree FTP Hostname (from *Control Panel → FTP Details*, e.g. `ftpupload.net`) |
| `FTP_USERNAME` | InfinityFree FTP Username (`if0_43801930`) |
| `FTP_PASSWORD` | InfinityFree FTP Password (from *Hosting Account Details*) |

### Variables
| Name | Default / Value |
| --- | --- |
| `FTP_PORT` | `21` |
| `FTP_SERVER_DIR` | `/htdocs/` *(verify exact remote document root in File Manager before first deploy)* |
| `SITE_URL` | `https://ndnakumcollege.rf.gd/` |
| `APP_ENV` | `production` |

## 3. Deploying to InfinityFree (`/htdocs/`)

### Option A — Automated GitHub Actions (Recommended)
1. Merge `feature/desktop-production-deployment` into `main` after review.
2. **Website CI** (`.github/workflows/website-ci.yml`) validates PHP 8.2, JS, JSON, secrets, and the 10 MB InfinityFree file limit, then builds the allowlisted deployment ZIP artifact.
3. **Website Deploy** (`.github/workflows/website-deploy.yml`) runs automatically on `main` CI success (or manually via *Run workflow* → type `DEPLOY`). It connects with `lftp` using **Explicit FTPS (`AUTH TLS`, port 21, certificate verification ON, passive mode)** and uploads **only allowlisted source files** without `--delete`, preserving all remote `storage/*.json`, `uploads/`, and `.env`.

### Option B — Manual First-Time Upload (Explicit FTPS / FileZilla)
1. Extract `desktop-app/dist/ND-Nakum-Server-Deployment-Package.zip` (`5.61 MB`, `205` files, max file `0.74 MB`).
2. Connect with FileZilla using **Encryption: Require explicit FTP over TLS**, port `21`, Passive mode, and validate the server certificate.
3. Upload the extracted files into `/htdocs/`.
4. Upload your initial `storage/` JSON files and `uploads/` PDFs separately only on first migration — never overwrite live data on subsequent code deploys.

## 4. SSL / HTTPS Activation Checklist

1. In the InfinityFree dashboard, open **SSL Certificates** for `ndnakumcollege.rf.gd` and issue/install a trusted SSL certificate.
2. Wait for DNS propagation (dashboard notes up to 72 hours for new domains).
3. Verify `https://ndnakumcollege.rf.gd/` and `https://ndnakumcollege.rf.gd/admin/login.php` load cleanly in Chrome/Edge with a valid padlock.
4. Uncomment the HTTPS redirect rules in `.htaccess` once HTTPS is active.
5. Change the initial `ND.NAKUM` setup password immediately after first login.

## 5. Never Upload These to InfinityFree

`desktop-app/`, `.git/`, `.github/`, `backups/`, `tests/`, `ai-service/`, `Release/`, `docs/`, `scripts/`, `tools/`, `deployment/`, `.env`, `*.exe`, `*.zip`.

## 6. Rollback Procedure

Run **Actions → Website Rollback (Preserve Runtime Data)**, provide the target commit SHA/tag, and type `ROLLBACK`. It restores only source-managed files via Explicit FTPS and never touches `storage/*.json` or `uploads/`.
