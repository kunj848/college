$ErrorActionPreference = 'Stop'
$desktopRoot = Split-Path -Parent $PSScriptRoot
dotnet restore "$desktopRoot\NakumCampusAdmin.sln"
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
Write-Host "[OK] Dependencies restored." -ForegroundColor Green
