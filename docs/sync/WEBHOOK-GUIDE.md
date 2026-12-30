# Signed Webhook Security Guide

- **Direction:** Local PHP publisher (`sync/webhook-client.php`) → Cloudflare Worker (`POST /webhook/publish`)
- **Trigger:** Fired **only after** FTPS uploads and `data/manifest.json` swap are verified.
- **Signature Formula:** `HMAC-SHA256(secret, "{X-Timestamp}.{X-Event-ID}.{exact_raw_body}")`
- **Required Headers:**
  - `Content-Type: application/json`
  - `X-Event-ID: <unique uuid>`
  - `X-Timestamp: <unix epoch seconds>`
  - `X-Signature: <64-char hex HMAC-SHA256>`
- **Defenses:** HTTPS-only, `<= 16 KB` body limit, `±300s` replay protection, constant-time comparison, durable `event_id` deduplication, monotonic version check, rate limiting (`60 req/min`).
- **Failure Handling:** If webhook fails after FTPS publish succeeds, content stays live, state becomes `NOTIFY_PENDING`, and the worker retries the webhook independently **without re-uploading website files**.
