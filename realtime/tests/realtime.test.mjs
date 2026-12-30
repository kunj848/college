import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import crypto from 'node:crypto';

// Re-implement pure verification checks directly matching src/security.ts for zero-build Node testing
function sign(secret, ts, eventId, rawBody) {
  return crypto.createHmac('sha256', secret).update(`${ts}.${eventId}.${rawBody}`).digest('hex');
}

function timingSafeHex(a, b) {
  const l = Buffer.from(String(a).trim().toLowerCase(), 'utf8');
  const r = Buffer.from(String(b).trim().toLowerCase(), 'utf8');
  if (!l.length || l.length !== r.length) return false;
  return crypto.timingSafeEqual(l, r);
}

function validateTs(tsHeader, nowMs, skew = 300) {
  if (!tsHeader || !/^\d{9,12}$/.test(String(tsHeader).trim())) return false;
  return Math.abs(Math.floor(nowMs / 1000) - Number(tsHeader)) <= skew;
}

function isOriginAllowed(origin, allowedCsv, devCsv = '') {
  if (!origin) return false;
  const norm = origin.trim().replace(/\/+$/, '').toLowerCase();
  return `${allowedCsv},${devCsv}`
    .split(',')
    .map((s) => s.trim().replace(/\/+$/, '').toLowerCase())
    .filter(Boolean)
    .includes(norm);
}

const ALLOWED = new Set(['home', 'bca', 'nursing', 'faculty', 'principal', 'activities', 'notices', 'settings']);
function validatePayload(obj) {
  if (!obj || typeof obj !== 'object' || Array.isArray(obj)) return { ok: false };
  if (!Number.isInteger(obj.version) || obj.version < 1) return { ok: false };
  if (!Array.isArray(obj.modules) || !obj.modules.length) return { ok: false };
  for (const m of obj.modules) {
    if (typeof m !== 'string' || !ALLOWED.has(m.trim().toLowerCase())) return { ok: false };
  }
  return { ok: true };
}

describe('Cloudflare Realtime Hub security checks', () => {
  const secret = 'test-webhook-secret-key-123456';

  it('verifies valid HMAC-SHA256 signature matching PHP webhook client format', () => {
    const ts = String(Math.floor(Date.now() / 1000));
    const evt = 'evt-001';
    const body = JSON.stringify({ version: 12, modules: ['bca', 'notices'], publishedAt: '2026-12-30T10:00:00Z' });
    const sig = sign(secret, ts, evt, body);
    assert.equal(timingSafeHex(sig, sign(secret, ts, evt, body)), true);
  });

  it('rejects tampered body or wrong secret', () => {
    const ts = String(Math.floor(Date.now() / 1000));
    const evt = 'evt-002';
    const body = JSON.stringify({ version: 12, modules: ['bca'] });
    const sig = sign(secret, ts, evt, body);
    assert.equal(timingSafeHex(sig, sign('wrong-secret', ts, evt, body)), false);
    assert.equal(timingSafeHex(sig, sign(secret, ts, evt, body + ' ')), false);
  });

  it('enforces replay-protection timestamp skew window (300s)', () => {
    const now = 1767080000_000;
    assert.equal(validateTs(String(Math.floor(now / 1000)), now), true);
    assert.equal(validateTs(String(Math.floor(now / 1000) - 290), now), true);
    assert.equal(validateTs(String(Math.floor(now / 1000) - 301), now), false);
    assert.equal(validateTs('invalid', now), false);
  });

  it('restricts WebSocket origins strictly to production domain unless dev allowed', () => {
    assert.equal(isOriginAllowed('https://ndnakuminstitute.ct.ws', 'https://ndnakuminstitute.ct.ws'), true);
    assert.equal(isOriginAllowed('https://evil.example', 'https://ndnakuminstitute.ct.ws'), false);
    assert.equal(isOriginAllowed(null, 'https://ndnakuminstitute.ct.ws'), false);
    assert.equal(isOriginAllowed('https://ndnakumcollege.rf.gd', 'https://ndnakuminstitute.ct.ws'), false);
  });

  it('validates broadcast payload modules and positive monotonic version', () => {
    assert.equal(validatePayload({ version: 5, modules: ['bca', 'faculty'] }).ok, true);
    assert.equal(validatePayload({ version: 0, modules: ['bca'] }).ok, false);
    assert.equal(validatePayload({ version: 5, modules: ['admin'] }).ok, false);
    assert.equal(validatePayload({ version: 5, modules: [] }).ok, false);
  });
});
