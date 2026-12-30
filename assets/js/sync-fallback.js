/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Same-Origin Manifest Polling Fallback (InfinityFree challenge-safe)
 * Pauses when tab is hidden, checks immediately on return, uses AbortController
 * and exponential backoff on transient failures.
 */
(function (global) {
  'use strict';

  var timer = null;
  var abortCtrl = null;
  var inFlight = false;
  var baseDelay = 30000;
  var curDelay = 30000;
  var maxDelay = 300000;
  var manifestUrl = '';
  var onManifestCb = null;
  var active = false;

  function schedule(ms) {
    if (timer) { clearTimeout(timer); timer = null; }
    if (!active || document.hidden) return;
    timer = setTimeout(checkNow, ms);
  }

  function checkNow() {
    if (!active || document.hidden || inFlight || !manifestUrl || typeof fetch === 'undefined') return;
    inFlight = true;
    if (abortCtrl) {
      try { abortCtrl.abort(); } catch (_) {}
    }
    abortCtrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var opts = { cache: 'no-cache', credentials: 'same-origin' };
    if (abortCtrl) opts.signal = abortCtrl.signal;

    fetch(manifestUrl, opts)
      .then(function (resp) {
        if (!resp.ok) throw new Error('HTTP ' + resp.status);
        var ct = resp.headers.get('content-type') || '';
        // Detect InfinityFree HTML anti-bot challenge or error page cleanly
        if (ct && ct.indexOf('json') === -1) throw new Error('Non-JSON response');
        return resp.json();
      })
      .then(function (manifest) {
        curDelay = baseDelay;
        if (manifest && typeof manifest === 'object' && Number(manifest.version || 0) >= 1) {
          if (typeof onManifestCb === 'function') {
            onManifestCb(manifest);
          }
        }
      })
      .catch(function () {
        curDelay = Math.min(maxDelay, Math.round(curDelay * 2));
      })
      .finally(function () {
        inFlight = false;
        abortCtrl = null;
        schedule(curDelay);
      });
  }

  function start(url, intervalMs, onManifest) {
    stop();
    if (!url) return;
    manifestUrl = url;
    baseDelay = Math.max(10000, Number(intervalMs || 30000));
    curDelay = baseDelay;
    onManifestCb = onManifest;
    active = true;
    schedule(baseDelay);
  }

  function pause() {
    if (timer) { clearTimeout(timer); timer = null; }
  }

  function stop() {
    active = false;
    pause();
    if (abortCtrl) {
      try { abortCtrl.abort(); } catch (_) {}
      abortCtrl = null;
    }
  }

  global.NDSyncFallback = { start: start, checkNow: checkNow, pause: pause, stop: stop };
})(window);
