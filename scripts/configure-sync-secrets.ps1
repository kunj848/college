# ==============================================================================
# N.D. Nakum Institute — Secure Masked Setup for Full Live Sync (ndnakuminstitute.ct.ws)
# Stores secrets OUTSIDE every public webroot: ..\ndnakum-secrets\sync.env
# Never prints passwords or webhook secrets. Locks NTFS ACL permissions.
# ==============================================================================
[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'

$ProjectRoot = Split-Path -Parent $PSScriptRoot
$ParentRoot  = Split-Path -Parent $ProjectRoot
$SecretsDir  = Join-Path $ParentRoot 'ndnakum-secrets'
$SecretsFile = Join-Path $SecretsDir 'sync.env'
$LogsDir     = Join-Path $SecretsDir 'logs'

Write-Host ""
Write-Host "=== N.D. Nakum Institute — Secure Production Sync Setup ===" -ForegroundColor Cyan
Write-Host "Target Domain: https://ndnakuminstitute.ct.ws/"
Write-Host "Target Root:   /ndnakuminstitute.ct.ws/htdocs/"
Write-Host "Secrets File:  $SecretsFile (outside public webroot)"
Write-Host ""

$ftpHost = Read-Host "FTPS Host [ftpupload.net]"
if ([string]::IsNullOrWhiteSpace($ftpHost)) { $ftpHost = 'ftpupload.net' }

$ftpPort = Read-Host "FTPS Port [21]"
if ([string]::IsNullOrWhiteSpace($ftpPort)) { $ftpPort = '21' }

$ftpUser = Read-Host "FTPS Username [if0_43801930]"
if ([string]::IsNullOrWhiteSpace($ftpUser)) { $ftpUser = 'if0_43801930' }

$securePwd = Read-Host "FTPS Password (masked)" -AsSecureString
$bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePwd)
try {
    $plainPwd = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($bstr)
} finally {
    [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
}
if ([string]::IsNullOrWhiteSpace($plainPwd)) {
    throw "FTPS password cannot be empty."
}

$remoteRoot = Read-Host "Remote Document Root [/ndnakuminstitute.ct.ws/htdocs/]"
if ([string]::IsNullOrWhiteSpace($remoteRoot)) { $remoteRoot = '/ndnakuminstitute.ct.ws/htdocs/' }
if ($remoteRoot -match 'ndnakumcollege\.rf\.gd') {
    throw "Safety stop: old domain rf.gd must remain untouched."
}

$publicUrl = Read-Host "Public Website URL [https://ndnakuminstitute.ct.ws/]"
if ([string]::IsNullOrWhiteSpace($publicUrl)) { $publicUrl = 'https://ndnakuminstitute.ct.ws/' }

$whUrl = Read-Host "Cloudflare Webhook URL (optional, press Enter to skip)"
$wsUrl = Read-Host "Cloudflare WebSocket WSS URL (optional, press Enter to skip)"
$whSecretPlain = ''
if (-not [string]::IsNullOrWhiteSpace($whUrl)) {
    $secWh = Read-Host "Cloudflare Webhook Secret (masked)" -AsSecureString
    $bstr2 = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($secWh)
    try {
        $whSecretPlain = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($bstr2)
    } finally {
        [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr2)
    }
}

if (-not (Test-Path $SecretsDir)) { New-Item -ItemType Directory -Path $SecretsDir -Force | Out-Null }
if (-not (Test-Path $LogsDir)) { New-Item -ItemType Directory -Path $LogsDir -Force | Out-Null }

$envLines = @(
    '# Protected N.D. Nakum Production Sync Secrets (outside webroot)'
    'APP_ENV=local'
    'LOCAL_BASE_URL=http://localhost:8080/ND.NAKUM.clg/'
    "PUBLIC_BASE_URL=$publicUrl"
    'SYNC_ENABLED=true'
    'SYNC_ALLOW_REMOTE_DELETE=false'
    'SYNC_MODE=ftps'
    "SYNC_FTPS_HOST=$ftpHost"
    "SYNC_FTPS_PORT=$ftpPort"
    "SYNC_FTPS_USERNAME=$ftpUser"
    "SYNC_FTPS_PASSWORD=$plainPwd"
    "SYNC_REMOTE_ROOT=$remoteRoot"
    "SYNC_WEBHOOK_URL=$whUrl"
    "SYNC_WEBHOOK_SECRET=$whSecretPlain"
    "SYNC_WEBSOCKET_URL=$wsUrl"
    'SYNC_TIMEOUT=30'
    'SYNC_RETRY_LIMIT=5'
    'SYNC_WORKER_INTERVAL=3'
    'SYNC_RETRY_INTERVAL=60'
    'SYNC_FALLBACK_INTERVAL=30'
)

$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllLines($SecretsFile, $envLines, $utf8NoBom)

$plainPwd = $null
$whSecretPlain = $null

$currentUser = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
& icacls $SecretsDir /inheritance:r /grant:r "${currentUser}:(OI)(CI)F" "SYSTEM:(OI)(CI)F" "Administrators:(OI)(CI)F" | Out-Null
& icacls $SecretsFile /inheritance:r /grant:r "${currentUser}:F" "SYSTEM:F" "Administrators:F" | Out-Null

# If XAMPP Apache runs as a Windows service under a dedicated account, grant read-only access
try {
    $apacheSvcs = Get-CimInstance Win32_Service -Filter "Name LIKE 'Apache%'" -ErrorAction SilentlyContinue
    foreach ($svc in $apacheSvcs) {
        $acct = $svc.StartName
        if ($acct -and $acct -notmatch '^(LocalSystem|NT AUTHORITY\\SYSTEM)$') {
            & icacls $SecretsDir /grant "${acct}:(OI)(CI)RX" | Out-Null
            & icacls $SecretsFile /grant "${acct}:R" | Out-Null
            Write-Host "Granted read-only access to Apache service account: $acct" -ForegroundColor DarkGray
        }
    }
} catch {
    # Non-fatal when service inspection is restricted
}

Write-Host ""
Write-Host "SUCCESS: Protected sync configuration saved and locked via NTFS ACLs." -ForegroundColor Green

$CaBundle = 'C:\xampp\apache\bin\curl-ca-bundle.crt'
if (-not (Test-Path $CaBundle)) {
    Write-Host "WARNING: CA bundle not found at $CaBundle. Ensure curl.cainfo or openssl.cafile is set in php.ini for Explicit FTPS TLS validation." -ForegroundColor Yellow
}

$PhpExe = 'C:\xampp\php\php.exe'
if (Test-Path $PhpExe) {
    $ProjSlash = $ProjectRoot -replace '\\','/'
    Write-Host ""
    Write-Host "Testing Explicit FTPS connection to $remoteRoot ..." -ForegroundColor Cyan
    $connTest = & $PhpExe -r "require '$ProjSlash/sync/sync-service.php'; `$r = nd_sync_test_connection(); echo json_encode(`$r, JSON_UNESCAPED_SLASHES); exit(!empty(`$r['ok']) ? 0 : 1);"
    Write-Host $connTest
    if ($LASTEXITCODE -eq 0) {
        Write-Host ""
        Write-Host "Connection OK! Checking whether $remoteRoot already has bca.php ..." -ForegroundColor Green
        $hasBcaOut = & $PhpExe -r "require '$ProjSlash/sync/sync-service.php'; `$cfg = nd_sync_config(true); `$l = nd_sync_ftps_list_dir(`$cfg, ''); if (empty(`$l['ok'])) { exit(2); } echo in_array('bca.php', `$l['files'], true) ? 'YES' : 'NO';"
        $hasBcaCode = $LASTEXITCODE
        if ($hasBcaCode -eq 0 -and $hasBcaOut.Trim() -eq 'NO') {
            Write-Host "Remote htdocs does not have bca.php yet (fresh InfinityFree site detected)." -ForegroundColor Yellow
            $deployChoice = Read-Host "Deploy the complete public website AND pending BCA syllabus now? [Y/n]"
            if ([string]::IsNullOrWhiteSpace($deployChoice) -or $deployChoice -match '^[Yy]') {
                & $PhpExe -f (Join-Path $ProjectRoot 'deployment\deploy.php') -- --yes
            } else {
                Write-Host "Skipped full deploy. You can run later: $PhpExe -f deployment\deploy.php -- --yes" -ForegroundColor Yellow
            }
        } else {
            Write-Host "Publishing pending queue (including latest BCA syllabus) now..." -ForegroundColor Green
            & $PhpExe -f (Join-Path $ProjectRoot 'sync\worker.php') -- --once
        }
        Write-Host ""
        Write-Host "Installing 1-minute Windows Task Scheduler background sync..." -ForegroundColor Cyan
        & (Join-Path $PSScriptRoot 'install-sync-task.ps1')
        Write-Host ""
        Write-Host "DONE!" -ForegroundColor Green
        Write-Host "  Check Admin UI: http://localhost:8080/ND.NAKUM.clg/admin/bca-syllabus.php"
        Write-Host "  Check Live BCA: https://ndnakuminstitute.ct.ws/bca.php"
    } else {
        # Revert SYNC_ENABLED=false so the dashboard does not report Enabled while broken
        $disabledLines = $envLines | ForEach-Object { if ($_ -eq 'SYNC_ENABLED=true') { 'SYNC_ENABLED=false' } else { $_ } }
        [System.IO.File]::WriteAllLines($SecretsFile, $disabledLines, $utf8NoBom)
        Write-Host ""
        Write-Host "FTPS connection test failed. Reverted SYNC_ENABLED=false to keep status accurate." -ForegroundColor Yellow
        Write-Host "Check host (ftpupload.net), port (21), username (if0_43801930), password, and remote root (/ndnakuminstitute.ct.ws/htdocs/), then re-run this script." -ForegroundColor Yellow
    }
} else {
    Write-Host "Next: run scripts\install-sync-task.ps1 and click 'Test Connection' in admin/dashboard.php."
}
