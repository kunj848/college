# Software Update Management — N.D. Nakum Campus Admin

Updates are cleanly separated into **Server Website Updates** and **Windows Desktop Client Updates**.

## 1. Website & Admin Panel Updates (Instant, Automatic)

Changes to PHP, CSS, JavaScript, courses, syllabus layouts, or UI pushed to GitHub `main` and deployed to InfinityFree (`https://ndnakumcollege.rf.gd/`) apply **immediately** for all staff the next time they open or refresh the desktop app (`F5`). No desktop reinstall is required for web-layer changes.

## 2. Windows Desktop Client Updates (GitHub Releases)

The desktop client (`NakumCampusAdmin.exe`) checks:

```text
https://api.github.com/repos/kunj848/college/releases/latest
```

in the background after startup (never blocking login or splash screen).

- If a newer tag (e.g., `v1.1.0`) exists on GitHub Releases, the app displays a non-blocking dialog showing:
  - **Current Version**
  - **Latest Version**
  - **Release Notes**
  - **Download Update** (opens the official HTTPS `https://github.com/kunj848/college/releases/...` page in your default browser)
  - **Remind Me Later**

## 3. Security Policy for Unsigned Updates

- The updater strictly accepts **`https://`** URLs belonging to `github.com/kunj848/college/releases` (or the configured manifest host). Any untrusted or `http://` download link is discarded (`UPD-02`, `UPD-03` tests pass).
- Because this project does not yet hold an EV/OV Authenticode code-signing certificate, the desktop client **never silently downloads or executes `.exe` installers automatically**. Users review the release page, optionally verify `SHA256SUMS.txt`, and run the installer manually.
- Running a newer `NakumCampusAdmin-Setup.exe` safely upgrades the installed binaries while preserving `Configuration\appsettings.Production.json`.

## 4. Publishing a New Desktop Release

1. Update `<Version>` in `desktop-app/NakumCampusAdmin/NakumCampusAdmin.csproj` and `"ApplicationVersion"` in `Configuration/appsettings.json`.
2. Commit and push to `main`.
3. Tag and push the release:
   ```powershell
   git tag v1.1.0
   git push origin v1.1.0
   ```
4. GitHub Actions workflow `.github/workflows/desktop-release.yml` automatically builds, tests, publishes self-contained `win-x64`, compiles `NakumCampusAdmin-Setup.exe` with Inno Setup 6, generates `SHA256SUMS.txt` and `Release-Notes.md`, and publishes the release to `https://github.com/kunj848/college/releases`.
