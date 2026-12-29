/**
 * Page 05: Nursing Department Animations (Clean + Human-Centred + Professional)
 */
(function (global) {
  'use strict';

  let ctx = null;
  let tiltElements = [];
  let lightboxInstance = null;

  function init(container) {
    cleanup();
    const root = container || document;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

    if (typeof VanillaTilt !== 'undefined' && !coarse && !reduced) {
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-nursing]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, { max: 4, speed: 500, glare: true, 'max-glare': 0.08 });
      }
    }

    if (typeof GLightbox !== 'undefined' && root.querySelector('.glightbox')) {
      lightboxInstance = GLightbox({ selector: '.glightbox', touchNavigation: true });
    }

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      gsap.from(root.querySelectorAll('.nursing-hero-stagger > *'), {
        y: 24,
        opacity: 0,
        duration: 0.85,
        stagger: 0.12,
        ease: 'power2.out',
        clearProps: 'transform,opacity'
      });

      // Gentle Medical Pulse SVG Line Animation
      const pulsePath = root.querySelector('.pulse-line-path');
      if (pulsePath && typeof pulsePath.getTotalLength === 'function') {
        const len = pulsePath.getTotalLength() || 360;
        gsap.set(pulsePath, { strokeDasharray: len, strokeDashoffset: len });
        gsap.to(pulsePath, {
          strokeDashoffset: 0,
          duration: 2.2,
          ease: 'power2.inOut',
          repeat: -1,
          repeatDelay: 1.4
        });
      }
    }, root);
  }

  function cleanup() {
    if (ctx) {
      ctx.revert();
      ctx = null;
    }
    if (lightboxInstance && typeof lightboxInstance.destroy === 'function') {
      lightboxInstance.destroy();
      lightboxInstance = null;
    }
    tiltElements.forEach(function (el) {
      if (el && el.vanillaTilt) el.vanillaTilt.destroy();
    });
    tiltElements = [];
  }

  global.NDPageAnimations = global.NDPageAnimations || {};
  global.NDPageAnimations.nursing = { init: init, cleanup: cleanup };
})(window);
