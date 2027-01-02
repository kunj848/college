/**
 * Campus Activities, Events, Achievements, Gallery & Notice Board Animations & Interactions
 * Handles namespaces: events, student-activities, achievements, gallery, notices
 */
(function (global) {
  'use strict';

  let ctx = null;
  let tiltElements = [];
  let lightboxInstance = null;
  let lightboxRoot = null;
  let cleanups = [];
  let lightboxScrollPosition = 0;
  let lightboxBodyOverflow = '';
  let lightboxLenisWasRunning = false;
  let lightboxTrigger = null;

  function listen(el, evt, fn) {
    if (!el) return;
    el.addEventListener(evt, fn);
    cleanups.push(function () {
      el.removeEventListener(evt, fn);
    });
  }

  function init(container) {
    const root = container || document;
    if (lightboxInstance && lightboxRoot === root) {
      return;
    }
    cleanup();
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

    if (typeof VanillaTilt !== 'undefined' && !coarse && !reduced) {
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-activity]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, { max: 5, speed: 440, glare: true, 'max-glare': 0.12 });
      }
    }

    if (typeof GLightbox !== 'undefined' && root.querySelector('.activity-gallery-card .glightbox')) {
      lightboxRoot = root;
      root.querySelectorAll('.activity-gallery-card .glightbox').forEach(function (anchor) {
        listen(anchor, 'click', function () {
          lightboxTrigger = anchor;
        });
      });
      lightboxInstance = GLightbox({
        selector: '.activity-gallery-card .glightbox',
        touchNavigation: true,
        openEffect: 'fade',
        closeEffect: 'fade',
        slideEffect: 'slide',
        loop: true,
        onOpen: function () {
          const active = document.activeElement;
          lightboxTrigger = active && active.classList && active.classList.contains('glightbox') ? active : null;
          lightboxScrollPosition = window.scrollY;
          lightboxBodyOverflow = document.body.style.overflow;
          document.body.style.overflow = 'hidden';
          document.body.classList.add('nd-lightbox-open');
          if (global.NDLenis) {
            lightboxLenisWasRunning = typeof global.NDLenis.isStopped !== 'function' || !global.NDLenis.isStopped();
            if (lightboxLenisWasRunning && typeof global.NDLenis.stop === 'function') {
              global.NDLenis.stop();
            }
          }
        },
        onClose: function () {
          document.body.classList.remove('nd-lightbox-open');
          document.body.style.overflow = lightboxBodyOverflow;
          if (global.NDLenis) {
            if (lightboxLenisWasRunning && typeof global.NDLenis.start === 'function') {
              global.NDLenis.start();
            }
          }
          window.scrollTo(0, lightboxScrollPosition);
          if (lightboxTrigger && typeof lightboxTrigger.focus === 'function') {
            lightboxTrigger.focus({ preventScroll: true });
          }
          lightboxTrigger = null;
        }
      });
    }

    root.querySelectorAll('.activity-gallery-card__media img').forEach(function (img) {
      function markError() {
        img.closest('.activity-gallery-card__media')?.classList.add('is-image-error');
      }
      if (img.complete && img.naturalWidth === 0) {
        markError();
      } else {
        listen(img, 'error', markError);
      }
    });

    // Category filter buttons (Events, Gallery, Notices)
    const filterButtons = Array.from(root.querySelectorAll('.activity-filter-btn'));
    const filterItems = Array.from(root.querySelectorAll('[data-filter-item]'));
    const searchInput = root.querySelector('#notice-search-input');
    const emptyState = root.querySelector('#notice-empty-state');
    let activeFilter = 'all';

    function applyFilterAndSearch() {
      const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
      let visibleCount = 0;

      filterItems.forEach(function (card) {
        const itemCat = (card.getAttribute('data-filter-item') || 'all').toLowerCase();
        const searchText = (card.getAttribute('data-search-text') || card.textContent || '').toLowerCase();
        const matchCat = activeFilter === 'all' || itemCat === activeFilter;
        const matchSearch = !q || searchText.indexOf(q) !== -1;
        const show = matchCat && matchSearch;

        card.hidden = !show;
        card.classList.toggle('is-filtered-out', !show);
        if (show) {
          visibleCount++;
          if (typeof gsap !== 'undefined' && !reduced) {
            gsap.fromTo(
              card,
              { opacity: 0.35, y: 14 },
              { opacity: 1, y: 0, duration: 0.36, ease: 'power2.out', clearProps: 'transform,opacity' }
            );
          }
        }
      });

      if (emptyState) {
        emptyState.hidden = visibleCount > 0;
      }
    }

    filterButtons.forEach(function (btn) {
      listen(btn, 'click', function () {
        activeFilter = (btn.getAttribute('data-filter-target') || 'all').toLowerCase();
        filterButtons.forEach(function (other) {
          const active = other === btn;
          other.classList.toggle('is-active', active);
          other.setAttribute('aria-pressed', String(active));
        });
        applyFilterAndSearch();
      });
    });

    if (searchInput) {
      listen(searchInput, 'input', applyFilterAndSearch);
    }

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      const staggerItems = root.querySelectorAll('.activity-hero-stagger > *');
      if (staggerItems.length) {
        gsap.from(staggerItems, {
          y: 26,
          opacity: 0,
          duration: 0.8,
          stagger: 0.1,
          ease: 'power3.out',
          clearProps: 'transform,opacity'
        });
      }
    }, root);
  }

  function cleanup() {
    cleanups.forEach(function (fn) { fn(); });
    cleanups = [];
    if (ctx) {
      ctx.revert();
      ctx = null;
    }
    if (lightboxInstance && typeof lightboxInstance.destroy === 'function') {
      lightboxInstance.destroy();
      lightboxInstance = null;
    }
    lightboxRoot = null;
    tiltElements.forEach(function (el) {
      if (el && el.vanillaTilt) el.vanillaTilt.destroy();
    });
    tiltElements = [];
  }

  global.NDPageAnimations = global.NDPageAnimations || {};
  ['events', 'student-activities', 'achievements', 'gallery', 'notices'].forEach(function (ns) {
    global.NDPageAnimations[ns] = { init: init, cleanup: cleanup };
  });
})(window);
