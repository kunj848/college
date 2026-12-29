/**
 * Page: Vision & Mission Animations (Minimal + Symbolic + 3D Hover)
 */
(function (global) {
  'use strict';

  let ctx = null;
  let tiltElements = [];

  function init(container) {
    cleanup();
    const root = container || document;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

    if (typeof VanillaTilt !== 'undefined' && !coarse && !reduced) {
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-vm]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, { max: 6, speed: 450, glare: true, 'max-glare': 0.14 });
      }
    }

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      gsap.from(root.querySelectorAll('.vm-hero-stagger > *'), {
        y: 26,
        opacity: 0,
        duration: 0.85,
        stagger: 0.12,
        ease: 'power3.out',
        clearProps: 'transform,opacity'
      });

      root.querySelectorAll('.vm-compass-ring').forEach(function (ring, idx) {
        gsap.to(ring, {
          rotation: idx % 2 === 0 ? 360 : -360,
          transformOrigin: '50% 50%',
          duration: 18 + idx * 6,
          repeat: -1,
          ease: 'none'
        });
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
  global.NDPageAnimations['vision-mission'] = { init: init, cleanup: cleanup };
})(window);
