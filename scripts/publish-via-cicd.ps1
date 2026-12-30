# ==============================================================================
# N.D. Nakum Institute — One-Command Publish via GitHub Actions CI/CD
# Target: https://ndnakuminstitute.ct.ws/ (/ndnakuminstitute.ct.ws/htdocs/)
# Exports public JSON snapshots (never secrets/storage/*.json), runs CI checks,
# commits updated data/ + published uploads/syllabus/, and pushes to origin/main.
# ==============================================================================
[CmdletBinding()]
param(
    [string]$Message = "chore(content): publish updated website snapshots & syllabus"
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
$PhpExe = 'C:\xampp\php\php.exe'

if (-not (Test-Path $PhpExe)) {
    throw "PHP executable not found at $PhpExe"
}

Push-Location $ProjectRoot
try {
    $branch = (git rev-parse --abbrev-ref HEAD).Trim()
    if ($branch -ne 'main') {
        throw "Switch to 'main' before publishing via CI/CD (current branch: $branch)."
    }

    Write-Host "1/4 Exporting public snapshots & scanning build..." -ForegroundColor Cyan
    & $PhpExe -f (Join-Path $ProjectRoot 'deployment\build-public.php')
    if ($LASTEXITCODE -ne 0) { throw "Public snapshot export failed." }

    Write-Host "2/4 Running local CI verification..." -ForegroundColor Cyan
    & $PhpExe -f (Join-Path $ProjectRoot 'scripts\verify-ci.php')
    if ($LASTEXITCODE -ne 0) { throw "CI verification failed." }

    Write-Host "3/4 Staging public snapshots & approved syllabus/media uploads..." -ForegroundColor Cyan
    git add data/ uploads/syllabus/bca/ uploads/syllabus/nursing/ uploads/faculty/ uploads/principal/

    $staged = git diff --cached --name-only
    if ([string]::IsNullOrWhiteSpace($staged)) {
        Write-Host "No public content changes to publish." -ForegroundColor Yellow
        return
    }

    $bad = $staged | Where-Object { $_ -match '^(storage/.*\.json|backups/|\.env(\.(local|production|sync))?$)|(\.(key|pem|log|zip)$)' }
    if ($bad) {
        git reset HEAD | Out-Null
        throw "Safety stop: refusing to commit private/runtime files: $($bad -join ', ')"
    }

    git commit -m $Message
    if ($LASTEXITCODE -ne 0) { throw "Git commit failed." }

    Write-Host "4/4 Pushing to origin/main to trigger GitHub Actions FTPS deploy..." -ForegroundColor Cyan
    git push origin main
    if ($LASTEXITCODE -ne 0) { throw "Git push failed." }

    Write-Host ""
    Write-Host "DONE! Monitor deployment at: https://github.com/kunj848/college/actions" -ForegroundColor Green
    Write-Host "Live BCA page: https://ndnakuminstitute.ct.ws/bca.php" -ForegroundColor Green
} finally {
    Pop-Location
}
