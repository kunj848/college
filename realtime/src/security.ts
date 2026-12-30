/**
 * N.D. Nakum Realtime Hub — Pure Security & Validation Helpers
 * Zero secrets stored in source. Constant-time HMAC-SHA256 verification.
 */

const ALLOWED_MODULES = new Set([
  'home',
  'bca',
  'nursing',
  'faculty',
  'principal',
  'activities',
  'notices',
  'settings',
]);

export interface PublishPayload {
  version: number;
  modules: string[];
  publishedAt: string;
}

export function timingSafeEqualHex(a: string, b: string): boolean {
  const left = a.trim().toLowerCase();
  const right = b.trim().toLowerCase();
  if (left.length === 0 || left.length !== right.length) {
    return false;
  }
  let diff = 0;
  for (let i = 0; i < left.length; i++) {
    diff |= left.charCodeAt(i) ^ right.charCodeAt(i);
  }
  return diff === 0;
}

export async function computeHmacHex(
  secret: string,
  timestamp: string,
  eventId: string,
  rawBody: string
): Promise<string> {
  const enc = new TextEncoder();
  const key = await crypto.subtle.importKey(
    'raw',
    enc.encode(secret),
    { name: 'HMAC', hash: 'SHA-256' },
    false,
    ['sign']
  );
  const input = `${timestamp}.${eventId}.${rawBody}`;
  const sigBuf = await crypto.subtle.sign('HMAC', key, enc.encode(input));
  const bytes = new Uint8Array(sigBuf);
  let hex = '';
  for (let i = 0; i < bytes.length; i++) {
    hex += bytes[i].toString(16).padStart(2, '0');
  }
  return hex;
}

export async function verifyHmacSignature(
  secret: string,
  timestamp: string,
  eventId: string,
  rawBody: string,
  providedHex: string
): Promise<boolean> {
  if (!secret || !timestamp || !eventId || !providedHex) {
    return false;
  }
  if (!/^[a-f0-9]{64}$/i.test(providedHex.trim())) {
    return false;
  }
  const expected = await computeHmacHex(secret, timestamp, eventId, rawBody);
  return timingSafeEqualHex(expected, providedHex);
}

export function validateTimestamp(
  tsHeader: string | null,
  nowMs: number = Date.now(),
  maxSkewSec: number = 300
): boolean {
  if (!tsHeader || !/^\d{9,12}$/.test(tsHeader.trim())) {
    return false;
  }
  const tsSec = Number(tsHeader.trim());
  const nowSec = Math.floor(nowMs / 1000);
  return Math.abs(nowSec - tsSec) <= maxSkewSec;
}

export function isOriginAllowed(
  origin: string | null,
  allowedCsv: string,
  devAllowedCsv: string = ''
): boolean {
  if (!origin) {
    return false;
  }
  const normalized = origin.trim().replace(/\/+$/, '').toLowerCase();
  const allowed = `${allowedCsv},${devAllowedCsv}`
    .split(',')
    .map((o) => o.trim().replace(/\/+$/, '').toLowerCase())
    .filter(Boolean);
  return allowed.includes(normalized);
}

export function validatePublishPayload(input: unknown): { ok: true; data: PublishPayload } | { ok: false; error: string } {
  if (!input || typeof input !== 'object' || Array.isArray(input)) {
    return { ok: false, error: 'Payload must be a JSON object.' };
  }
  const obj = input as Record<string, unknown>;
  const version = Number(obj.version);
  if (!Number.isInteger(version) || version < 1 || version > 1_000_000_000) {
    return { ok: false, error: 'version must be a positive integer.' };
  }
  if (!Array.isArray(obj.modules) || obj.modules.length === 0 || obj.modules.length > 20) {
    return { ok: false, error: 'modules must be a non-empty array.' };
  }
  const cleanModules: string[] = [];
  for (const m of obj.modules) {
    if (typeof m !== 'string') {
      return { ok: false, error: 'module names must be strings.' };
    }
    const norm = m.trim().toLowerCase();
    if (!ALLOWED_MODULES.has(norm)) {
      return { ok: false, error: `Unsupported module name: ${norm}` };
    }
    if (!cleanModules.includes(norm)) {
      cleanModules.push(norm);
    }
  }
  const publishedAt = typeof obj.publishedAt === 'string' && obj.publishedAt.length <= 40
    ? obj.publishedAt
    : new Date().toISOString();

  return {
    ok: true,
    data: { version, modules: cleanModules, publishedAt },
  };
}
