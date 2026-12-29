/**
 * GSAP 3 + ScrollTrigger Animations for Admission Inquiry Section
 * Respects prefers-reduced-motion and cleans up on Barba page transitions.
 */
(function (global) {
  'use strict';

  let ctx = null;

  function isReduced() {
    return !!(
      (global.NDSharedAnim && global.NDSharedAnim.isReducedMotion()) ||
      (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)
    );
  }

  function init(root) {
    cleanup();
    const scope = root || document;
    const section = scope.querySelector('#admissions-inquiry');
    if (!section || isReduced() || typeof gsap === 'undefined') {
      return;
    }

    ctx = gsap.context(function () {
      const left = section.querySelector('[data-adm-reveal="left"]');
      const right = section.querySelector('[data-adm-reveal="right"]');
      const fields = section.querySelectorAll('.adm-form .adm-field, .adm-btn-wa');

      const stCfg = typeof ScrollTrigger !== 'undefined'
        ? { trigger: section, start: 'top 80%', once: true }
        : null;

      if (left) {
        gsap.from(left, {
          x: -28,
          opacity: 0,
          duration: 0.72,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: stCfg
        });
      }

      if (right) {
        gsap.from(right, {
          x: 28,
          opacity: 0,
          duration: 0.75,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: stCfg
        });
      }

      if (fields.length) {
        gsap.from(fields, {
          y: 16,
          opacity: 0,
          duration: 0.55,
          stagger: 0.055,
          ease: 'power2.out',
          clearProps: 'transform,opacity',
          scrollTrigger: stCfg
        });
      }
    }, section);
  }

  function revealPanel(el) {
    if (!el) return;
    el.hidden = false;
    if (isReduced() || typeof gsap === 'undefined') return;
    gsap.fromTo(
      el,
      { opacity: 0, y: -10, height: 0 },
      { opacity: 1, y: 0, height: 'auto', duration: 0.34, ease: 'power2.out', clearProps: 'transform,opacity,height' }
    );
  }

  function hidePanel(el) {
    if (!el || el.hidden) return;
    if (isReduced() || typeof gsap === 'undefined') {
      el.hidden = true;
      return;
    }
    gsap.to(el, {
      opacity: 0,
      y: -6,
      height: 0,
      duration: 0.24,
      ease: 'power2.in',
      onComplete: function () {
        el.hidden = true;
        gsap.set(el, { clearProps: 'transform,opacity,height' });
      }
    });
  }

  function cleanup() {
    if (ctx) {
      ctx.revert();
      ctx = null;
    }
  }

  global.NDAdmissionAnimation = {
    init: init,
    revealPanel: revealPanel,
    hidePanel: hidePanel,
    cleanup: cleanup
  };
})(window);
