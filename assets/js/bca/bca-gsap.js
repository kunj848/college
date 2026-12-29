/**
 * B.C.A. GSAP Hero Entrance Timeline & Reusable [data-bca-animation] System
 * Safe progressive enhancement: animates from JS-set states so content stays visible if GSAP fails.
 */
(function (global) {
  'use strict';

  let heroCtx = null;

  function initHeroEntrance(root, profile) {
    cleanup();
    if (typeof gsap === 'undefined' || profile.reducedMotion) return;

    const scope = root || document;
    heroCtx = gsap.context(function () {
      const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

      const breadcrumb = scope.querySelector('.bca-hero-copy .breadcrumb');
      const eyebrow = scope.querySelector('.bca-hero-copy .eyebrow');
      const title = scope.querySelector('.bca-hero-title');
      const lead = scope.querySelector('.bca-hero-lead');
      const chips = scope.querySelectorAll('.bca-hero-chip');
      const ctas = scope.querySelectorAll('.bca-hero-cta > *');
      const stage = scope.querySelector('.bca-hero-stage');

      if (breadcrumb) tl.from(breadcrumb, { y: 20, opacity: 0, duration: 0.6, clearProps: 'transform,opacity' });
      if (eyebrow) tl.from(eyebrow, { y: 24, opacity: 0, duration: 0.65, clearProps: 'transform,opacity' }, '-=0.4');
      if (title) tl.from(title, { y: 36, opacity: 0, duration: 0.85, clearProps: 'transform,opacity' }, '-=0.42');
      if (lead) tl.from(lead, { y: 26, opacity: 0, duration: 0.75, clearProps: 'transform,opacity' }, '-=0.52');
      if (chips.length) tl.from(chips, { y: 20, opacity: 0, duration: 0.6, stagger: 0.06, clearProps: 'transform,opacity' }, '-=0.45');
      if (ctas.length) tl.from(ctas, { y: 22, opacity: 0, duration: 0.65, stagger: 0.1, clearProps: 'transform,opacity' }, '-=0.38');
      if (stage) tl.from(stage, { scale: 0.95, opacity: 0, y: 26, duration: 0.9, clearProps: 'transform,opacity' }, '-=0.65');
    }, scope);
  }

  function cleanup() {
    if (heroCtx) {
      heroCtx.revert();
      heroCtx = null;
    }
  }

  global.BCAGsap = { init: initHeroEntrance, cleanup: cleanup };
})(window);
