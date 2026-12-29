param([string]$Configuration = "Release")
$ErrorActionPreference = 'Stop'
$desktopRoot = Split-Path -Parent $PSScriptRoot
$repoRoot = Split-Path -Parent $desktopRoot

Write-Host "=== Running .NET Automated Tests ===" -ForegroundColor Cyan
dotnet run --project "$desktopRoot\NakumCampusAdmin.Tests\NakumCampusAdmin.Tests.csproj" -c $Configuration --no-build
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

$phpBin = if (Get-Command php -ErrorAction SilentlyContinue) { (Get-Command php).Source } elseif (Test-Path "C:\xampp\php\php.exe") { "C:\xampp\php\php.exe" } else { $null }
if ($phpBin) {
    Write-Host "=== Running PHP CI Verification ===" -ForegroundColor Cyan
    & $phpBin "$repoRoot\scripts\verify-ci.php"
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

if (Get-Command python -ErrorAction SilentlyContinue) {
    Write-Host "=== Running PHP Admin & RBAC Test Suite ===" -ForegroundColor Cyan
    python "$repoRoot\tests\run_tc001_tc080.py"
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

Write-Host "[OK] All automated tests passed." -ForegroundColor Green
