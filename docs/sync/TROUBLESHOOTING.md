# Troubleshooting Guide

| Issue | Cause | Fix |
| --- | --- | --- |
| Dashboard shows **Disabled / Grey** | `sync.env` missing or `SYNC_ENABLED=false` | Run `scripts\configure-sync-secrets.ps1` |
| **FTPS authentication failed** | Wrong username/password | Re-run `scripts\configure-sync-secrets.ps1` using InfinityFree FTP Details |
| **Safety stop: old domain rf.gd** | `SYNC_REMOTE_ROOT` points to `rf.gd` | Change to `/ndnakuminstitute.ct.ws/htdocs/` |
| **Webhook NOTIFY_PENDING** | Cloudflare Worker URL/secret unreachable or unset | Check `SYNC_WEBHOOK_URL` & Wrangler secret; website content stays live & worker retries webhook independently |
| **Uploaded (Unverified)** | InfinityFree anti-bot JS challenge blocked PHP cURL HTTP probe | Open `https://ndnakuminstitute.ct.ws/` in Chrome/Edge to verify visually |
| **Exceeds 10 MB limit** | PDF or image > 10 MB | Compress under 10 MB before uploading |
| **Offline / Queued** | No internet | Do nothing — changes are saved locally and retried automatically when online |
