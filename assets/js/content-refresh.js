/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Safe In-Place Content Refresher
 * Updates active page sections without interrupting visitors filling forms,
 * preserves scroll/tabs/filters/accordions, and refreshes GSAP + Lenis.
 */
(function (global) {
  'use strict';

  function isUserEditingForm() {
    var active = document.activeElement;
    if (!active) return false;
    var tag = (active.tagName || '').toLowerCase();
    if (tag === 'input' || tag === 'textarea' || tag === 'select') {
      return !!active.closest('#admission-inquiry-form, form');
    }
    return false;
  }

  function showSubtleUpdateToast(modules) {
    var id = 'nd-live-update-toast';
    var existing = document.getElementById(id);
    if (existing) existing.remove();

    var bar = document.createElement('div');
    bar.id = id;
    bar.setAttribute('role', 'status');
    bar.setAttribute('aria-live', 'polite');
    bar.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:9990;background:#101D35;color:#fff;padding:10px 14px;border-radius:10px;border:1px solid rgba(212,175,55,0.45);box-shadow:0 12px 30px rgba(0,0,0,0.28);display:flex;align-items:center;gap:10px;font-size:13px;font-family:Inter,sans-serif;';

    var text = document.createElement('span');
    text.textContent = 'Updated content is available (' + (modules || []).join(', ') + ').';
    bar.appendChild(text);

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.textContent = 'Refresh';
    btn.style.cssText = 'background:#D4AF37;color:#101D35;border:0;border-radius:6px;padding:4px 10px;font-weight:700;cursor:pointer;font-size:12px;';
    btn.addEventListener('click', function () {
      window.location.reload();
    });
    bar.appendChild(btn);

    var close = document.createElement('button');
    close.type = 'button';
    close.setAttribute('aria-label', 'Dismiss update notice');
    close.textContent = '\u00d7';
    close.style.cssText = 'background:transparent;color:#cbd5e1;border:0;font-size:16px;cursor:pointer;padding:0 4px;';
    close.addEventListener('click', function () { bar.remove(); });
    bar.appendChild(close);

    document.body.appendChild(bar);
  }

  function applyUpdate(manifest, affectedModules) {
    if (!manifest || !Array.isArray(affectedModules) || !affectedModules.length) return;

    // 1. BCA repository already supports zero-reload surgical DOM replacement
    if (affectedModules.indexOf('bca') !== -1 && global.NDBcaRepoRefresh && typeof global.NDBcaRepoRefresh.pollNow === 'function') {
      global.NDBcaRepoRefresh.pollNow();
    }

    // 2. For other dynamic modules currently visible on the page, check cleanly
    var otherMods = affectedModules.filter(function (m) {
      return m !== 'bca' && !!document.querySelector('[data-live-module="' + m + '"]');
    });

    if (!otherMods.length) return;

    // Never disrupt visitors actively filling an admission/inquiry form
    if (isUserEditingForm()) {
      showSubtleUpdateToast(otherMods);
      return;
    }

    // Offer non-disruptive refresh banner (preserves all animations, ScrollTrigger, Swiper & scroll)
    showSubtleUpdateToast(otherMods);

    otherMods.forEach(function (m) {
      document.querySelectorAll('[data-live-module="' + m + '"]').forEach(function (el) {
        el.setAttribute('data-live-version', String(manifest.version || ''));
      });
    });

    if (typeof ScrollTrigger !== 'undefined' && typeof ScrollTrigger.refresh === 'function') {
      ScrollTrigger.refresh();
    }
    if (global.NDLenis && typeof global.NDLenis.resize === 'function') {
      global.NDLenis.resize();
    }
  }

  global.NDContentRefresh = { applyUpdate: applyUpdate };
})(window);
