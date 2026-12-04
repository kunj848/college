/**
 * Page 02: About College Animations (Editorial + Storytelling)
 */
(function (global) {
  'use strict';

  let ctx = null;

  function init(container) {
    cleanup();
    const root = container || document;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      gsap.from(root.querySelectorAll('.about-hero-stagger > *'), {
        y: 28,
        opacity: 0,
        duration: 0.85,
        stagger: 0.12,
        ease: 'power3.out',
        clearProps: 'transform,opacity'
      });

      // Vertical SVG Timeline Draw
      const railLine = root.querySelector('.timeline-svg-line');
      if (railLine && typeof railLine.getTotalLength === 'function') {
        const len = railLine.getTotalLength() || 600;
        gsap.set(railLine, { strokeDasharray: len, strokeDashoffset: len });
        gsap.to(railLine, {
          strokeDashoffset: 0,
          ease: 'none',
          scrollTrigger: {
            trigger: root.querySelector('.timeline-wrapper'),
            start: 'top 75%',
            end: 'bottom 75%',
            scrub: true
          }
        });
      }

      root.querySelectorAll('.timeline-item').forEach(function (item) {
        gsap.from(item, {
          x: 28,
          opacity: 0,
          duration: 0.75,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: item,
            start: 'top 86%',
            once: true
          }
        });
      });
    }, root);
  }

  function cleanup() {
    if (ctx) {
      ctx.revert();
      ctx = null;
    }
  }

  global.NDPageAnimations = global.NDPageAnimations || {};
  global.NDPageAnimations.about = { init: init, cleanup: cleanup };
})(window);
