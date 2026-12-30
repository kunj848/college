# Cloudflare Worker + Durable Object Setup (`realtime/`)

Provides free-tier compatible **WebSocket Hibernation** real-time notifications and **HMAC-SHA256 signed webhook** handling (because InfinityFree cannot run Node.js/WebSocket servers).

*(ગુજરાતી: InfinityFree પર WebSocket સર્વર ચાલી શકતું નથી, એટલે Cloudflare Worker નો ઉપયોગ લાઈવ બ્રાઉઝર અપડેટ માટે થાય છે.)*

## Deploy Steps

```powershell
cd C:\xampp\htdocs\ND.NAKUM.clg\realtime
npm install
npx wrangler login
npx wrangler secret put WEBHOOK_SECRET   # Paste a random 32+ char secret (masked)
npm run deploy
```

After deployment, Cloudflare prints your Worker URL, e.g. `https://ndnakum-realtime.<your-subdomain>.workers.dev`.

Add these values using `scripts\configure-sync-secrets.ps1`:
- `SYNC_WEBHOOK_URL=https://ndnakum-realtime.<your-subdomain>.workers.dev/webhook/publish`
- `SYNC_WEBHOOK_SECRET=<same secret stored in Wrangler>`
- `SYNC_WEBSOCKET_URL=wss://ndnakum-realtime.<your-subdomain>.workers.dev/ws`

## Health Check
Visit `https://ndnakum-realtime.<your-subdomain>.workers.dev/health` — returns JSON `{ "ok": true, "latestVersion": ..., "connectedClients": ... }`.

## Free-Tier Limits
Cloudflare Workers Free Plan allows 100,000 requests/day and Durable Objects with SQLite + WebSocket Hibernation without billing. Do NOT enable paid billing unless needed.
