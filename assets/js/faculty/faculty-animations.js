/**
 * N. D. Nakum Institute of Nursing & B.C.A. College
 * Public Faculty Directory & Profile Details — GSAP Cinematic Animations
 * Separate entrance (.fac-card-shell), hover/tilt (.fac-card) & zoom (.fac-card__img).
 */
(function (global) {
  'use strict';

  let ctx = null;
  let tiltCleanupFns = [];

  function animateCounters(root, reduced) {
    const counters = root.querySelectorAll('[data-fac-counter]');
    if (!counters.length) return;
    counters.forEach(function (el) {
      const target = parseInt(el.getAttribute('data-fac-counter') || '0', 10);
      if (isNaN(target) || target <= 0 || reduced || typeof gsap === 'undefined') {
        el.textContent = String(isNaN(target) ? 0 : target);
        return;
      }
      const obj = { val: 0 };
      gsap.to(obj, {
        val: target,
        duration: 1.0,
        ease: 'power2.out',
        delay: 0.2,
        onUpdate: function () {
          el.textContent = String(Math.round(obj.val));
        }
      });
    });
  }

  /**
   * Cinematic Single Faculty Featured Profile Timeline (~1.6s total)
   */
  function playSingleTimeline(shell) {
    if (!shell || typeof gsap === 'undefined') return;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    if (reduced) return;

    const card = shell.querySelector('.fac-card');
    const media = shell.querySelector('.fac-card__media');
    const img = shell.querySelector('.fac-card__img');
    const body = shell.querySelector('.fac-card__body');
    const nameEl = shell.querySelector('.fac-card__name');
    const goldRule = shell.querySelector('.fac-card__gold-rule');
    const infoItems = shell.querySelectorAll('.fac-info-item');
    const tags = shell.querySelectorAll('.fac-card__tag');
    const footer = shell.querySelector('.fac-card__footer');

    const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

    if (card) {
      tl.from(card, { opacity: 0, y: 30, scale: 0.97, duration: 0.72, clearProps: 'transform,opacity' }, 0);
    }
    if (media) {
      tl.from(media, { x: -35, opacity: 0, duration: 0.85, clearProps: 'transform,opacity' }, 0.08);
    }
    if (img) {
      tl.from(img, { scale: 1.06, duration: 0.92, clearProps: 'transform' }, 0.08);
    }
    if (body) {
      tl.from(body, { x: 35, opacity: 0, duration: 0.78, clearProps: 'transform,opacity' }, 0.14);
    }
    if (nameEl) {
      tl.from(nameEl, { yPercent: 100, duration: 0.65, clearProps: 'transform' }, 0.28);
    }
    if (goldRule) {
      tl.from(goldRule, { scaleX: 0, transformOrigin: 'left center', duration: 0.68, clearProps: 'transform' }, 0.4);
    }
    if (infoItems.length) {
      tl.from(infoItems, { y: 14, opacity: 0, duration: 0.5, stagger: 0.08, clearProps: 'transform,opacity' }, 0.46);
    }
    if (tags.length) {
      tl.from(tags, { scale: 0.9, y: 8, opacity: 0, duration: 0.42, stagger: 0.05, clearProps: 'transform,opacity' }, 0.62);
    }
    if (footer) {
      tl.from(footer, { y: 15, opacity: 0, duration: 0.48, clearProps: 'transform,opacity' }, 0.76);
    }
  }

  /**
   * Desktop-only subtle 3D tilt (max 3deg) + cursor spotlight on .fac-card
   */
  function bindCardTilt(root, reduced) {
    const finePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;
    if (reduced || !finePointer) return;

    root.querySelectorAll('[data-tilt-faculty]').forEach(function (card) {
      const onMove = function (e) {
        const rect = card.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        card.style.setProperty('--mx', x.toFixed(1) + 'px');
        card.style.setProperty('--my', y.toFixed(1) + 'px');
        const rx = ((y / rect.height) - 0.5) * -5.4; // max ~2.7deg
        const ry = ((x / rect.width) - 0.5) * 5.4;
        card.style.transform = 'perspective(1200px) rotateX(' + rx.toFixed(2) + 'deg) rotateY(' + ry.toFixed(2) + 'deg) translateY(-6px) scale(1.012)';
      };
      const onLeave = function () {
        card.style.transform = '';
      };
      card.addEventListener('pointermove', onMove);
      card.addEventListener('pointerleave', onLeave);
      tiltCleanupFns.push(function () {
        card.removeEventListener('pointermove', onMove);
        card.removeEventListener('pointerleave', onLeave);
        card.style.transform = '';
      });
    });
  }

  function initDirectory(container) {
    cleanup();
    const root = container || document;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();

    if (global.NDFacultyFilter) global.NDFacultyFilter.init(root);
    if (global.NDFacultyProfile) global.NDFacultyProfile.init(root);

    animateCounters(root, reduced);
    bindCardTilt(root, reduced);

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      const heroItems = root.querySelectorAll('.fac-hero-anim');
      if (heroItems.length) {
        gsap.from(heroItems, {
          y: 26,
          opacity: 0,
          duration: 0.8,
          stagger: 0.08,
          ease: 'power3.out',
          clearProps: 'transform,opacity'
        });
      }

      const bgImg = root.querySelector('.fac-hero__bg-img');
      if (bgImg && typeof ScrollTrigger !== 'undefined') {
        gsap.to(bgImg, {
          yPercent: 8,
          ease: 'none',
          scrollTrigger: {
            trigger: root.querySelector('.fac-hero'),
            start: 'top top',
            end: 'bottom top',
            scrub: 0.6
          }
        });
      }

      const grid = root.querySelector('[data-faculty-grid]');
      if (!grid) return;

      const visibleShells = Array.from(grid.querySelectorAll('.fac-card-shell:not(.is-hidden)'));
      if (visibleShells.length === 1 && grid.classList.contains('faculty-layout--single')) {
        if (typeof ScrollTrigger !== 'undefined') {
          ScrollTrigger.create({
            trigger: visibleShells[0],
            start: 'top 88%',
            once: true,
            onEnter: function () { playSingleTimeline(visibleShells[0]); }
          });
        } else {
          playSingleTimeline(visibleShells[0]);
        }
      } else if (visibleShells.length > 1) {
        gsap.from(visibleShells, {
          y: 30,
          opacity: 0,
          scale: 0.96,
          duration: 0.65,
          stagger: 0.1,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: typeof ScrollTrigger !== 'undefined' ? {
            trigger: grid,
            start: 'top 86%',
            once: true
          } : undefined
        });
      }
    }, root);
  }

  function initDetails(container) {
    cleanup();
    const root = container || document;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      const heroItems = root.querySelectorAll('.fac-detail-anim');
      if (heroItems.length) {
        gsap.from(heroItems, {
          y: 24,
          opacity: 0,
          duration: 0.8,
          stagger: 0.08,
          ease: 'power3.out',
          clearProps: 'transform,opacity'
        });
      }
      const lines = root.querySelectorAll('.fac-timeline__line');
      if (lines.length && typeof ScrollTrigger !== 'undefined') {
        lines.forEach(function (line) {
          gsap.from(line, {
            scaleY: 0,
            transformOrigin: 'top center',
            duration: 0.9,
            ease: 'power2.out',
            scrollTrigger: { trigger: line.parentElement, start: 'top 84%', once: true }
          });
        });
      }
      const panels = root.querySelectorAll('.fac-panel');
      if (panels.length && typeof ScrollTrigger !== 'undefined') {
        gsap.from(panels, {
          y: 22,
          opacity: 0,
          duration: 0.6,
          stagger: 0.07,
          ease: 'power2.out',
          clearProps: 'transform,opacity',
          scrollTrigger: { trigger: root.querySelector('.fac-detail-layout') || panels[0], start: 'top 88%', once: true }
        });
      }
    }, root);
  }

  function cleanup() {
    if (ctx) {
      ctx.revert();
      ctx = null;
    }
    if (global.NDFacultyFilter) global.NDFacultyFilter.cleanup();
    if (global.NDFacultyProfile) global.NDFacultyProfile.cleanup();
    tiltCleanupFns.forEach(function (fn) {
      try { fn(); } catch (e) {}
    });
    tiltCleanupFns = [];
  }

  global.NDFacultyPlaySingle = playSingleTimeline;
  global.NDPageAnimations = global.NDPageAnimations || {};
  global.NDPageAnimations.faculty = { init: initDirectory, cleanup: cleanup };
  global.NDPageAnimations['faculty-details'] = { init: initDetails, cleanup: cleanup };
})(window);
