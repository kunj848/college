/**
 * Academics Wing — Card Hover/Focus Sync & Background Mouse Parallax
 * Auto-alternating timer runs automatically in NDBookScene; hovering/focusing
 * either department card highlights that wing's 3D model and resumes cycling on leave.
 */
(function (global) {
  'use strict';

  let cleanups = [];

  function bind(el, type, fn, opts) {
    if (!el) return;
    el.addEventListener(type, fn, opts);
    cleanups.push(function () { el.removeEventListener(type, fn, opts); });
  }

  function init(sectionEl) {
    cleanup();
    if (!sectionEl) return;

    const bgPic = sectionEl.querySelector('.academic-background');
    const wingCards = Array.from(sectionEl.querySelectorAll('[data-wing-card]'));

    wingCards.forEach(function (card) {
      const wing = card.getAttribute('data-wing-card');
      bind(card, 'mouseenter', function () {
        if (global.NDBookScene && typeof global.NDBookScene.lockWing === 'function') {
          global.NDBookScene.lockWing(wing);
        }
      });
      bind(card, 'mouseleave', function () {
        if (global.NDBookScene && typeof global.NDBookScene.unlockWing === 'function') {
          global.NDBookScene.unlockWing();
        }
      });
      bind(card, 'focusin', function () {
        if (global.NDBookScene && typeof global.NDBookScene.lockWing === 'function') {
          global.NDBookScene.lockWing(wing);
        }
      });
      bind(card, 'focusout', function (e) {
        if (!card.contains(e.relatedTarget) && global.NDBookScene && typeof global.NDBookScene.unlockWing === 'function') {
          global.NDBookScene.unlockWing();
        }
      });
    });

    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    if (bgPic && !coarse && !reduced) {
      bind(sectionEl, 'pointermove', function (e) {
        const r = sectionEl.getBoundingClientRect();
        const nx = ((e.clientX - r.left) / Math.max(1, r.width)) - 0.5;
        const ny = ((e.clientY - r.top) / Math.max(1, r.height)) - 0.5;
        bgPic.style.transform = 'translate3d(' + (nx * -12).toFixed(2) + 'px, ' + (ny * -8).toFixed(2) + 'px, 0)';
      }, { passive: true });
      bind(sectionEl, 'pointerleave', function () {
        bgPic.style.transform = 'translate3d(0, 0, 0)';
      }, { passive: true });
    }
  }

  function cleanup() {
    cleanups.forEach(function (fn) { fn(); });
    cleanups = [];
  }

  global.NDBookInteraction = { init: init, cleanup: cleanup };
})(window);
