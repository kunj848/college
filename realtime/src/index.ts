/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Cloudflare Worker + Durable Object WebSocket & Signed Webhook Broadcast Hub
 * Uses WebSocket Hibernation API (free-tier compatible SQLite Durable Object).
 */

import {
  isOriginAllowed,
  validatePublishPayload,
  validateTimestamp,
  verifyHmacSignature,
} from './security';

export interface Env {
  REALTIME_HUB: DurableObjectNamespace;
  WEBHOOK_SECRET?: string;
  ALLOWED_ORIGINS?: string;
  DEV_ALLOWED_ORIGINS?: string;
}

const MAX_WEBHOOK_BYTES = 16 * 1024;
const MAX_SEEN_EVENTS = 500;
const RATE_LIMIT_WINDOW_MS = 60_000;
const RATE_LIMIT_MAX_PUBLISH = 60;

export class RealtimeHub implements DurableObject {
  private readonly ctx: DurableObjectState;
  private readonly env: Env;
  private publishTimestamps: number[] = [];

  constructor(ctx: DurableObjectState, env: Env) {
    this.ctx = ctx;
    this.env = env;
  }

  private async getLatestVersion(): Promise<number> {
    const val = await this.ctx.storage.get<number>('latestVersion');
    return typeof val === 'number' && Number.isInteger(val) ? val : 0;
  }

  private async hasSeenEvent(eventId: string): Promise<boolean> {
    const seen = (await this.ctx.storage.get<string[]>('seenEvents')) ?? [];
    return seen.includes(eventId);
  }

  private async recordSeenEvent(eventId: string): Promise<void> {
    const seen = (await this.ctx.storage.get<string[]>('seenEvents')) ?? [];
    seen.push(eventId);
    if (seen.length > MAX_SEEN_EVENTS) {
      seen.splice(0, seen.length - MAX_SEEN_EVENTS);
    }
    await this.ctx.storage.put('seenEvents', seen);
  }

  private allowPublishRateLimit(nowMs: number): boolean {
    this.publishTimestamps = this.publishTimestamps.filter((t) => nowMs - t < RATE_LIMIT_WINDOW_MS);
    if (this.publishTimestamps.length >= RATE_LIMIT_MAX_PUBLISH) {
      return false;
    }
    this.publishTimestamps.push(nowMs);
    return true;
  }

