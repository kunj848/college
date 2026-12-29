$ErrorActionPreference = 'Stop'
Write-Host "=== N.D. Nakum Campus Admin — Prerequisite Check ===" -ForegroundColor Cyan

$ok = $true

if (Get-Command dotnet -ErrorAction SilentlyContinue) {
    $sdks = dotnet --list-sdks
    Write-Host "[OK] .NET SDK(s) found:" -ForegroundColor Green
    $sdks | ForEach-Object { Write-Host "     $_" }
} else {
    Write-Host "[MISSING] .NET 10 SDK is not installed." -ForegroundColor Red
    $ok = $false
}

$phpBin = if (Get-Command php -ErrorAction SilentlyContinue) { (Get-Command php).Source } elseif (Test-Path "C:\xampp\php\php.exe") { "C:\xampp\php\php.exe" } else { $null }
if ($phpBin) {
    Write-Host "[OK] PHP CLI found: $phpBin" -ForegroundColor Green
} else {
    Write-Host "[WARN] PHP CLI not found in PATH." -ForegroundColor Yellow
}

$wv2 = (Get-ItemProperty "HKLM:\SOFTWARE\WOW6432Node\Microsoft\EdgeUpdate\Clients\{F3017226-FE2A-4295-8BDF-00C3A9A7E4C5}" -ErrorAction SilentlyContinue).pv
if (-not $wv2) {
    $wv2 = (Get-ItemProperty "HKCU:\SOFTWARE\Microsoft\EdgeUpdate\Clients\{F3017226-FE2A-4295-8BDF-00C3A9A7E4C5}" -ErrorAction SilentlyContinue).pv
}
if ($wv2) {
    Write-Host "[OK] WebView2 Evergreen Runtime: $wv2" -ForegroundColor Green
} else {
    Write-Host "[WARN] WebView2 Runtime not detected in registry." -ForegroundColor Yellow
}

$iscc = @("C:\Program Files (x86)\Inno Setup 6\ISCC.exe", "C:\Program Files\Inno Setup 6\ISCC.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $iscc -and (Get-Command iscc -ErrorAction SilentlyContinue)) {
    $iscc = (Get-Command iscc).Source
}
if ($iscc) {
    Write-Host "[OK] Inno Setup Compiler found: $iscc" -ForegroundColor Green
} else {
    Write-Host "[MISSING] Inno Setup 6 (ISCC.exe) not installed. Install via: winget install JRSoftware.InnoSetup" -ForegroundColor Yellow
}

if (-not $ok) { exit 1 }
