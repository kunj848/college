/**
 * Page 01: Home Animations (Cinematic + Immersive + 3D)
 */
(function (global) {
  'use strict';

  let ctx = null;
  let swiperInstance = null;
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

    // Inquiry Mailto Builder (100% static, zero fake success message)
    const form = root.querySelector('#home-inquiry-form');
    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        const name = (form.querySelector('[name="student_name"]')?.value || '').trim();
        const phone = (form.querySelector('[name="student_phone"]')?.value || '').trim();
        const program = (form.querySelector('[name="program"]')?.value || '').trim();
        const message = (form.querySelector('[name="message"]')?.value || '').trim();
        const statusEl = form.querySelector('#inquiry-status');

        if (!name || !phone || !program) {
          if (statusEl) {
            statusEl.textContent = 'Please complete your full name, contact number, and preferred academic program.';
            statusEl.style.color = '#F87171';
          }
          return;
        }

        const emailTo = form.getAttribute('data-mailto') || 'admissions@ndnakumcollege.example';
        const subject = encodeURIComponent('Admissions Inquiry: ' + program + ' — ' + name);
        const body = encodeURIComponent(
          'Applicant Name: ' + name + '\n' +
          'Phone: ' + phone + '\n' +
          'Program Interest: ' + program + '\n' +
          'Message: ' + (message || 'Requesting admission prospectus and counseling details.')
        );
        if (statusEl) {
          statusEl.textContent = 'Opening your default email client to send this inquiry directly to ' + emailTo + '.';
          statusEl.style.color = '#EAD196';
        }
        window.location.href = 'mailto:' + emailTo + '?subject=' + subject + '&body=' + body;
      });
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

      // Horizontal Academic Showcase on Desktop (>960px)
      const mm = gsap.matchMedia();
      mm.add('(min-width: 961px)', function () {
        const section = root.querySelector('.horizontal-showcase');
        const track = root.querySelector('.horizontal-track');
        if (!section || !track) return;

        const containerWidth = track.parentElement ? track.parentElement.clientWidth : section.clientWidth;
        const scrollDist = Math.max(0, track.scrollWidth - containerWidth);
        if (scrollDist > 40) {
          gsap.to(track, {
            x: -scrollDist,
            ease: 'none',
            scrollTrigger: {
              trigger: section,
              start: 'top 22%',
              end: '+=' + Math.round(scrollDist * 1.15),
              pin: true,
              scrub: 0.8,
              invalidateOnRefresh: true
            }
          });
        }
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