  async fetch(request: Request): Promise<Response> {
    const url = new URL(request.url);

    if (request.method === 'GET' && url.pathname === '/health') {
      const latestVersion = await this.getLatestVersion();
      const connectedClients = this.ctx.getWebSockets().length;
      return Response.json(
        {
          ok: true,
          service: 'ndnakum-realtime',
          latestVersion,
          connectedClients,
          timestamp: new Date().toISOString(),
        },
        { headers: { 'Cache-Control': 'no-store' } }
      );
    }

    if (request.method === 'GET' && url.pathname === '/ws') {
      const origin = request.headers.get('Origin');
      const allowed = this.env.ALLOWED_ORIGINS ?? 'https://ndnakuminstitute.ct.ws';
      const devAllowed = this.env.DEV_ALLOWED_ORIGINS ?? '';
      if (!isOriginAllowed(origin, allowed, devAllowed)) {
        return new Response('Forbidden origin', { status: 403 });
      }
      if (request.headers.get('Upgrade')?.toLowerCase() !== 'websocket') {
        return new Response('Expected WebSocket upgrade', { status: 426 });
      }

      const pair = new WebSocketPair();
      const client = pair[0];
      const server = pair[1];
      this.ctx.acceptWebSocket(server);

      const latestVersion = await this.getLatestVersion();
      server.send(
        JSON.stringify({
          type: 'HELLO',
          latestVersion,
          timestamp: new Date().toISOString(),
        })
      );

      return new Response(null, { status: 101, webSocket: client });
    }

    if (request.method === 'POST' && url.pathname === '/webhook/publish') {
      const secret = this.env.WEBHOOK_SECRET ?? '';
      if (!secret) {
        return Response.json({ ok: false, error: 'Webhook secret not configured.' }, { status: 503 });
      }

      const nowMs = Date.now();
      if (!this.allowPublishRateLimit(nowMs)) {
        return Response.json({ ok: false, error: 'Rate limit exceeded.' }, { status: 429 });
      }

      const contentLen = Number(request.headers.get('Content-Length') ?? '0');
      if (contentLen > MAX_WEBHOOK_BYTES) {
        return Response.json({ ok: false, error: 'Payload too large.' }, { status: 413 });
      }

      const eventId = request.headers.get('X-Event-ID')?.trim() ?? '';
      const timestamp = request.headers.get('X-Timestamp')?.trim() ?? '';
      const signature = request.headers.get('X-Signature')?.trim() ?? '';

      if (!eventId || eventId.length > 80) {
        return Response.json({ ok: false, error: 'Missing or invalid X-Event-ID.' }, { status: 400 });
      }
      if (!validateTimestamp(timestamp, nowMs, 300)) {
        return Response.json({ ok: false, error: 'Expired or invalid X-Timestamp.' }, { status: 401 });
      }

      const rawBody = await request.text();
      if (rawBody.length > MAX_WEBHOOK_BYTES) {
        return Response.json({ ok: false, error: 'Payload too large.' }, { status: 413 });
      }

      const sigValid = await verifyHmacSignature(secret, timestamp, eventId, rawBody, signature);
      if (!sigValid) {
        return Response.json({ ok: false, error: 'Invalid HMAC signature.' }, { status: 401 });
      }

      if (await this.hasSeenEvent(eventId)) {
        return Response.json({ ok: true, duplicate: true, eventId }, { status: 200 });
      }

      let parsed: unknown;
      try {
        parsed = JSON.parse(rawBody);
      } catch {
        return Response.json({ ok: false, error: 'Invalid JSON body.' }, { status: 400 });
      }

      const validated = validatePublishPayload(parsed);
      if (!validated.ok) {
        return Response.json({ ok: false, error: validated.error }, { status: 422 });
      }

      await this.recordSeenEvent(eventId);
      const currentLatest = await this.getLatestVersion();
      if (validated.data.version < currentLatest) {
        return Response.json(
          { ok: true, ignored: true, reason: 'older_version', latestVersion: currentLatest },
          { status: 200 }
        );
      }

      await this.ctx.storage.put('latestVersion', validated.data.version);
      const message = JSON.stringify({
        type: 'CONTENT_UPDATED',
        version: validated.data.version,
        modules: validated.data.modules,
        publishedAt: validated.data.publishedAt,
      });

      let notified = 0;
      for (const ws of this.ctx.getWebSockets()) {
        try {
          ws.send(message);
          notified++;
        } catch {
          try {
            ws.close(1011, 'Send failed');
          } catch {
            // ignore close errors
          }
        }
      }

      return Response.json({
        ok: true,
        version: validated.data.version,
        modules: validated.data.modules,
        notifiedClients: notified,
      });
    }

    return new Response('Not found', { status: 404 });
  }

  async webSocketMessage(ws: WebSocket, message: string | ArrayBuffer): Promise<void> {
    // Public subscriptions are strictly read-only; respond to PING only
    if (typeof message === 'string' && message.length <= 64 && message.trim() === 'PING') {
      try {
        ws.send('PONG');
      } catch {
        // ignore
      }
      return;
    }
    try {
      ws.send(JSON.stringify({ type: 'ERROR', error: 'Read-only subscription channel.' }));
    } catch {
      // ignore
    }
  }

  async webSocketClose(ws: WebSocket, code: number, reason: string): Promise<void> {
    try {
      ws.close(code, reason);
    } catch {
      // ignore
    }
  }

  async webSocketError(ws: WebSocket): Promise<void> {
    try {
      ws.close(1011, 'Socket error');
    } catch {
      // ignore
    }
  }
}

export default {
  async fetch(request: Request, env: Env): Promise<Response> {
    const id = env.REALTIME_HUB.idFromName('ndnakum-institute-main');
    const stub = env.REALTIME_HUB.get(id);
    return stub.fetch(request);
  },
};
