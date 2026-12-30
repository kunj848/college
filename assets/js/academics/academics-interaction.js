/**
 * Academics Wing — Department Hover/Focus, Touch Switcher, Mouse Parallax & Pause Control
 */
(function (global) {
  'use strict';

  let cleanups = [];

  function addListener(el, type, fn, opts) {
    if (!el) return;
    el.addEventListener(type, fn, opts);
    cleanups.push(function () {
      el.removeEventListener(type, fn, opts);
    });
  }

  function init(sectionEl) {
    cleanup();
    if (!sectionEl) return;

    const bgPic = sectionEl.querySelector('.academic-background');
    const switchBtns = Array.from(sectionEl.querySelectorAll('[data-wing-switch]'));
    const wingCards = Array.from(sectionEl.querySelectorAll('[data-wing-card]'));
    const pauseBtn = sectionEl.querySelector('#acad-motion-toggle');
    let lockedMode = null;

    function setWing(mode) {
      const safe = (mode === 'bca' || mode === 'nursing') ? mode : 'default';
      sectionEl.setAttribute('data-active-wing', safe);
      if (global.NDAcademicsScene) {
        global.NDAcademicsScene.setMode(safe);
      }
      switchBtns.forEach(function (btn) {
        const active = btn.getAttribute('data-wing-switch') === safe;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    }

    wingCards.forEach(function (card) {
      const wing = card.getAttribute('data-wing-card');
      addListener(card, 'mouseenter', function () {
        setWing(wing);
      });
      addListener(card, 'mouseleave', function () {
        setWing(lockedMode || 'default');
      });
      addListener(card, 'focusin', function () {
        setWing(wing);
      });
      addListener(card, 'focusout', function (e) {
        if (!card.contains(e.relatedTarget)) {
          setWing(lockedMode || 'default');
        }
      });
    });

    switchBtns.forEach(function (btn) {
      addListener(btn, 'click', function () {
        const target = btn.getAttribute('data-wing-switch') || 'default';
        lockedMode = target === 'default' ? null : target;
        setWing(target);
      });
    });

    if (pauseBtn) {
      addListener(pauseBtn, 'click', function () {
        const paused = !sectionEl.classList.contains('is-motion-paused');
        sectionEl.classList.toggle('is-motion-paused', paused);
        pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
        const label = pauseBtn.querySelector('.acad-pause-label');
        if (label) label.textContent = paused ? 'Resume Motion' : 'Pause Motion';
        if (global.NDAcademicsScene) {
          global.NDAcademicsScene.setPaused(paused);
        }
      });
    }

    // Subtle desktop background mouse parallax (max 8px translation)
    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    if (bgPic && !coarse && !reduced) {
      addListener(sectionEl, 'pointermove', function (e) {
        if (sectionEl.classList.contains('is-motion-paused')) return;
        const r = sectionEl.getBoundingClientRect();
        const nx = ((e.clientX - r.left) / Math.max(1, r.width)) - 0.5;
        const ny = ((e.clientY - r.top) / Math.max(1, r.height)) - 0.5;
        bgPic.style.transform = 'translate3d(' + (nx * -14).toFixed(2) + 'px, ' + (ny * -10).toFixed(2) + 'px, 0)';
      }, { passive: true });

      addListener(sectionEl, 'pointerleave', function () {
        bgPic.style.transform = 'translate3d(0, 0, 0)';
      }, { passive: true });
    }
  }

  function cleanup() {
    cleanups.forEach(function (fn) { fn(); });
    cleanups = [];
  }

  global.NDAcademicsInteraction = { init: init, cleanup: cleanup };
})(window);
