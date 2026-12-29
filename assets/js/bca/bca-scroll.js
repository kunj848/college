/**
 * B.C.A. ScrollTrigger & Data-Attribute Animation System ([data-bca-animation])
 * Supports: fade-up, fade-down, slide-left, slide-right, scale-reveal, rotate-3d,
 * perspective, stagger, clip-reveal, parallax, float, magnetic, flip.
 * Reuses global NDLenis instance (zero duplicate Lenis loops).
 */
(function (global) {
  'use strict';

  let scrollCtx = null;
  let mm = null;

  function init(root, profile) {
    cleanup();
    if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined' || profile.reducedMotion) {
      return;
    }

    gsap.registerPlugin(ScrollTrigger);
    const scope = root || document;

    mm = gsap.matchMedia();
    mm.add({
      isDesktop: '(min-width: 769px)',
      isMobile: '(max-width: 768px)'
    }, function (context) {
      const isDesktop = context.conditions.isDesktop;
      const dist = isDesktop ? 36 : 22;

      scrollCtx = gsap.context(function () {
        const progressEl = scope.querySelector('.bca-scroll-progress');
        if (progressEl) {
          gsap.to(progressEl, {
            scaleX: 1,
            ease: 'none',
            scrollTrigger: {
              trigger: scope,
              start: 'top top',
              end: 'bottom bottom',
              scrub: true
            }
          });
        }

        scope.querySelectorAll('[data-bca-animation]').forEach(function (el) {
          const type = el.getAttribute('data-bca-animation');
          if (!type) return;

          if (type === 'stagger') {
            const kids = el.children;
            if (!kids || !kids.length) return;
            gsap.from(kids, {
              y: dist * 0.75,
              opacity: 0,
              duration: 0.7,
              stagger: 0.08,
              ease: 'power3.out',
              clearProps: 'transform,opacity',
              scrollTrigger: { trigger: el, start: 'top 86%', once: true }
            });
            return;
          }

          if (type === 'parallax' && isDesktop) {
            gsap.to(el, {
              yPercent: -8,
              ease: 'none',
              scrollTrigger: { trigger: el, start: 'top bottom', end: 'bottom top', scrub: true }
            });
            return;
          }

          if (type === 'float') {
            gsap.to(el, { y: -7, duration: 2.5, repeat: -1, yoyo: true, ease: 'sine.inOut' });
            return;
          }

          const presets = {
            'fade-up': { y: dist, opacity: 0 },
            'fade-down': { y: -dist, opacity: 0 },
            'slide-left': { x: -dist, opacity: 0 },
            'slide-right': { x: dist, opacity: 0 },
            'scale-reveal': { scale: 0.94, opacity: 0 },
            'rotate-3d': { rotationX: 12, y: dist * 0.7, opacity: 0, transformPerspective: 900 },
            'perspective': { rotationY: -8, y: dist * 0.6, opacity: 0, transformPerspective: 1000 },
            'flip': { rotationY: 16, opacity: 0, transformPerspective: 900 },
            'clip-reveal': { clipPath: 'inset(0 0 100% 0)', opacity: 0.35 }
          };

          const fromVars = presets[type] || presets['fade-up'];
          gsap.from(el, Object.assign({}, fromVars, {
            duration: 0.8,
            ease: 'power3.out',
            clearProps: 'transform,opacity,clipPath',
            scrollTrigger: { trigger: el, start: 'top 87%', once: true }
          }));
        });
      }, scope);
    });

    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(function () {
        if (typeof ScrollTrigger !== 'undefined') ScrollTrigger.refresh();
      });
    }
  }

  function cleanup() {
    if (scrollCtx) {
      scrollCtx.revert();
      scrollCtx = null;
    }
    if (mm) {
      mm.revert();
      mm = null;
    }
  }

  global.BCAScroll = { init: init, cleanup: cleanup };
})(window);
