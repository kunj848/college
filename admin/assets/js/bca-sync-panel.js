/**
 * N.D. Nakum College — Admin BCA Production Sync Panel Controller
 * Handles Sync Now, Retry Failed, Test Connection, Full Sync, Migration Preview,
 * live status polling (15s, paused when tab hidden), progress bar & toast feedback.
 */
(function (global) {
  'use strict';

  function initSyncPanel() {
    var panel = document.querySelector('[data-sync-panel]');
    if (!panel) return;

    var endpoint = panel.getAttribute('data-sync-endpoint') || '';
    if (!endpoint) return;

    var csrfToken = (global.ND_ADMIN && global.ND_ADMIN.csrfToken) || panel.getAttribute('data-csrf') || '';
    var progressWrap = panel.querySelector('[data-sync-progress]');
    var errorBox = panel.querySelector('[data-sync-error-box]');
    var statusPill = panel.querySelector('[data-sync-pill]');
    var statusLabel = panel.querySelector('[data-sync-pill-label]');
    var pubStatusEl = panel.querySelector('[data-sync-field="publishing_status"]');
    var actionButtons = Array.from(panel.querySelectorAll('[data-sync-action]'));
    var previewOut = document.querySelector('[data-sync-preview-output]');

    var busy = false;
    var pollTimer = null;

    function showToast(msg, variant) {
      var stack = document.getElementById('adm-toast-stack');
      if (!stack || !msg) return;
      var el = document.createElement('div');
      el.className = 'adm-toast adm-toast--' + (variant || 'info');
      el.textContent = msg;
      stack.appendChild(el);
      setTimeout(function () { el.remove(); }, 5000);
    }

    function setBusy(state, busyLabel) {
      busy = state;
      if (progressWrap) progressWrap.hidden = !state;
      actionButtons.forEach(function (btn) {
        btn.disabled = state;
      });
      if (state && statusPill && statusLabel) {
        statusPill.className = 'adm-sync-pill adm-sync-pill--blue';
        statusLabel.textContent = busyLabel || 'Syncing...';
      }
    }

    function applySummary(s) {
      if (!s || typeof s !== 'object') return;
      var allowedColors = ['green', 'orange', 'blue', 'red', 'grey'];
      var color = allowedColors.indexOf(s.color) !== -1 ? s.color : 'grey';

      if (statusPill) statusPill.className = 'adm-sync-pill adm-sync-pill--' + color;
      if (statusLabel) statusLabel.textContent = s.label || 'Unknown';
      if (pubStatusEl) pubStatusEl.textContent = s.publishing_status || '';

      var map = {
        enabled_text: s.enabled ? 'Enabled' : 'Disabled',
        config_status: s.config_status || (s.credentials_configured ? 'Configured' : 'Not configured'),
        production_domain: s.production_domain || 'https://ndnakuminstitute.ct.ws',
        local_store_status: s.local_store_status || 'Healthy',
        worker_status: s.worker_status || 'On-Demand',
        webhook_status: s.webhook_status || 'UNCONFIGURED',
        websocket_status: s.websocket_status || 'Polling Only',
        last_success_ist: s.last_success_ist || '—',
        last_attempt_ist: s.last_attempt_ist || '—',
        last_browser_verify_ist: s.last_browser_verify_ist || 'Pending',
        local_version: 'v' + String(s.local_version || 0),
        published_version: 'v' + String(s.published_version || 0),
        pending_changes: String((s.pending_changes || 0) + (s.retrying_changes || 0)),
        failed_changes: String(s.failed_changes || 0),
        retry_available_text: s.retry_available ? 'Yes' : 'No',
        network_status: s.network_status || '—',
        last_uploaded_doc: s.last_uploaded_doc || '—',
        next_retry_ist: s.next_retry_ist || '—'
      };

      Object.keys(map).forEach(function (key) {
        var el = panel.querySelector('[data-sync-field="' + key + '"]');
        if (el) el.textContent = map[key];
      });

      if (errorBox) {
        if (s.last_error) {
          errorBox.hidden = false;
          errorBox.textContent = 'Last Error: ' + s.last_error;
        } else {
          errorBox.hidden = true;
          errorBox.textContent = '';
        }
      }
    }

    function renderMigrationPreview(preview) {
      if (!previewOut || !preview) return;
      previewOut.hidden = false;
      var esc = function (v) {
        return String(v == null ? '' : v)
          .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      };
      var toUp = Array.isArray(preview.to_upload) ? preview.to_upload : [];
      var unch = Array.isArray(preview.unchanged) ? preview.unchanged : [];
      var prodOnly = Array.isArray(preview.production_only_files) ? preview.production_only_files : [];
      var valErrs = Array.isArray(preview.validation_errors) ? preview.validation_errors : [];

      previewOut.innerHTML =
        '<div class="adm-sync-grid" style="margin-top:0.75rem;">' +
          '<div class="adm-sync-stat"><span class="adm-sync-stat__label">Local Version</span><span class="adm-sync-stat__val">v' + esc(preview.local_version || 0) + '</span></div>' +
          '<div class="adm-sync-stat"><span class="adm-sync-stat__label">Remote Version</span><span class="adm-sync-stat__val">v' + esc(preview.remote_version || 0) + '</span></div>' +
          '<div class="adm-sync-stat"><span class="adm-sync-stat__label">To Upload</span><span class="adm-sync-stat__val">' + esc(toUp.length) + ' PDF(s)</span></div>' +
          '<div class="adm-sync-stat"><span class="adm-sync-stat__label">Unchanged</span><span class="adm-sync-stat__val">' + esc(unch.length) + ' PDF(s)</span></div>' +
          '<div class="adm-sync-stat"><span class="adm-sync-stat__label">Production-Only</span><span class="adm-sync-stat__val">' + esc(prodOnly.length) + ' PDF(s)</span></div>' +
        '</div>' +
        '<p class="adm-sync-panel__sub">' + esc(preview.message || '') + '</p>' +
        (prodOnly.length ? '<div class="adm-sync-error"><strong>Production-only files found:</strong> ' + esc(prodOnly.join(', ')) + '</div>' : '') +
        (valErrs.length ? '<div class="adm-sync-error"><strong>Validation errors:</strong> ' + esc(valErrs.join(' | ')) + '</div>' : '');
    }

    function sendAction(actionName, busyLabel) {
      if (busy) return;
      setBusy(true, busyLabel);

      var fd = new FormData();
      fd.append('action', actionName);
      fd.append('csrf_token', csrfToken);

      fetch(endpoint, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrfToken }
      })
        .then(function (resp) { return resp.json(); })
        .then(function (data) {
          setBusy(false);
          if (data && data.summary) applySummary(data.summary);
          if (actionName === 'preview_migration' || actionName === 'preview_deployment') {
            if (data && data.preview) renderMigrationPreview(data.preview);
          }
          var msg = (data && data.message) || 'Action completed.';
          showToast(msg, data && data.ok ? 'success' : 'error');
        })
        .catch(function () {
          setBusy(false);
          showToast('Unable to reach local sync API. Check Apache/PHP status.', 'error');
          pollStatus();
        });
    }

    function pollStatus() {
      if (busy || document.hidden) return;
      fetch(endpoint + '?limit=10', {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Accept': 'application/json' }
      })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (data && data.ok && data.summary) applySummary(data.summary);
        })
        .catch(function () {});
    }

    function schedulePoll() {
      if (pollTimer) clearTimeout(pollTimer);
      if (document.hidden) return;
      pollTimer = setTimeout(function () {
        pollStatus();
        schedulePoll();
      }, 15000);
    }

    actionButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var act = btn.getAttribute('data-sync-action');
        if (!act) return;
        if (act === 'full_sync') {
          if (!global.confirm('Run a full repository sync? All published BCA PDFs and the latest snapshot will be uploaded and verified.')) {
            return;
          }
          sendAction('full_sync', 'Full Sync...');
        } else if (act === 'sync_now') {
          sendAction('sync_now', 'Uploading...');
        } else if (act === 'sync_changed') {
          sendAction('sync_changed', 'Publishing...');
        } else if (act === 'retry_failed') {
          sendAction('retry_failed', 'Retrying...');
        } else if (act === 'test_connection') {
          sendAction('test_connection', 'Testing...');
        } else if (act === 'validate_files') {
          sendAction('validate_files', 'Validating...');
        } else if (act === 'preview_migration') {
          sendAction('preview_migration', 'Scanning...');
        } else if (act === 'preview_deployment') {
          sendAction('preview_deployment', 'Previewing...');
        } else if (act === 'rollback_previous') {
          if (!global.confirm('Restore the previous published release manifest? This will roll back production content metadata to the previous version.')) {
            return;
          }
          sendAction('rollback_previous', 'Restoring...');
        }
      });
    });

    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) {
        pollStatus();
        schedulePoll();
      } else if (pollTimer) {
        clearTimeout(pollTimer);
        pollTimer = null;
      }
    });

    schedulePoll();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSyncPanel);
  } else {
    initSyncPanel();
  }
})(window);
