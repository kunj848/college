/**
 * Page: Principal's Desk Animations (Editorial + Personal Storytelling)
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
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-principal]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, { max: 4, speed: 500, glare: true, 'max-glare': 0.1 });
      }
    }

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      gsap.from(root.querySelectorAll('.principal-hero-stagger > *'), {
        y: 26,
        opacity: 0,
        duration: 0.85,
        stagger: 0.11,
        ease: 'power3.out',
        clearProps: 'transform,opacity'
      });

      gsap.from(root.querySelectorAll('.principal-letter-body p'), {
        y: 20,
        opacity: 0,
        duration: 0.75,
        stagger: 0.15,
        ease: 'power2.out',
        clearProps: 'transform,opacity',
        scrollTrigger: {
          trigger: root.querySelector('.principal-letter-body'),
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
  global.NDPageAnimations.principal = { init: init, cleanup: cleanup };
})(window);
