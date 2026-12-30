/**
 * Page 03: Academics Animations
 * Coordinates Hero, 7-Step Academic Experience + Three.js Knowledge Book,
 * Card Entrances, Multi-Layer Parallax & Barba-safe Cleanup.
 */
(function (global) {
  'use strict';

  let ctx = null;
  let tiltElements = [];

  function init(container) {
    cleanup();
    const root = container || document;
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    const isDesktop = window.innerWidth >= 1024;
    const isMobile = window.innerWidth <= 768;

    const expSection = root.querySelector('.academic-experience');
    const goldSweep = root.querySelector('.acad-gold-sweep');

    // Initialize Bounded GLB Book Stage & Interaction Controllers
    if (expSection) {
      if (global.NDBookScene) {
        global.NDBookScene.init(expSection);
      }
      if (global.NDBookInteraction) {
        global.NDBookInteraction.init(expSection);
      }
    }

    // Gentle 3deg VanillaTilt only on desktop fine pointers (outer wrapper holds GSAP entrance)
    if (typeof VanillaTilt !== 'undefined' && !coarse && !reduced && isDesktop) {
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-academic]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, {
          max: 3,
          speed: 520,
          glare: true,
          'max-glare': 0.08,
          perspective: 1200
        });
      }
    }

    if (typeof gsap === 'undefined' || reduced) {
      if (goldSweep) goldSweep.classList.add('is-swept');
      return;
    }

    if (typeof ScrollTrigger !== 'undefined') {
      gsap.registerPlugin(ScrollTrigger);
    }

    ctx = gsap.context(function () {
      // 1. Existing Hero Animations (Preserved)
      const heroItems = root.querySelectorAll('.academics-hero-stagger > *');
      if (heroItems.length) {
        gsap.from(heroItems, {
          y: 26,
          opacity: 0,
          duration: 0.8,
          stagger: 0.11,
          ease: 'power3.out',
          clearProps: 'transform,opacity'
        });
      }

      // 2. 7-Step Academic Experience ScrollTrigger Sequence
      if (expSection && typeof ScrollTrigger !== 'undefined') {
        const tl = gsap.timeline({
          scrollTrigger: {
            trigger: expSection,
            start: 'top 78%',
            once: true
          }
        });

        // Step 01: Eyebrow label
        const kicker = expSection.querySelector('.acad-kicker');
        if (kicker) {
          tl.from(kicker, {
            x: -20,
            opacity: 0,
            letterSpacing: '0.28em',
            duration: 0.6,
            ease: 'power3.out',
            clearProps: 'transform,opacity,letterSpacing'
          }, 0);
        }

        // Step 02: Masked main heading
        const maskLines = expSection.querySelectorAll('.acad-mask-inner');
        if (maskLines.length) {
          tl.from(maskLines, {
            yPercent: 105,
            opacity: 0,
            duration: 0.9,
            stagger: 0.12,
            ease: 'power4.out',
            clearProps: 'transform,opacity'
          }, 0.12);
        }

        // Step 03: One-time champagne gold light sweep
        if (goldSweep) {
          tl.call(function () {
            goldSweep.classList.add('is-swept');
          }, null, 0.82);
        }

        // Step 04: Decorative golden line draw
        const rule = expSection.querySelector('.acad-rule');
        if (rule) {
          tl.from(rule, {
            scaleX: 0,
            duration: 0.75,
            ease: 'power3.out',
            clearProps: 'transform'
          }, 0.38);
        }

        // Step 05: Description & controls
        const leadAndCtrl = expSection.querySelectorAll('.acad-lead, .acad-controls');
        if (leadAndCtrl.length) {
          tl.from(leadAndCtrl, {
            y: 15,
            opacity: 0,
            duration: 0.7,
            stagger: 0.1,
            ease: 'power2.out',
            clearProps: 'transform,opacity'
          }, 0.45);
        }

        // Step 06: Book stage gentle entrance
        const bookStage = expSection.querySelector('.acad-book-stage');
        if (bookStage) {
          tl.from(bookStage, {
            y: 26,
            scale: 0.96,
            opacity: 0,
            duration: 0.85,
            ease: 'power3.out',
            clearProps: 'transform,opacity'
          }, 0.25);
        }

        // Step 07: Department card outer slots (zero conflict with inner hover/tilt)
        const slots = expSection.querySelectorAll('.acad-card-slot');
        if (slots[0]) {
          tl.from(slots[0], {
            x: isMobile ? 0 : -40,
            y: isMobile ? 22 : 0,
            scale: 0.97,
            opacity: 0,
            duration: 0.9,
            ease: 'power3.out',
            clearProps: 'transform,opacity'
          }, 0.5);
        }
        if (slots[1]) {
          tl.from(slots[1], {
            x: isMobile ? 0 : 40,
            y: isMobile ? 22 : 0,
            scale: 0.97,
            opacity: 0,
            duration: 0.9,
            ease: 'power3.out',
            clearProps: 'transform,opacity'
          }, 0.62);
        }

        // Subtle inner card content stagger
        expSection.querySelectorAll('.acad-dept-card').forEach(function (card, idx) {
          const items = card.querySelectorAll('.acad-card-stagger');
          if (!items.length) return;
          tl.from(items, {
            y: 12,
            opacity: 0,
            duration: 0.55,
            stagger: 0.08,
            ease: 'power2.out',
            clearProps: 'transform,opacity'
          }, 0.75 + idx * 0.12);
        });

        // Multi-layer scroll parallax + camera depth sync
        const gridPattern = expSection.querySelector('.academic-grid-pattern');
        if (gridPattern) {
          gsap.to(gridPattern, {
            yPercent: 8,
            ease: 'none',
            scrollTrigger: {
              trigger: expSection,
              start: 'top bottom',
              end: 'bottom top',
              scrub: 0.4
            }
          });
        }

        ScrollTrigger.create({
          trigger: expSection,
          start: 'top bottom',
          end: 'bottom top',
          scrub: true,
          onUpdate: function (self) {
            if (global.NDBookScene) {
              global.NDBookScene.setScrollDepth(self.progress);
            }
          }
        });
      }

      // 3. Existing Four-Stage Journey Animations (Preserved)
      const journeySteps = root.querySelectorAll('.academic-journey-step');
      if (journeySteps.length) {
        gsap.from(journeySteps, {
          y: 30,
          opacity: 0,
          duration: 0.75,
          stagger: 0.14,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: root.querySelector('.academic-journey-grid') || journeySteps[0],
            start: 'top 84%',
            once: true
          }
        });
      }
    }, root);
  }

  function cleanup() {
    if (ctx) {
      ctx.revert();
      ctx = null;
    }
    if (global.NDBookInteraction) {
      global.NDBookInteraction.cleanup();
    }
    if (global.NDBookScene) {
      global.NDBookScene.dispose();
    }
    tiltElements.forEach(function (el) {
      if (el && el.vanillaTilt) el.vanillaTilt.destroy();
    });
    tiltElements = [];
  }

  global.NDPageAnimations = global.NDPageAnimations || {};
  global.NDPageAnimations.academics = { init: init, cleanup: cleanup };
})(window);
