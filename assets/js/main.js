/**
 * N.D. Nakum Nursing & B.C.A. College
 * Master Application Orchestrator (Lenis + GSAP + Three.js + Barba)
 */
(function (global) {
  'use strict';

  let activeNamespace = null;
  let lenisInstance = null;

  function initLenis() {
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    if (reduced || typeof Lenis === 'undefined') return null;

    const lenis = new Lenis({
      duration: 0.85,
      easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); },
      smoothWheel: true,
      touchMultiplier: 1.5
    });

    if (typeof ScrollTrigger !== 'undefined') {
      lenis.on('scroll', ScrollTrigger.update);
    }

    if (typeof gsap !== 'undefined') {
      gsap.ticker.add(function (time) {
        lenis.raf(time * 1000);
      });
      gsap.ticker.lagSmoothing(0);
    } else {
      function raf(time) {
        lenis.raf(time);
        requestAnimationFrame(raf);
      }
      requestAnimationFrame(raf);
    }

    // Smooth internal hash anchor scrolling
    document.addEventListener('click', function (e) {
      const link = e.target.closest('a[href^="#"]');
      if (!link) return;
      const hash = link.getAttribute('href');
      if (!hash || hash === '#') return;
      const target = document.querySelector(hash);
      if (target) {
        e.preventDefault();
        lenis.scrollTo(target, { offset: -88 });
      }
    });

    global.NDLenis = lenis;
    return lenis;
  }

  function destroyPage() {
    if (activeNamespace && global.NDPageAnimations && global.NDPageAnimations[activeNamespace]) {
      global.NDPageAnimations[activeNamespace].cleanup();
    }
    if (global.NDSharedAnim) {
      global.NDSharedAnim.cleanup();
    }
    if (typeof ScrollTrigger !== 'undefined') {
      ScrollTrigger.getAll().forEach(function (st) { st.kill(); });
    }
    if (global.NDThreeEngine) {
      global.NDThreeEngine.dispose();
    }
  }

  function initPage(namespace, container) {
    activeNamespace = namespace || 'home';
    const root = container || document;

    if (global.NDThreeEngine) {
      global.NDThreeEngine.init(activeNamespace);
    }
    if (global.NDSharedAnim) {
      global.NDSharedAnim.init(root);
    }
    if (global.NDPageAnimations && global.NDPageAnimations[activeNamespace]) {
      global.NDPageAnimations[activeNamespace].init(root);
    }
    if (global.NDNavbar) {
      global.NDNavbar.bindMagnetic();
    }
    if (typeof ScrollTrigger !== 'undefined') {
      ScrollTrigger.refresh();
    }
  }

  function hideLoader() {
    const loader = document.getElementById('page-loader');
    if (loader) {
      setTimeout(function () {
        loader.classList.add('is-hidden');
      }, 280);
    }
  }

  global.NDInitPage = initPage;
  global.NDDestroyPage = destroyPage;

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
      gsap.registerPlugin(ScrollTrigger, Flip, Observer);
    }

    if (global.NDNavbar) global.NDNavbar.init();
    lenisInstance = initLenis();

    const container = document.querySelector('[data-barba="container"]');
    const ns = container ? (container.getAttribute('data-barba-namespace') || 'home') : 'home';
    const pageId = container ? (container.getAttribute('data-page-id') || ns) : ns;

    if (global.NDNavbar) global.NDNavbar.updateActive(pageId);
    initPage(ns, container || document);

    if (global.NDBarba) global.NDBarba.init();
    if (global.NDLiveSync) global.NDLiveSync.init();
    hideLoader();
  });
})(window);
