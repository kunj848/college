# Deployment Guide — `https://ndnakuminstitute.ct.ws/`

> **Target Document Root:** `/ndnakuminstitute.ct.ws/htdocs/`  
> **Old Website (`https://ndnakumcollege.rf.gd/`):** Untouched / Never modified.

## Step-by-Step Deployment (English + ગુજરાતી)

1. **Build the clean public package (no secrets, no admin panel, no localhost URLs):**
   ```powershell
   C:\xampp\php\php.exe deployment\build-public.php
   ```
   Output ZIP: `backups\deploy-builds\ndnakuminstitute-public-latest.zip`.
   *(ગુજરાતી: આ કમાન્ડ માત્ર પબ્લિક ફાઈલોનું સુરક્ષિત ZIP પેકેજ બનાવે છે — કોઈ પાસવર્ડ કે admin ફાઈલ અંદર જતી નથી.)*

2. **Configure secure credentials outside the webroot:**
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\configure-sync-secrets.ps1
   ```
   Enter FTPS host (`ftpupload.net`), username (`if0_43801930`), masked password, remote root (`/ndnakuminstitute.ct.ws/htdocs/`), and optional Cloudflare Webhook URL/Secret + WSS URL.

3. **Preview deployment (dry run — uploads nothing):**
   ```powershell
   C:\xampp\php\php.exe deployment\deploy.php --dry-run
   ```

4. **Upload via Explicit FTPS (`AUTH TLS`):**
   ```powershell
   C:\xampp\php\php.exe deployment\deploy.php
   ```
   *(Or manually extract `ndnakuminstitute-public-latest.zip` directly inside `/ndnakuminstitute.ct.ws/htdocs/` using FileZilla with **Require explicit FTP over TLS**.)*

5. **Verify remote manifest over FTPS:**
   ```powershell
   C:\xampp\php\php.exe deployment\verify.php
   ```
   Then open `https://ndnakuminstitute.ct.ws/` and `https://ndnakuminstitute.ct.ws/bca.php` in a real browser.
