/**
 * Page 03: Academics Animations (Interactive + Educational)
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
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-academic]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, { max: 5, speed: 420, glare: true, 'max-glare': 0.1 });
      }
    }

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      gsap.from(root.querySelectorAll('.academics-hero-stagger > *'), {
        y: 26,
        opacity: 0,
        duration: 0.8,
        stagger: 0.11,
        ease: 'power3.out',
        clearProps: 'transform,opacity'
      });

      gsap.from(root.querySelectorAll('.academic-journey-step'), {
        y: 30,
        opacity: 0,
        duration: 0.75,
        stagger: 0.14,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
        scrollTrigger: {
          trigger: root.querySelector('.academic-journey-grid'),
          start: 'top 84%',
          once: true
        }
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
  global.NDPageAnimations.academics = { init: init, cleanup: cleanup };
})(window);
