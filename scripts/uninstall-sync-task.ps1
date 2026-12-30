[CmdletBinding()]
param([string]$TaskName = 'NDNakumLiveSync')
$ErrorActionPreference = 'Stop'
$existing = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
if ($null -eq $existing) {
    Write-Host "Scheduled task '$TaskName' is not installed." -ForegroundColor Yellow
    exit 0
}
Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
Write-Host "SUCCESS: Scheduled task '$TaskName' uninstalled." -ForegroundColor Green
