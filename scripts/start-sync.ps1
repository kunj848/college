[CmdletBinding()]
param([string]$PhpPath = 'C:\xampp\php\php.exe')
$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
$WorkerPath  = Join-Path $ProjectRoot 'sync\worker.php'
$PidFile     = Join-Path $ProjectRoot 'storage\sync_worker.pid'

if (Test-Path $PidFile) {
    $existingPid = (Get-Content $PidFile -ErrorAction SilentlyContinue).Trim()
    if ($existingPid -match '^\d+$' -and (Get-Process -Id ([int]$existingPid) -ErrorAction SilentlyContinue)) {
        Write-Host "Sync worker daemon already running (PID $existingPid)." -ForegroundColor Yellow
        exit 0
    }
}

$proc = Start-Process -FilePath $PhpPath -ArgumentList @('-f', $WorkerPath, '--', '--daemon') -WorkingDirectory $ProjectRoot -WindowStyle Hidden -PassThru
Write-Host "SUCCESS: Sync worker daemon started (PID $($proc.Id))." -ForegroundColor Green
