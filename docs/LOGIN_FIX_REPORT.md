# Login Fix & Authentication Upgrade Report

## Root Cause of Screenshot Error
When inspecting the live login screenshot (`ND.NAKUM` showing `Invalid username or password. Credentials are case-sensitive.`), two issues were confirmed:
1. **Password Case Mismatch:** The hashed password stored in `storage/admin.json` matched lowercase **`nd nakum`** (`password_verify('nd nakum', $hash) === true`) rather than mixed-case `ND Nakum` (`false`).
2. **Active Rate-Limit Lockout:** `storage/rate_limits.json` had accumulated **5 failed attempts** in the IP bucket (`6c70bdfc...`), blocking further login attempts until the window expired.

## Fixes Implemented
- Preserved strict `password_verify()` authentication and exact case-sensitive password handling (spaces preserved; password is never trimmed or lowercased).
- Trimmed **only** accidental outer whitespace on the submitted username (`trim($_POST['username'])`).
- Added transparent `password_needs_rehash()` upgrade on successful login.
- Cleared the stale rate-limit lockout bucket cleanly via CLI utility `scripts/admin-recover.php --unlock-rate-limits` without altering the user's password hash.
- Added **Remember Me** (`NDNAKUM_REMEMBER`, 30-day max, hashed selector:validator token rotation in `storage/trusted_devices.json`, remote device revocation).
- Updated `admin/login.php` with exact browser password-manager autofill semantics:
  - `<form autocomplete="on">`
  - Username: `id="username" name="username" autocomplete="username" autocapitalize="none" spellcheck="false"`
  - Password: `id="password" name="password" autocomplete="current-password"`
  - Zero hardcoded or pre-filled plaintext passwords in HTML, JS, CSS, or public JSON.
- Added Caps Lock warning, `-webkit-autofill` dark-glass readability rules, double-submit lock (`pageshow` reset), and a Forgot Password recovery modal.

## CLI Recovery Tool
Run on the host server via PHP CLI (blocked from web access):
```bash
php scripts/admin-recover.php --status
php scripts/admin-recover.php --unlock-rate-limits
php scripts/admin-recover.php --reset-password ND.NAKUM "YourNewStrongPassword"
```
