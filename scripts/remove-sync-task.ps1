# ==============================================================================
# N.D. Nakum College — Remove Windows Task Scheduler Job for BCA Auto-Sync
# ==============================================================================
[CmdletBinding()]
param(
    [string]$TaskName = 'NDNakumBCARepoSync'
)

$ErrorActionPreference = 'Stop'

$existing = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
if ($null -eq $existing) {
    Write-Host "Scheduled task '$TaskName' is not installed." -ForegroundColor Yellow
    exit 0
}

Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
Write-Host "SUCCESS: Scheduled task '$TaskName' removed." -ForegroundColor Green
