# Git & Private GitHub Repository Setup (Windows 11)

## 1. Existing Repository State
- Git is already initialized in `ND.NAKUM.clg/` with remote `origin` preserved.
- `.gitignore` excludes `.env`, `.env.*`, `storage/*.json`, `storage/*.lock`, `storage/logs/*.log`, `uploads/syllabus/*`, `uploads/activities/*`, `backups/`, `*.log`, `*.bak`, and OS/editor files while preserving `.htaccess`, `.gitkeep`, CSS/JS/images/models, and `.env.example`.

## 2. Verify Clean Staging Before Any Push
Run in PowerShell or Git Bash inside `C:\xampp\htdocs\ND.NAKUM.clg`:
```bash
git status
```
Confirm `.env`, `storage/*.json`, `uploads/syllabus/*.pdf`, `uploads/activities/*`, and `backups/` do **not** appear in untracked/staged files.

## 3. Connect or Push to Private GitHub Repository (`ND-Nakum-College`)
1. On GitHub, create a **Private** repository (e.g. `ND-Nakum-College`) without initializing a duplicate README.
2. When authorized to push changes:
   ```bash
   git add .
   git commit -m "Prepare production readiness, course engine, security & CI/CD"
   git branch -M main
   git push -u origin main
   ```
