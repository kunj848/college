/**
 * Page: Faculty Directory Animations (Portrait + Interactive Filter + 3D + Swiper)
 */
(function (global) {
  'use strict';

  let ctx = null;
  let tiltElements = [];
  let swiperInstance = null;

  function initFilter(root, reduced) {
    const btns = root.querySelectorAll('[data-faculty-filter]');
    const cards = root.querySelectorAll('[data-faculty-dept]');
    if (!btns.length || !cards.length) return;

    btns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const filter = btn.getAttribute('data-faculty-filter');
        btns.forEach(function (b) {
          const active = b === btn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        const state = typeof Flip !== 'undefined' && !reduced ? Flip.getState(cards) : null;

        cards.forEach(function (card) {
          const dept = card.getAttribute('data-faculty-dept');
          const show = filter === 'all' || dept === filter;
          card.classList.toggle('is-hidden', !show);
        });

        if (state && typeof Flip !== 'undefined') {
          Flip.from(state, {
            duration: 0.48,
            ease: 'power2.out',
            stagger: 0.04,
            onEnter: function (els) {
              return gsap.fromTo(els, { opacity: 0, scale: 0.94, y: 14 }, { opacity: 1, scale: 1, y: 0, duration: 0.42 });
            },
            onLeave: function (els) {
              return gsap.to(els, { opacity: 0, scale: 0.94, duration: 0.25 });
            }
          });
        }
        if (typeof ScrollTrigger !== 'undefined') {
          ScrollTrigger.refresh();
        }
      });
    });
  }

  function init(container) {
    cleanup();
    const root = container || document;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

    initFilter(root, reduced);

    if (typeof VanillaTilt !== 'undefined' && !coarse && !reduced) {
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-faculty]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, { max: 6, speed: 420, glare: true, 'max-glare': 0.12 });
      }
    }

    const swiperEl = root.querySelector('.faculty-spotlight-swiper');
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

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      gsap.from(root.querySelectorAll('.faculty-hero-stagger > *'), {
        y: 26,
        opacity: 0,
        duration: 0.85,
        stagger: 0.11,
        ease: 'power3.out',
        clearProps: 'transform,opacity'
      });
    }, root);
  }

  function cleanup() {
    if (ctx) {
      ctx.revert();
      ctx = null;
    }
    if (swiperInstance && typeof swiperInstance.destroy === 'function') {
      swiperInstance.destroy(true, true);
      swiperInstance = null;
    }
    tiltElements.forEach(function (el) {
      if (el && el.vanillaTilt) el.vanillaTilt.destroy();
    });
    tiltElements = [];
  }

  global.NDPageAnimations = global.NDPageAnimations || {};
  global.NDPageAnimations.faculty = { init: init, cleanup: cleanup };
})(window);
