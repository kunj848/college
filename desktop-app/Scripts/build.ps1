param([string]$Configuration = "Release")
$ErrorActionPreference = 'Stop'
$desktopRoot = Split-Path -Parent $PSScriptRoot
dotnet build "$desktopRoot\NakumCampusAdmin.sln" -c $Configuration --no-restore
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
Write-Host "[OK] Solution built ($Configuration)." -ForegroundColor Green
