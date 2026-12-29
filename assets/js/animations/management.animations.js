/**
 * Page: Management & Trust Animations (Professional + Portrait + 3D Depth)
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
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-management]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, { max: 6, speed: 440, glare: true, 'max-glare': 0.12 });
      }
    }

    if (typeof gsap === 'undefined' || reduced) return;
    if (typeof ScrollTrigger !== 'undefined') {
      gsap.registerPlugin(ScrollTrigger);
    }

    ctx = gsap.context(function () {
      gsap.from(root.querySelectorAll('.management-hero-stagger > *'), {
        y: 28,
        opacity: 0,
        duration: 0.85,
        stagger: 0.1,
        ease: 'power3.out',
        clearProps: 'transform,opacity'
      });

      gsap.from(root.querySelectorAll('.management-hero-pillar'), {
        y: 16,
        opacity: 0,
        duration: 0.55,
        stagger: 0.08,
        delay: 0.35,
        ease: 'power2.out',
        clearProps: 'transform,opacity'
      });

      const heroPortrait = root.querySelector('.management-hero-portrait');
      if (heroPortrait) {
        gsap.fromTo(
          heroPortrait,
          { clipPath: 'inset(10% 0% 10% 0% round 18px)', scale: 0.94, opacity: 0 },
          {
            clipPath: 'inset(0% 0% 0% 0% round 18px)',
            scale: 1,
            opacity: 1,
            duration: 1.05,
            delay: 0.18,
            ease: 'power3.out',
            clearProps: 'clipPath,transform,opacity'
          }
        );
      }

      const nums = root.querySelectorAll('.governance-num');
      if (nums.length) {
        gsap.from(nums, {
          y: 14,
          opacity: 0,
          scale: 0.88,
          duration: 0.65,
          stagger: 0.12,
          ease: 'back.out(1.4)',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: '.governance-principles-grid',
            start: 'top 86%',
            once: true
          }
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

  global.NDPageAnimations = global.NDPageAnimations || {};
  global.NDPageAnimations.management = { init: init, cleanup: cleanup };
})(window);
