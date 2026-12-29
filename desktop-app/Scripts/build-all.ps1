param([switch]$SkipInstaller = $false)
$ErrorActionPreference = 'Stop'
$desktopRoot = Split-Path -Parent $PSScriptRoot
$distDir = Join-Path $desktopRoot "dist"

& "$PSScriptRoot\check-requirements.ps1"
if ($LASTEXITCODE -ne 0) { throw "Prerequisite check failed." }

& "$PSScriptRoot\restore-dependencies.ps1"
if ($LASTEXITCODE -ne 0) { throw "NuGet restore failed." }

& "$PSScriptRoot\build.ps1" -Configuration Release
if ($LASTEXITCODE -ne 0) { throw "Build failed." }

& "$PSScriptRoot\test.ps1" -Configuration Release
if ($LASTEXITCODE -ne 0) { throw "Automated tests failed." }

& "$PSScriptRoot\publish.ps1" -Configuration Release
if ($LASTEXITCODE -ne 0) { throw "Publish failed." }

$installerStatus = "Skipped"
if (-not $SkipInstaller) {
    & "$PSScriptRoot\create-installer.ps1"
    if ($LASTEXITCODE -eq 0) {
        $installerStatus = "Built (dist/NakumCampusAdmin-Setup.exe)"
    } elseif ($LASTEXITCODE -eq 2) {
        $installerStatus = "BLOCKED (Inno Setup 6 ISCC.exe not installed)"
    } else {
        throw "Installer build failed with exit code $LASTEXITCODE."
    }
}

# Generate SHA-256 checksums for produced release artifacts
$checksumFile = Join-Path $distDir "SHA256SUMS.txt"
$lines = @()
foreach ($artifact in @("dist\publish\NakumCampusAdmin.exe", "dist\NakumCampusAdmin-Setup.exe", "dist\ND-Nakum-Server-Deployment-Package.zip")) {
    $full = Join-Path $desktopRoot $artifact
    if (Test-Path $full) {
        $h = (Get-FileHash -Path $full -Algorithm SHA256).Hash.ToLower()
        $lines += "$h  $artifact"
    }
}
$lines | Set-Content -Path $checksumFile -Encoding UTF8
Write-Host "=== Build Complete ===" -ForegroundColor Green
Write-Host "Installer Status: $installerStatus"
Write-Host "Checksums: $checksumFile"
