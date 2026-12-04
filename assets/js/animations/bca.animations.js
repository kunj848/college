/**
 * Page 04: BCA Department Animations (Technology + Digital + 3D)
 */
(function (global) {
  'use strict';

  let ctx = null;
  let tiltElements = [];

  function initCurriculumTabs(root) {
    const buttons = root.querySelectorAll('[data-curriculum-tab]');
    const panels = root.querySelectorAll('[data-curriculum-panel]');
    if (!buttons.length || !panels.length) return;

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const target = btn.getAttribute('data-curriculum-tab');
        buttons.forEach(function (b) {
          const active = b === btn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach(function (panel) {
          const match = panel.getAttribute('data-curriculum-panel') === target;
          panel.classList.toggle('is-active', match);
          if (match && typeof gsap !== 'undefined' && !(global.NDSharedAnim && global.NDSharedAnim.isReducedMotion())) {
            gsap.fromTo(panel, { y: 14, opacity: 0 }, { y: 0, opacity: 1, duration: 0.45, ease: 'power2.out', clearProps: 'transform,opacity' });
          }
        });
      });
    });
  }

  function init(container) {
    cleanup();
    const root = container || document;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

    initCurriculumTabs(root);

    if (typeof VanillaTilt !== 'undefined' && !coarse && !reduced) {
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-bca]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, { max: 7, speed: 400, glare: true, 'max-glare': 0.12 });
      }
    }

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      gsap.from(root.querySelectorAll('.bca-hero-stagger > *'), {
        y: 26,
        opacity: 0,
        duration: 0.8,
        stagger: 0.1,
        ease: 'power3.out',
        clearProps: 'transform,opacity'
      });

      gsap.to(root.querySelectorAll('.floating-tech-badge'), {
        y: -8,
        duration: 2.4,
        stagger: 0.35,
        repeat: -1,
        yoyo: true,
        ease: 'sine.inOut'
      });
    }, root);
  }

  function cleanup() {
    if (ctx) {
      ctx.revert();
      ctx = null;
    }
    tiltElements.forEach(function (el) {
      if (el && el.vanillaTilt) el.vanillaTilt.destroy();
    });
    tiltElements = [];
  }

  global.NDPageAnimations = global.NDPageAnimations || {};
  global.NDPageAnimations.bca = { init: init, cleanup: cleanup };
})(window);
