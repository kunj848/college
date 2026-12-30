/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Master Real-Time Live Sync Orchestrator (WebSocket + Same-Origin Polling Fallback)
 * Runs once per browser tab, stays alive across Barba transitions, and never leaks listeners.
 */
(function (global) {
  'use strict';

  var initialized = false;
  var currentVersion = 0;
  var manifestUrl = '';
  var wsUrl = '';
  var pollInterval = 30000;
  var wsState = 'unconfigured';

  function activePageModules() {
    var set = {};
    document.querySelectorAll('[data-live-module]').forEach(function (el) {
      var m = (el.getAttribute('data-live-module') || '').toLowerCase();
      if (m) set[m] = true;
    });
    return Object.keys(set);
  }

  function handleManifest(manifest) {
    if (!manifest || typeof manifest !== 'object') return;
    var nextVer = Number(manifest.version || 0);
    if (!Number.isInteger(nextVer) || nextVer <= currentVersion) return;

    var prevVer = currentVersion;
    currentVersion = nextVer;
    document.body.setAttribute('data-live-version', String(currentVersion));

    // Do not prompt on initial load when server-rendered version was 0 (fallback mode)
    if (prevVer === 0) return;

    var changed = Array.isArray(manifest.changed_modules) ? manifest.changed_modules : [];
    var pageMods = activePageModules();
    var relevant = changed.filter(function (m) { return pageMods.indexOf(m) !== -1; });
    if (relevant.length && global.NDContentRefresh) {
      global.NDContentRefresh.applyUpdate(manifest, relevant);
    }
  }

  function handleWsEvent(evt) {
    if (!evt || Number(evt.version || 0) <= currentVersion) return;
    // Always verify authoritative same-origin manifest before updating UI
    if (global.NDSyncFallback && typeof global.NDSyncFallback.checkNow === 'function') {
      global.NDSyncFallback.checkNow();
    }
  }

  function init() {
    if (initialized) return;
    var body = document.body;
    if (!body) return;

    manifestUrl = body.getAttribute('data-live-manifest') || '';
    wsUrl = body.getAttribute('data-live-ws') || '';
    currentVersion = Number(body.getAttribute('data-live-version') || 0);
    pollInterval = Math.max(10000, Number(body.getAttribute('data-live-poll') || 30000));
    if (!manifestUrl) return;

    initialized = true;

    if (global.NDSyncFallback) {
      global.NDSyncFallback.start(manifestUrl, pollInterval, handleManifest);
    }

    if (wsUrl && global.NDWebSocketClient) {
      global.NDWebSocketClient.start(wsUrl, handleWsEvent, function (state) {
        wsState = state;
      });
    }

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        if (global.NDSyncFallback) global.NDSyncFallback.pause();
      } else {
        if (global.NDSyncFallback) global.NDSyncFallback.checkNow();
        if (global.NDWebSocketClient) global.NDWebSocketClient.resume();
      }
    });
  }

  function status() {
    return { currentVersion: currentVersion, wsState: wsState, wsConfigured: !!wsUrl };
  }

  global.NDLiveSync = { init: init, status: status };
})(window);
