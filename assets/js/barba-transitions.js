/**
 * Barba.js Cinematic Page Transition System
 * Handles full teardown, Lenis scroll reset, Three.js disposal, GSAP re-init & fallback.
 */
(function (global) {
  'use strict';

  function initBarba() {
    if (typeof barba === 'undefined' || typeof gsap === 'undefined') {
      return;
    }

    const curtain = document.getElementById('barba-curtain');
    const seal = curtain ? curtain.querySelector('.barba-curtain__seal') : null;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();

    try {
      barba.init({
        preventRunning: true,
        timeout: 6000,
        prevent: function (data) {
          const href = data.href || '';
          if (!href) return false;
          if (href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('whatsapp:') || href.indexOf('wa.me/') !== -1 || /\.pdf(\?|#|$)/i.test(href)) return true;
          if (!data.el) return false;
          return !!(
            data.el.hasAttribute('data-no-barba') ||
            data.el.hasAttribute('data-barba-prevent') ||
            data.el.classList.contains('glightbox') ||
            data.el.closest('.glightbox') ||
            data.el.hasAttribute('download') ||
            data.el.getAttribute('target') === '_blank'
          );
        },
        transitions: [
          {
            name: 'institutional-curtain',
            leave: function (data) {
              if (global.NDNavbar && typeof global.NDNavbar.closeDropdowns === 'function') {
                global.NDNavbar.closeDropdowns(true);
              }
              if (typeof global.NDNavbarCloseDrawer === 'function') {
                global.NDNavbarCloseDrawer();
              }
              if (reduced || !curtain) {
                return gsap.to(data.current.container, { opacity: 0, duration: 0.25 });
              }
              const tl = gsap.timeline();
              tl.set(curtain, { transformOrigin: 'bottom center' })
                .to(curtain, { scaleY: 1, duration: 0.48, ease: 'power4.inOut' });
              if (seal) {
                tl.to(seal, { opacity: 1, scale: 1, duration: 0.28, ease: 'power2.out' }, '-=0.2');
              }
              return tl;
            },
            beforeEnter: function (data) {
              if (global.NDNavbar && typeof global.NDNavbar.closeDropdowns === 'function') {
                global.NDNavbar.closeDropdowns(true);
              }
              if (typeof global.NDDestroyPage === 'function') {
                global.NDDestroyPage();
              }
              if (global.NDLenis) {
                global.NDLenis.scrollTo(0, { immediate: true });
              } else {
                window.scrollTo(0, 0);
              }

              const nextContainer = data.next.container;
              const nextTitle = nextContainer.getAttribute('data-page-title');
              const nextPageId = nextContainer.getAttribute('data-page-id') || data.next.namespace;
              if (nextTitle) document.title = nextTitle;
              if (nextPageId) {
                document.body.setAttribute('data-page', nextPageId);
                if (global.NDNavbar) global.NDNavbar.updateActive(nextPageId);
              }
            },
            enter: function (data) {
              const nextContainer = data.next.container;
              const ns = data.next.namespace || nextContainer.getAttribute('data-barba-namespace') || 'home';

              if (typeof global.NDInitPage === 'function') {
                global.NDInitPage(ns, nextContainer);
              }

              if (reduced || !curtain) {
                return gsap.fromTo(nextContainer, { opacity: 0 }, { opacity: 1, duration: 0.3 });
              }

              const tl = gsap.timeline();
              if (seal) {
                tl.to(seal, { opacity: 0, scale: 0.85, duration: 0.2, ease: 'power2.in' });
              }
              tl.set(curtain, { transformOrigin: 'top center' })
                .to(curtain, { scaleY: 0, duration: 0.52, ease: 'power4.inOut' });
              return tl;
            },
            after: function (data) {
              if (typeof ScrollTrigger !== 'undefined') {
                ScrollTrigger.refresh();
              }
              const hash = data.next.url && data.next.url.hash;
              if (hash) {
                const cleanHash = String(hash).replace(/^#/, '');
                const target = cleanHash ? document.getElementById(cleanHash) : null;
                if (target) {
                  setTimeout(function () {
                    if (global.NDLenis) {
                      global.NDLenis.scrollTo(target, { offset: -90 });
                    } else {
                      target.scrollIntoView({ behavior: 'smooth' });
                    }
                  }, 150);
                }
              }
            }
          }
        ]
      });
    } catch (err) {
      // Fallback cleanly to standard PHP page navigation
      console.warn('Barba transition fallback active:', err);
    }
  }

  global.NDBarba = { init: initBarba };
})(window);
