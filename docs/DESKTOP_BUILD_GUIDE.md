# Desktop Application Build Guide (Tauri 2.0)

## Source Location
- `desktop-app/package.json`
- `desktop-app/src/` (`index.html`, `app.js`, `styles.css`)
- `desktop-app/src-tauri/` (`Cargo.toml`, `build.rs`, `tauri.conf.json`, `capabilities/default.json`, `src/main.rs`, `icons/`)
- CI workflow: `.github/workflows/desktop-build.yml`

## Important Architecture Note
The desktop wrapper connects to your hosted HTTPS **Nakum Admin Pro** URL saved locally by the user. It stores **no** credentials and contains **no** hardcoded localhost endpoints.

## Build Availability on This Host
Local native compilation (`.exe`, `.msi`, `.dmg`, `.AppImage`) is currently **BLOCKED** on this workstation because Rust (`cargo` / `rustc`) is not installed.

## Building via GitHub Actions
Push a tag matching `desktop-v*` (or trigger the workflow manually in GitHub Actions) to build installers on `windows-latest`, `macos-latest`, and `ubuntu-22.04`.
