[CmdletBinding()]
param()
$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
$StopFlag    = Join-Path $ProjectRoot 'storage\sync_worker.stop'
$PidFile     = Join-Path $ProjectRoot 'storage\sync_worker.pid'

Set-Content -Path $StopFlag -Value (Get-Date -Format 'o') -Encoding ASCII
if (Test-Path $PidFile) {
    $workerPid = (Get-Content $PidFile -ErrorAction SilentlyContinue).Trim()
    Start-Sleep -Seconds 2
    if ($workerPid -match '^\d+$') {
        $p = Get-Process -Id ([int]$workerPid) -ErrorAction SilentlyContinue
        if ($p) { Stop-Process -Id ([int]$workerPid) -Force -ErrorAction SilentlyContinue }
    }
    Remove-Item $PidFile -Force -ErrorAction SilentlyContinue
}
Remove-Item $StopFlag -Force -ErrorAction SilentlyContinue
Write-Host "SUCCESS: Sync worker stop signal processed." -ForegroundColor Green
