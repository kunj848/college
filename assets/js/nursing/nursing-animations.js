/**
 * Nursing Department & Course GSAP Animations
 * Hero text reveals, animated ECG pulse, VanillaTilt 3D cards, and pathway stagger.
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
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-nursing]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, { max: 5, speed: 460, glare: true, 'max-glare': 0.1 });
      }
    }

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      gsap.from(root.querySelectorAll('.nursing-hero-stagger > *'), {
        y: 26,
        opacity: 0,
        duration: 0.82,
        stagger: 0.1,
        ease: 'power3.out',
        clearProps: 'transform,opacity'
      });

      const pulsePath = root.querySelector('.pulse-line-path');
      if (pulsePath && typeof pulsePath.getTotalLength === 'function') {
        const len = pulsePath.getTotalLength() || 360;
        gsap.set(pulsePath, { strokeDasharray: len, strokeDashoffset: len });
        gsap.to(pulsePath, {
          strokeDashoffset: 0,
          duration: 2.2,
          ease: 'power2.inOut',
          repeat: -1,
          repeatDelay: 1.3
        });
      }

      const stage = root.querySelector('[data-nursing-3d-stage]');
      if (stage) {
        gsap.from(stage, {
          y: 28,
          opacity: 0,
          scale: 0.96,
          duration: 0.9,
          ease: 'power3.out',
          clearProps: 'transform,opacity'
        });
      }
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

  global.NDNursingAnimations = { init: init, cleanup: cleanup };
})(window);
