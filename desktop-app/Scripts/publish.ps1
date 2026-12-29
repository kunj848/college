param(
    [switch]$FrameworkDependent = $false,
    [string]$Configuration = "Release"
)
$ErrorActionPreference = 'Stop'
$desktopRoot = Split-Path -Parent $PSScriptRoot
$repoRoot = Split-Path -Parent $desktopRoot
$publishOut = Join-Path $desktopRoot "dist\publish"
$serverZip = Join-Path $desktopRoot "dist\ND-Nakum-Server-Deployment-Package.zip"

New-Item -ItemType Directory -Force -Path (Join-Path $desktopRoot "dist") | Out-Null
if (Test-Path $publishOut) {
    Remove-Item -Path $publishOut -Recurse -Force
}

$scFlag = if ($FrameworkDependent) { "false" } else { "true" }
Write-Host "=== Publishing NakumCampusAdmin (win-x64, self-contained=$scFlag) ===" -ForegroundColor Cyan
dotnet publish "$desktopRoot\NakumCampusAdmin\NakumCampusAdmin.csproj" -c $Configuration -r win-x64 --self-contained $scFlag -o $publishOut
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

$exePath = Join-Path $publishOut "NakumCampusAdmin.exe"
if (-not (Test-Path $exePath)) {
    throw "Publish output missing NakumCampusAdmin.exe!"
}
Write-Host "[OK] Published desktop executable: $exePath" -ForegroundColor Green

# Build clean server deployment package (excludes desktop-app, backups, secrets, runtime uploads/logs)
Write-Host "=== Creating Server Deployment Package ===" -ForegroundColor Cyan
$stage = Join-Path $desktopRoot "dist\_server_stage"
if (Test-Path $stage) { Remove-Item -Path $stage -Recurse -Force }
New-Item -ItemType Directory -Force -Path $stage | Out-Null

$excludeDirs = @(".git", ".github", "backups", "desktop-app", "ai-service", "tests", "Release", "node_modules", "uploads", "storage")
$excludeFiles = @(
    ".env",
    "assets\images\campus\Collage Building Elivation Photo_page-0001.jpg.jpeg",
    "assets\BCA    Major1   Office automation    sem - 1     2023-24.pdf"
)
Get-ChildItem -Path $repoRoot -Force | ForEach-Object {
    if ($excludeDirs -contains $_.Name) { return }
    if ($excludeFiles -contains $_.Name) { return }
    Copy-Item -Path $_.FullName -Destination (Join-Path $stage $_.Name) -Recurse -Force
}
foreach ($exRel in $excludeFiles) {
    $exFull = Join-Path $stage $exRel
    if (Test-Path $exFull) { Remove-Item -Path $exFull -Force }
}
# Include empty protected storage/uploads guard structure only
foreach ($sub in @("storage", "storage\logs", "uploads", "uploads\syllabus\bca", "uploads\syllabus\nursing", "uploads\activities")) {
    New-Item -ItemType Directory -Force -Path (Join-Path $stage $sub) | Out-Null
}
foreach ($guard in @("storage\.htaccess", "storage\index.php", "storage\logs\.htaccess", "storage\logs\index.php", "uploads\.htaccess", "uploads\index.php")) {
    $srcGuard = Join-Path $repoRoot $guard
    if (Test-Path $srcGuard) {
        Copy-Item -Path $srcGuard -Destination (Join-Path $stage $guard) -Force
    }
}

if (Test-Path $serverZip) { Remove-Item -Path $serverZip -Force }
Compress-Archive -Path "$stage\*" -DestinationPath $serverZip -CompressionLevel Optimal
Remove-Item -Path $stage -Recurse -Force
Write-Host "[OK] Server package created: $serverZip" -ForegroundColor Green
