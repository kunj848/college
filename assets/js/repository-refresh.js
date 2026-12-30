/**
 * N.D. Nakum College — Lightweight Live BCA Repository Auto-Refresh
 * Polls data/bca/manifest.json every 30s (configurable), pauses when tab is hidden,
 * backs off exponentially on network errors, cancels stale requests, preserves scroll,
 * active semester tab, and expanded accordions, and integrates cleanly with Barba + GSAP.
 */
(function (global) {
  'use strict';

  let timerId = null;
  let activeAbort = null;
  let visHandler = null;
  let rootEl = null;
  let inFlight = false;
  let currentVersion = 0;
  let baseInterval = 30000;
  let currentDelay = 30000;
  let maxDelay = 300000;
  let manifestUrl = '';
  let repoBaseUrl = '';
  let mediaBaseUrl = '';
  let destroyed = true;

  function escHtml(val) {
    return String(val == null ? '' : val)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function mediaLink(id, mode, fileHash) {
    var url = mediaBaseUrl + '?type=syllabus&id=' + encodeURIComponent(id) + '&mode=' + (mode === 'download' ? 'download' : 'preview');
    if (fileHash && /^[a-f0-9]{8}$/i.test(fileHash)) {
      url += '&v=' + encodeURIComponent(String(fileHash).toLowerCase());
    }
    return url;
  }

  function renderMaintenance(badgeText) {
    return (
      '<div class="nd-maintenance-card" role="status" aria-live="polite">' +
        '<div class="nd-maintenance-card__icon" aria-hidden="true">' +
          '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' +
            '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>' +
            '<polyline points="14 2 14 8 20 8"/>' +
            '<line x1="12" y1="18" x2="12" y2="12"/>' +
            '<line x1="9" y1="15" x2="15" y2="15"/>' +
          '</svg>' +
        '</div>' +
        '<span class="placeholder-tag" style="margin-bottom:0.65rem;">' + escHtml(badgeText) + '</span>' +
        '<h3 class="nd-maintenance-card__title">Syllabus Under Maintenance</h3>' +
        '<p class="nd-maintenance-card__desc">Syllabus is currently being updated. Please check again later.</p>' +
      '</div>'
    );
  }

  function renderDocCard(doc, semLabel) {
    var id = doc.id || '';
    var fileHash = doc.file_hash || '';
    var previewUrl = mediaLink(id, 'preview', fileHash);
    var downloadUrl = mediaLink(id, 'download', fileHash);
    var units = Array.isArray(doc.units) ? doc.units : [];
    var outcomes = Array.isArray(doc.learning_outcomes) ? doc.learning_outcomes : [];

    var badges =
      '<span class="placeholder-tag">' + escHtml(doc.period_label || semLabel) + '</span>' +
      '<span class="nd-syl-card__auth">' + escHtml(doc.authority_short || 'MKBU') + '</span>' +
      (doc.subject_category ? '<span class="nd-syl-card__cat">' + escHtml(doc.subject_category) + '</span>' : '') +
      (doc.delivery_mode ? '<span class="nd-syl-card__mode">' + escHtml(doc.delivery_mode) + '</span>' : '');

    var subjLine = '';
    if (doc.subject_name || doc.subject_code) {
      subjLine = '<p class="nd-syl-card__subject">' +
        escHtml((doc.subject_code || '') + (doc.subject_code && doc.subject_name ? ' — ' : '') + (doc.subject_name || '')) +
        '</p>';
    }

    var specs = '';
    if (doc.credits || doc.total_marks || doc.teaching_hours) {
      specs = '<div class="nd-syl-card__specs">' +
        (doc.credits ? '<span><strong>Credits:</strong> ' + escHtml(doc.credits) + '</span>' : '') +
        (doc.total_marks ? '<span><strong>Marks:</strong> ' + escHtml(doc.total_marks) + '</span>' : '') +
        (doc.teaching_hours ? '<span><strong>Hours:</strong> ' + escHtml(doc.teaching_hours) + '</span>' : '') +
        '</div>';
    }

    var unitsHtml = '';
    if (units.length) {
      unitsHtml = '<details class="nd-syl-units-accordion" data-acc-key="' + escHtml(id + ':units') + '">' +
        '<summary>View Unit-Wise Syllabus (' + units.length + ' Units)</summary>' +
        '<ul class="nd-syl-units-list">' +
        units.map(function (u) {
          var meta = ((u.teaching_hours || '') + ' ' + (u.weightage || '')).trim();
          return '<li><strong>Unit ' + escHtml(u.unit_number || '') + ': ' + escHtml(u.unit_title || '') + '</strong>' +
            (meta ? ' <small>(' + escHtml(meta) + ')</small>' : '') +
            (u.topics ? '<p>' + escHtml(u.topics) + '</p>' : '') + '</li>';
        }).join('') +
        '</ul></details>';
    }

    var outcomesHtml = '';
    if (outcomes.length) {
      outcomesHtml = '<details class="nd-syl-units-accordion" data-acc-key="' + escHtml(id + ':outcomes') + '">' +
        '<summary>Learning Outcomes (' + outcomes.length + ')</summary>' +
        '<ul class="nd-syl-units-list">' +
        outcomes.map(function (lo) { return '<li>' + escHtml(lo) + '</li>'; }).join('') +
        '</ul></details>';
    }

    var pages = '';
    if (doc.page_start) {
      pages = ' <span>&bull; Page ' + escHtml(doc.page_start) + (doc.page_end && doc.page_end !== doc.page_start ? '–' + escHtml(doc.page_end) : '') + '</span>';
    }

    return (
      '<article class="card card--inner-lined nd-syl-card" data-doc-id="' + escHtml(id) + '">' +
        '<div class="nd-syl-card__top">' +
          '<div class="nd-syl-card__badges">' + badges + '</div>' +
          '<span class="nd-syl-card__year">Session ' + escHtml(doc.academic_year || '') + '</span>' +
        '</div>' +
        '<div class="nd-syl-card__headline">' +
          '<span class="nd-syl-pdf-icon" aria-hidden="true">' +
            '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M9 15h6"/><path d="M9 11h3"/></svg>' +
          '</span>' +
          '<h3 class="nd-syl-card__title">' + escHtml(doc.syllabus_title || '') + '</h3>' +
        '</div>' +
        subjLine +
        specs +
        (doc.description ? '<p class="nd-syl-card__desc">' + escHtml(doc.description) + '</p>' : '') +
        unitsHtml +
        outcomesHtml +
        '<div class="nd-syl-card__meta">' +
          '<span>' + escHtml(doc.original_filename || 'syllabus.pdf') + '</span> ' +
          '<span>&bull; ' + escHtml(doc.file_size_label || '') + '</span>' +
          pages +
        '</div>' +
        '<div class="nd-syl-card__actions">' +
          '<a href="' + escHtml(previewUrl) + '" target="_blank" rel="noopener noreferrer" class="btn btn--navy btn--sm" data-no-barba><span>View PDF</span></a>' +
          '<a href="' + escHtml(downloadUrl) + '" class="btn btn--outline-gold btn--sm" style="color:var(--clr-deep-navy);border-color:rgba(16,29,53,0.28);" data-no-barba><span>Download PDF</span></a>' +
        '</div>' +
      '</article>'
    );
  }

  function applySnapshot(data) {
    if (!rootEl || !data || !Array.isArray(data.semesters)) return;

    var savedScrollY = window.scrollY || window.pageYOffset || 0;
    var activeTabEl = rootEl.querySelector('[data-nd-syl-tab="bca"].is-active');
    var activeTargetId = activeTabEl ? activeTabEl.getAttribute('data-nd-syl-target') : '';
    var openKeys = {};
    rootEl.querySelectorAll('details[open][data-acc-key]').forEach(function (d) {
      openKeys[d.getAttribute('data-acc-key')] = true;
    });
    var savedSearchEl = rootEl.querySelector('[data-bca-repo-search]');
    var savedSearchVal = savedSearchEl ? savedSearchEl.value : null;
    var savedFilterEl = rootEl.querySelector('[data-bca-repo-filter]');
    var savedFilterVal = savedFilterEl ? savedFilterEl.value : null;

    var semesters = data.semesters;
    var targetExists = semesters.some(function (s) { return 'bca-panel-' + s.key === activeTargetId; });
    if (!targetExists && semesters.length) {
      activeTargetId = 'bca-panel-' + semesters[0].key;
      for (var i = 0; i < semesters.length; i++) {
        if (Array.isArray(semesters[i].documents) && semesters[i].documents.length) {
          activeTargetId = 'bca-panel-' + semesters[i].key;
          break;
        }
      }
    }

    var tabsHtml = '<div class="nd-syl-tabs" role="tablist" aria-label="Filter BCA syllabus by semester">' +
      semesters.map(function (sem) {
        var panelId = 'bca-panel-' + sem.key;
        var isActive = (panelId === activeTargetId);
        var docs = Array.isArray(sem.documents) ? sem.documents : [];
        return '<button type="button" class="nd-syl-tab' + (isActive ? ' is-active' : '') + '" role="tab" aria-selected="' + (isActive ? 'true' : 'false') + '" data-nd-syl-tab="bca" data-nd-syl-target="' + escHtml(panelId) + '">' +
          '<span>' + escHtml(sem.name || sem.key) + '</span>' +
          '<span class="nd-syl-tab__count">' + docs.length + '</span>' +
          '</button>';
      }).join('') +
      '</div>';

    var panelsHtml = semesters.map(function (sem) {
      var panelId = 'bca-panel-' + sem.key;
      var isActive = (panelId === activeTargetId);
      var docs = Array.isArray(sem.documents) ? sem.documents : [];
      var inner = docs.length
        ? '<div class="grid grid-2 nd-syl-grid">' + docs.map(function (d) { return renderDocCard(d, sem.name || sem.key); }).join('') + '</div>'
        : renderMaintenance('B.C.A. • ' + (sem.name || sem.key));
      return '<div id="' + escHtml(panelId) + '" class="nd-syl-panel" data-nd-syl-panel="bca" role="tabpanel"' + (isActive ? '' : ' hidden') + '>' + inner + '</div>';
    }).join('');

    rootEl.innerHTML = tabsHtml + panelsHtml;

    Object.keys(openKeys).forEach(function (k) {
      var det = rootEl.querySelector('details[data-acc-key="' + k.replace(/"/g, '\\"') + '"]');
      if (det) det.open = true;
    });
    if (savedSearchVal !== null) {
      var nextSearchEl = rootEl.querySelector('[data-bca-repo-search]');
      if (nextSearchEl) nextSearchEl.value = savedSearchVal;
    }
    if (savedFilterVal !== null) {
      var nextFilterEl = rootEl.querySelector('[data-bca-repo-filter]');
      if (nextFilterEl) nextFilterEl.value = savedFilterVal;
    }

    if (global.NDSharedAnim && typeof global.NDSharedAnim.initSyllabusTabs === 'function') {
      global.NDSharedAnim.initSyllabusTabs(rootEl);
    }
    if (typeof ScrollTrigger !== 'undefined' && typeof ScrollTrigger.refresh === 'function') {
      ScrollTrigger.refresh();
    }
    if (global.NDLenis && typeof global.NDLenis.resize === 'function') {
      global.NDLenis.resize();
    }
    if (global.NDLenis && typeof global.NDLenis.scrollTo === 'function') {
      global.NDLenis.scrollTo(savedScrollY, { immediate: true });
    } else {
      window.scrollTo(0, savedScrollY);
    }

    currentVersion = Number(data.version || currentVersion);
    rootEl.setAttribute('data-current-version', String(currentVersion));
  }

  function scheduleNext(delayMs) {
    if (timerId) {
      clearTimeout(timerId);
      timerId = null;
    }
    if (destroyed || document.hidden) return;
    timerId = setTimeout(pollOnce, delayMs);
  }

  function pollOnce() {
    if (destroyed || document.hidden || inFlight || !manifestUrl) return;
    inFlight = true;

    if (activeAbort) {
      try { activeAbort.abort(); } catch (e) {}
    }
    activeAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var fetchOpts = { cache: 'no-cache', credentials: 'same-origin' };
    if (activeAbort) fetchOpts.signal = activeAbort.signal;

    fetch(manifestUrl, fetchOpts)
      .then(function (resp) {
        if (!resp.ok) throw new Error('Manifest HTTP ' + resp.status);
        var ct = resp.headers.get('content-type') || '';
        if (ct && ct.indexOf('json') === -1) throw new Error('Non-JSON manifest response');
        return resp.json();
      })
      .then(function (manifest) {
        currentDelay = baseInterval;
        if (!manifest || typeof manifest !== 'object') return null;
        var nextVer = Number(manifest.version || 0);
        var repoFile = String(manifest.repository_file || '');
        if (nextVer <= currentVersion || !/^repository-v\d+\.json$/.test(repoFile)) {
          return null;
        }
        var snapOpts = { cache: 'default', credentials: 'same-origin' };
        if (activeAbort) snapOpts.signal = activeAbort.signal;
        return fetch(repoBaseUrl + repoFile, snapOpts)
          .then(function (r) {
            if (!r.ok) throw new Error('Snapshot HTTP ' + r.status);
            return r.json();
          })
          .then(function (snap) {
            if (!destroyed && snap && Number(snap.version || 0) >= nextVer) {
              applySnapshot(snap);
            }
          });
      })
      .catch(function () {
        currentDelay = Math.min(maxDelay, Math.round(currentDelay * 2));
      })
      .finally(function () {
        inFlight = false;
        activeAbort = null;
        scheduleNext(currentDelay);
      });
  }

  function init(scope) {
    destroy();
    var container = (scope || document).querySelector('[data-bca-repo-root]');
    if (!container || typeof fetch === 'undefined') return;

    rootEl = container;
    manifestUrl = container.getAttribute('data-manifest-url') || '';
    repoBaseUrl = container.getAttribute('data-repo-base-url') || '';
    mediaBaseUrl = container.getAttribute('data-media-base-url') || 'api/media.php';
    currentVersion = Number(container.getAttribute('data-current-version') || 0);
    baseInterval = Math.max(10000, Number(container.getAttribute('data-poll-interval') || 30000));
    currentDelay = baseInterval;
    if (repoBaseUrl && repoBaseUrl.slice(-1) !== '/') repoBaseUrl += '/';
    destroyed = false;

    visHandler = function () {
      if (document.hidden) {
        if (timerId) { clearTimeout(timerId); timerId = null; }
      } else {
        scheduleNext(2000);
      }
    };
    document.addEventListener('visibilitychange', visHandler);
    scheduleNext(baseInterval);
  }

  function destroy() {
    destroyed = true;
    inFlight = false;
    if (timerId) {
      clearTimeout(timerId);
      timerId = null;
    }
    if (activeAbort) {
      try { activeAbort.abort(); } catch (e) {}
      activeAbort = null;
    }
    if (visHandler) {
      document.removeEventListener('visibilitychange', visHandler);
      visHandler = null;
    }
    rootEl = null;
  }

  global.NDBcaRepoRefresh = { init: init, destroy: destroy, pollNow: pollOnce };
})(window);
