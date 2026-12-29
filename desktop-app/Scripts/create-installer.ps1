$ErrorActionPreference = 'Stop'
$desktopRoot = Split-Path -Parent $PSScriptRoot
$issPath = Join-Path $desktopRoot "Installer\Setup.iss"
$publishExe = Join-Path $desktopRoot "dist\publish\NakumCampusAdmin.exe"

if (-not (Test-Path $publishExe)) {
    throw "Missing published executable at $publishExe. Run publish.ps1 first."
}

$iscc = @("C:\Program Files (x86)\Inno Setup 6\ISCC.exe", "C:\Program Files\Inno Setup 6\ISCC.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $iscc -and (Get-Command iscc -ErrorAction SilentlyContinue)) {
    $iscc = (Get-Command iscc).Source
}

if (-not $iscc) {
    Write-Host "[BLOCKED] Inno Setup 6 (ISCC.exe) is not installed on this computer." -ForegroundColor Yellow
    Write-Host "Install it with: winget install JRSoftware.InnoSetup" -ForegroundColor Yellow
    Write-Host "Then re-run: powershell -ExecutionPolicy Bypass -File desktop-app\Scripts\create-installer.ps1" -ForegroundColor Yellow
    exit 2
}

Write-Host "=== Compiling Inno Setup Installer ===" -ForegroundColor Cyan
& $iscc $issPath
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

$setupExe = Join-Path $desktopRoot "dist\NakumCampusAdmin-Setup.exe"
if (-not (Test-Path $setupExe)) {
    throw "Inno Setup finished but $setupExe was not produced."
}
Write-Host "[OK] Installer created: $setupExe" -ForegroundColor Green
