/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Read-Only External Cloudflare WebSocket Client
 * Single shared connection, exponential backoff, ignores older/duplicate versions,
 * never trusts arbitrary URLs sent over the socket.
 */
(function (global) {
  'use strict';

  var ws = null;
  var wsUrl = '';
  var retryMs = 2000;
  var maxRetryMs = 60000;
  var reconnectTimer = null;
  var pingTimer = null;
  var stopped = true;
  var onUpdateCb = null;
  var onStatusCb = null;

  function setStatus(state) {
    if (typeof onStatusCb === 'function') {
      try { onStatusCb(state); } catch (_) {}
    }
  }

  function clearTimers() {
    if (reconnectTimer) { clearTimeout(reconnectTimer); reconnectTimer = null; }
    if (pingTimer) { clearInterval(pingTimer); pingTimer = null; }
  }

  function scheduleReconnect() {
    if (stopped || document.hidden || !wsUrl) return;
    clearTimers();
    reconnectTimer = setTimeout(function () {
      connect();
    }, retryMs);
    retryMs = Math.min(maxRetryMs, Math.round(retryMs * 2));
  }

  function connect() {
    if (stopped || !wsUrl || typeof WebSocket === 'undefined') return;
    if (ws && (ws.readyState === WebSocket.OPEN || ws.readyState === WebSocket.CONNECTING)) {
      return;
    }

    try {
      ws = new WebSocket(wsUrl);
    } catch (_) {
      setStatus('unavailable');
      scheduleReconnect();
      return;
    }

    ws.addEventListener('open', function () {
      retryMs = 2000;
      setStatus('connected');
      if (pingTimer) clearInterval(pingTimer);
      pingTimer = setInterval(function () {
        if (ws && ws.readyState === WebSocket.OPEN && !document.hidden) {
          try { ws.send('PING'); } catch (_) {}
        }
      }, 45000);
    });

    ws.addEventListener('message', function (ev) {
      if (typeof ev.data !== 'string' || ev.data === 'PONG') return;
      var msg = null;
      try { msg = JSON.parse(ev.data); } catch (_) { return; }
      if (!msg || typeof msg !== 'object') return;

      if (msg.type === 'HELLO' && Number.isInteger(Number(msg.latestVersion))) {
        if (typeof onUpdateCb === 'function' && Number(msg.latestVersion) > 0) {
          onUpdateCb({ version: Number(msg.latestVersion), modules: null, source: 'ws_hello' });
        }
        return;
      }

      if (msg.type === 'CONTENT_UPDATED') {
        var ver = Number(msg.version || 0);
        if (!Number.isInteger(ver) || ver < 1) return;
        var mods = Array.isArray(msg.modules)
          ? msg.modules.filter(function (m) { return typeof m === 'string' && /^[a-z0-9_-]{1,32}$/i.test(m); })
          : [];
        if (typeof onUpdateCb === 'function') {
          onUpdateCb({ version: ver, modules: mods, source: 'ws_push' });
        }
      }
    });

    ws.addEventListener('close', function () {
      ws = null;
      setStatus('disconnected');
      scheduleReconnect();
    });

    ws.addEventListener('error', function () {
      setStatus('error');
    });
  }

  function start(url, onUpdate, onStatus) {
    if (!url || !/^wss?:\/\//i.test(url)) return;
    wsUrl = url;
    onUpdateCb = onUpdate;
    onStatusCb = onStatus;
    stopped = false;
    connect();
  }

  function resume() {
    if (stopped || !wsUrl) return;
    if (!ws || ws.readyState === WebSocket.CLOSED) {
      retryMs = 2000;
      connect();
    }
  }

  function stop() {
    stopped = true;
    clearTimers();
    if (ws) {
      try { ws.close(1000, 'Client stop'); } catch (_) {}
      ws = null;
    }
    setStatus('stopped');
  }

  global.NDWebSocketClient = { start: start, resume: resume, stop: stop };
})(window);
