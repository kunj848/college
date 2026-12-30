# WebSocket Real-Time Architecture Guide

- **Endpoint:** `GET /ws` on Cloudflare Worker (`wss://.../ws`)
- **Origin Allowlist:** Strictly `https://ndnakuminstitute.ct.ws` (configurable via `ALLOWED_ORIGINS` / `DEV_ALLOWED_ORIGINS` in `realtime/wrangler.jsonc`)
- **Read-Only Subscriptions:** Browsers receive `HELLO` and `CONTENT_UPDATED` messages only; any client attempt to publish returns `{"type":"ERROR","error":"Read-only subscription channel."}`.
- **Payload Format (zero private data):**
  ```json
  {
    "type": "CONTENT_UPDATED",
    "version": 12,
    "modules": ["bca", "faculty"],
    "publishedAt": "2026-12-30T08:30:00Z"
  }
  ```
- **Client Behavior (`assets/js/websocket-client.js`):**
  - Single shared connection across Barba transitions
  - Exponential backoff reconnect (`2s` to `60s`)
  - Triggers authoritative same-origin `data/manifest.json` verification before refreshing UI
  - Falls back automatically to `30s` polling (`assets/js/sync-fallback.js`) if WSS is offline
