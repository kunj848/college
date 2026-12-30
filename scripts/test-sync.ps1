[CmdletBinding()]
param([string]$PhpPath = 'C:\xampp\php\php.exe')
$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot

Write-Host "1/4 Running CI verification..." -ForegroundColor Cyan
& $PhpPath (Join-Path $Root 'scripts\verify-ci.php')
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host "2/4 Running Cloudflare Realtime Worker security tests..." -ForegroundColor Cyan
node --test (Join-Path $Root 'realtime\tests\realtime.test.mjs')
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host "3/4 Running isolated staging sync test suite..." -ForegroundColor Cyan
& $PhpPath (Join-Path $Root 'scripts\test-sync.php')
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host "4/4 Building public production deployment ZIP (no secrets)..." -ForegroundColor Cyan
& $PhpPath (Join-Path $Root 'deployment\build-public.php')
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host "ALL AUTOMATED CHECKS PASSED." -ForegroundColor Green
