# ==============================================================================
# N.D. Nakum Institute — Install Windows Task Scheduler Sync Worker
# Uses sync\worker.php --once every minute + at logon (zero passwords in args)
# ==============================================================================
[CmdletBinding()]
param(
    [string]$TaskName = 'NDNakumLiveSync',
    [string]$PhpPath  = 'C:\xampp\php\php.exe',
    [int]$IntervalMinutes = 1
)

$ErrorActionPreference = 'Stop'

$ProjectRoot = Split-Path -Parent $PSScriptRoot
$WorkerPath  = Join-Path $ProjectRoot 'sync\worker.php'

if (-not (Test-Path $PhpPath)) { throw "PHP executable not found at: $PhpPath" }
if (-not (Test-Path $WorkerPath)) { throw "Worker not found at: $WorkerPath" }
if ($IntervalMinutes -lt 1) { $IntervalMinutes = 1 }

$Arguments   = "-f `"$WorkerPath`" -- --once"
$SchedAction = New-ScheduledTaskAction -Execute $PhpPath -Argument $Arguments -WorkingDirectory $ProjectRoot

$RepeatTrigger = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) `
    -RepetitionInterval (New-TimeSpan -Minutes $IntervalMinutes) `
    -RepetitionDuration (New-TimeSpan -Days 3650)

$LogonTrigger = New-ScheduledTaskTrigger -AtLogOn

$Settings = New-ScheduledTaskSettingsSet `
    -AllowStartIfOnBatteries `
    -DontStopIfGoingOnBatteries `
    -StartWhenAvailable `
    -MultipleInstances IgnoreNew `
    -RestartCount 3 `
    -RestartInterval (New-TimeSpan -Minutes 1) `
    -ExecutionTimeLimit (New-TimeSpan -Minutes 5)

$CurrentUser = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
$Principal = New-ScheduledTaskPrincipal -UserId $CurrentUser -LogonType Interactive -RunLevel Limited

Register-ScheduledTask `
    -TaskName $TaskName `
    -Action $SchedAction `
    -Trigger @($RepeatTrigger, $LogonTrigger) `
    -Settings $Settings `
    -Principal $Principal `
    -Description 'Background FTPS + signed webhook sync worker for https://ndnakuminstitute.ct.ws/' `
    -Force | Out-Null

Write-Host "SUCCESS: Task '$TaskName' installed (every $IntervalMinutes min + logon, Limited privileges)." -ForegroundColor Green
