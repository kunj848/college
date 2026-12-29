# N.D. Nakum Campus Admin — User Manual

Welcome to **N.D. Nakum Campus Admin**, the centralized Windows desktop administration software for **N. D. Nakum Nursing & B.C.A. College, Bhavnagar**.

## 1. User Roles & Permissions

| Role | Access Scope |
| --- | --- |
| **Super Administrator** | Full access: Dashboard, BCA, Nursing, Reports, Users, Security, and Settings |
| **BCA Department Admin** | Dashboard, BCA Syllabus & Repository, Reports (blocked from Nursing admin pages) |
| **Nursing Department Admin** | Dashboard, Nursing Syllabus, Reports (blocked from BCA admin pages) |
| **Principal / Read-Only Viewer** | Dashboard, Reports, and read-only inspection without create/edit/delete permissions |

> Department restrictions are enforced on the server. Attempting to navigate directly to an unauthorized department URL returns an access denied response.

## 2. Launching & Signing In

1. Open **N.D. Nakum Campus Admin** from the Start Menu or Desktop shortcut.
2. The app verifies connectivity to the central college server (`admin/api/health.php`).
3. On the Sign In screen:
   - Enter your **case-sensitive Username**.
   - Enter your **Password** (for security, the password field always starts blank and autofill/password saving is disabled inside the desktop app).
   - Click **Sign In**.

## 3. Navigation & Keyboard Shortcuts

- **Sidebar:** Compact navigation containing `Dashboard`, `BCA`, `Nursing`, `Report`, and `User` (filtered by your role).
- **Theme Toggle:** Switch between Light (default), Dark, and Auto appearance from the top bar.
- **`F5` / `Ctrl+R`:** Safely reload the current page (GET reload only; prevents accidental double form submission).
- **`F11`:** Toggle fullscreen focus mode.
- **`Alt+Left` / `Alt+Right`:** Navigate back / forward within the admin console.

## 4. Managing Syllabus PDFs

1. Open **BCA** (`bca-syllabus.php` for upload/edit, `bca-repository.php` for browsing) or **Nursing** (`nursing-syllabus.php`).
2. Select the course — affiliated authority (**MKBU** or **GNC**), duration, and semester/year options populate automatically.
3. Upload a PDF syllabus file (max size enforced server-side) and review any auto-extracted fields.
4. Click **Save / Publish**. Changes immediately appear on the public college website.

## 5. Handling Concurrent Edit Alerts (HTTP 409)

If two administrators open the same syllabus record simultaneously and one saves first, the second save is safely blocked with an **HTTP 409 Conflict** warning instead of overwriting the other person's work. Refresh the record to review the latest saved version before re-applying your edits.

## 6. Downloading PDFs & Reports

- Clicking a PDF download link or exporting a CSV report from **Report** saves the file directly to your Windows **Downloads** folder.
- Download progress is shown in the desktop application status bar.

## 7. Signing Out Safely

Always click **Sign out** in the sidebar when leaving a shared office computer. Sign-out clears your active session and emits `Cache-Control: no-store` headers (plus `Clear-Site-Data` over HTTPS).
