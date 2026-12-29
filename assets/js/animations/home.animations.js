/**
 * Page 01: Home Animations (Cinematic + Immersive + 3D)
 */
(function (global) {
  'use strict';

  let ctx = null;
  let swiperInstance = null;
  let pillarsSwiperInstance = null;
  let lightboxInstance = null;
  let tiltElements = [];
  let mouseHandler = null;

  function init(container) {
    cleanup();
    const root = container || document;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();

    // Mouse-following lighting on Home Hero
    const hero = root.querySelector('.home-hero');
    if (hero && !reduced) {
      mouseHandler = function (e) {
        const rect = hero.getBoundingClientRect();
        hero.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
        hero.style.setProperty('--my', (e.clientY - rect.top) + 'px');
      };
      hero.addEventListener('mousemove', mouseHandler, { passive: true });
    }

    // Progressive 3D Department Card Stages (Image -> GLB check -> Show 3D or Keep Image)
    if (global.NDDept3DStage) {
      global.NDDept3DStage.init(root);
    }

    // 3D Tilt on Department Cards (desktop pointer only)
    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    if (typeof VanillaTilt !== 'undefined' && !coarse && !reduced) {
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-card]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, {
          max: 6,
          speed: 450,
          glare: true,
          'max-glare': 0.14
        });
      }
    }

    // Swiper Campus Learning Pillars Carousel (replaces scroll-locking pin)
    const pillarsEl = root.querySelector('.home-pillars-swiper');
    if (pillarsEl && typeof Swiper !== 'undefined') {
      pillarsSwiperInstance = new Swiper(pillarsEl, {
        slidesPerView: 1,
        spaceBetween: 22,
        grabCursor: true,
        keyboard: { enabled: true },
        navigation: {
          prevEl: root.querySelector('.pillars-prev'),
          nextEl: root.querySelector('.pillars-next')
        },
        pagination: {
          el: pillarsEl.querySelector('.swiper-pagination'),
          clickable: true
        },
        breakpoints: {
          640: { slidesPerView: 2 },
          1024: { slidesPerView: 3 }
        }
      });
    }

    // Swiper Events Carousel
    const swiperEl = root.querySelector('.home-events-swiper');
    if (swiperEl && typeof Swiper !== 'undefined') {
      swiperInstance = new Swiper(swiperEl, {
        slidesPerView: 1,
        spaceBetween: 20,
        grabCursor: true,
        pagination: {
          el: swiperEl.querySelector('.swiper-pagination'),
          clickable: true
        },
        breakpoints: {
          700: { slidesPerView: 2 },
          1080: { slidesPerView: 3 }
        }
      });
    }

    // GLightbox for Campus Showcase images
    if (typeof GLightbox !== 'undefined' && root.querySelector('.glightbox')) {
      lightboxInstance = GLightbox({ selector: '.glightbox', touchNavigation: true });
    }

    // College Admission Inquiry & WhatsApp Dual-Mode Controller
    if (global.NDAdmissionInquiry) {
      global.NDAdmissionInquiry.init(root);
    }

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      // Character-by-character Hero Heading Reveal
      const heroTitle = root.querySelector('[data-hero-split]');
      const chars = global.NDSharedAnim ? global.NDSharedAnim.splitChars(heroTitle) : [];

      const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
      tl.from(root.querySelectorAll('.home-hero .eyebrow'), { y: 18, opacity: 0, duration: 0.6 });
      if (chars.length) {
        tl.from(chars, {
          yPercent: 110,
          opacity: 0,
          duration: 0.7,
          stagger: 0.014,
          ease: 'power4.out'
        }, '-=0.35');
      }
      tl.from(root.querySelectorAll('.home-hero__subtitle, .home-hero__cta-row'), {
        y: 24,
        opacity: 0,
        duration: 0.75,
        stagger: 0.12
      }, '-=0.45');
      tl.from(root.querySelectorAll('.home-hero__frame, .home-hero__floating-card'), {
        y: 30,
        opacity: 0,
        scale: 0.96,
        duration: 0.85,
        stagger: 0.14
      }, '-=0.55');

      const pillarCards = root.querySelectorAll('.home-pillars-swiper .showcase-slide');
      if (pillarCards.length) {
        gsap.from(pillarCards, {
          y: 26,
          opacity: 0,
          duration: 0.7,
          stagger: 0.08,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: '.horizontal-showcase',
            start: 'top 84%',
            once: true
          }
        });
      }
    }, root);
  }

  function cleanup() {
    if (global.NDDept3DStage) {
      global.NDDept3DStage.destroy();
    }
    if (global.NDAdmissionInquiry) {
      global.NDAdmissionInquiry.destroy();
    }
    if (ctx) {
      ctx.revert();
      ctx = null;
    }
    if (pillarsSwiperInstance && typeof pillarsSwiperInstance.destroy === 'function') {
      pillarsSwiperInstance.destroy(true, true);
      pillarsSwiperInstance = null;
    }
    if (swiperInstance && typeof swiperInstance.destroy === 'function') {
      swiperInstance.destroy(true, true);
      swiperInstance = null;
    }
    if (lightboxInstance && typeof lightboxInstance.destroy === 'function') {
      lightboxInstance.destroy();
      lightboxInstance = null;
    }
    tiltElements.forEach(function (el) {
      if (el && el.vanillaTilt) el.vanillaTilt.destroy();
    });
    tiltElements = [];
    if (mouseHandler) {
      const hero = document.querySelector('.home-hero');
      if (hero) hero.removeEventListener('mousemove', mouseHandler);
      mouseHandler = null;
    }
  }

  global.NDPageAnimations = global.NDPageAnimations || {};
  global.NDPageAnimations.home = { init: init, cleanup: cleanup };
})(window);
