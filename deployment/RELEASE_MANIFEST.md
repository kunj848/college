# Release Manifest — Source-Managed vs Server-Managed Files

This manifest defines what automated GitHub Actions deployments (`website-deploy.yml` & `rollback.yml`) **may update** on InfinityFree (`/htdocs/`) versus what **must never be overwritten or deleted**.

## 1. Source-Managed Files (Safe to Deploy / Rollback)

| Path | Description |
| --- | --- |
| `*.php` (root) | Public college website pages & `403.php`, `404.php`, `500.php` |
| `.htaccess`, `robots.txt`, `sitemap.xml` | Apache rules, headers, SEO metadata |
| `admin/` | Admin portal PHP, CSS, JS, icons, PWA manifest & service worker |
| `api/` | `send-admission-inquiry.php`, `media.php`, `admin-sync.php`, `syllabus-extract.php` |
| `includes/` | Shared PHP templates, auth/RBAC, course config, storage & upload helpers |
| `data/` | Static institutional JSON/PHP catalogs (college info, fees, nursing courses) |
| `assets/` | Compiled CSS, JS, logo, campus images, 3D `.glb` models, static sample PDFs |
| `storage/.htaccess`, `storage/index.php`, `storage/logs/.htaccess`, `storage/logs/index.php`, `uploads/.htaccess`, `uploads/index.php` | Directory access protection guards only |

> Oversized/duplicate unused local files excluded from deployment (InfinityFree 10 MB limit):
> - `assets/images/campus/Collage Building Elivation Photo_page-0001.jpg.jpeg` (23.14 MB)
> - `assets/BCA    Major1   Office automation    sem - 1     2023-24.pdf`

## 2. Server-Managed Runtime Data (NEVER Overwritten or Deleted)

| Path | Owner | Protection Rule |
| --- | --- | --- |
| `.env` | Server Admin | Excluded from Git, ZIP, and FTPS sync |
| `storage/admin.json` | Live Server | Account credentials & password hashes |
| `storage/syllabus.json` | Live Server | All published BCA & Nursing syllabus records |
| `storage/activities.json` | Live Server | Dynamic campus activity records |
| `storage/audit_logs.json` | Live Server | Security & action audit trail |
| `storage/rate_limits.json` | Live Server | Login rate-limit counters |
| `storage/trusted_devices.json` | Live Server | Active Remember Me token hashes |
| `storage/settings.json` | Live Server | Admin runtime settings |
| `storage/logs/*.log` | Live Server | Runtime PHP error logs |
| `uploads/syllabus/bca/*` | Live Server | Uploaded BCA syllabus PDFs |
| `uploads/syllabus/nursing/*` | Live Server | Uploaded Nursing syllabus PDFs |
| `uploads/activities/*` | Live Server | Uploaded campus activity photographs |

## 3. Desktop-Only Artifacts (NEVER Uploaded to InfinityFree)

- `desktop-app/` (C# `.NET 10` source, Inno Setup script, `dist/`, executables)
- `.github/`, `scripts/`, `tools/`, `tests/`, `docs/`, `backups/`, `ai-service/`, `Release/`
- Distributed exclusively via **GitHub Releases**: `https://github.com/kunj848/college/releases`
