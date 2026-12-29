# N.D. Nakum Campus Admin — Troubleshooting Guide

## 1. Connection Error Screen & Diagnostic Reference ID

If the desktop app cannot reach the central college server on startup, it displays the **Connection Error** screen with a **Diagnostic Reference ID** instead of a blank browser page.

- Check that the PC has internet or college LAN connectivity.
- Click **Retry Connection**.
- Share the Diagnostic Reference ID with the college IT administrator so they can correlate the entry in the local log file.

## 2. Inspecting Desktop Logs

Rolling diagnostic logs are stored per Windows user at:

```text
%LOCALAPPDATA%\NDNakumCampusAdmin\Logs
```

Logs never contain passwords, CSRF tokens, or session cookies.

## 3. Microsoft Edge WebView2 Runtime Missing or Damaged

- **Symptom:** App or installer reports that WebView2 Runtime is unavailable.
- **Fix:** Install or repair the free **Microsoft Edge Evergreen WebView2 Runtime** (x64) from Microsoft's official download page, or run the offline bootstrapper packaged alongside the installer (`Prerequisites\MicrosoftEdgeWebView2RuntimeInstallerX64.exe`).

## 4. TLS / SSL Certificate Errors

The desktop application **strictly validates HTTPS certificates** and never bypasses TLS errors.

- **Cause:** Expired certificate, self-signed certificate not trusted by Windows, hostname mismatch, or incorrect PC date/time.
- **Fix:** Confirm the Windows clock is accurate, verify the server's certificate chain is valid for the configured domain in `Configuration\appsettings.Production.json`, or ask IT to install the college's trusted CA certificate for LAN deployments.

## 5. Concurrent Edit Conflict (HTTP 409)

- **Cause:** Another administrator updated the same syllabus record after you opened it for editing.
- **Fix:** Do not force-overwrite. Reload the record, review the updated values, apply your changes if still needed, and save again.

## 6. Login Lockout / Rate Limit Recovery

After repeated failed sign-in attempts, the server temporarily locks the account/IP bucket. On the server, an administrator with CLI access can inspect or recover accounts safely:

```powershell
# Check account status & lockout count
php scripts/admin-recover.php --status

# Clear rate-limit lockout buckets
php scripts/admin-recover.php --unlock-rate-limits

# Reset an admin password interactively
php scripts/admin-recover.php --reset-password
```

## 7. Server Health Check (`admin/api/health.php`)

To verify backend availability from a browser or terminal:

```text
https://<your-college-domain>/admin/api/health.php
```

- HTTP `200` with JSON `"status": "ok"` confirms PHP and writable `storage/` are healthy.
- HTTP `503` indicates `storage/` is missing or not writable by the web server user — check directory permissions/ACLs (`storage/`, `storage/logs/`, `uploads/`).
