/**
 * Page: Principal's Desk Animations
 * Cinematic Architectural Reveal, Parallax Scrub, Reading Progress & Signature Draw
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

    if (typeof VanillaTilt !== 'undefined' && !coarse && !reduced) {
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-principal]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, {
          max: 4,
          speed: 520,
          glare: true,
          'max-glare': 0.12,
          perspective: 1100
        });
      }
    }

    if (typeof gsap === 'undefined' || reduced) return;

    ctx = gsap.context(function () {
      // 1. Hero Entrance Choreography
      const heroItems = root.querySelectorAll('.principal-hero-stagger > *');
      if (heroItems.length) {
        gsap.from(heroItems, {
          y: 28,
          opacity: 0,
          duration: 0.85,
          stagger: 0.09,
          ease: 'power3.out',
          clearProps: 'transform,opacity'
        });
      }

      const heroRule = root.querySelector('.prin-hero__rule');
      if (heroRule) {
        gsap.from(heroRule, {
          scaleX: 0,
          duration: 0.9,
          delay: 0.25,
          ease: 'power3.out',
          clearProps: 'transform'
        });
      }

      const portraitStage = root.querySelector('.prin-portrait-stage');
      if (portraitStage) {
        gsap.from(portraitStage, {
          y: 36,
          scale: 0.95,
          opacity: 0,
          duration: 1.0,
          delay: 0.18,
          ease: 'power3.out',
          clearProps: 'transform,opacity'
        });
      }

      const plate = root.querySelector('.prin-portrait-plate');
      if (plate) {
        gsap.from(plate, {
          y: 18,
          opacity: 0,
          duration: 0.75,
          delay: 0.55,
          ease: 'power2.out',
          clearProps: 'transform,opacity'
        });
      }

      const chip = root.querySelector('.prin-portrait-chip');
      if (chip) {
        gsap.from(chip, {
          x: 20,
          opacity: 0,
          duration: 0.7,
          delay: 0.62,
          ease: 'power2.out',
          clearProps: 'transform,opacity'
        });
      }

      // 2. Parallax Backgrounds
      const heroSection = root.querySelector('.prin-hero');
      const heroBg = root.querySelector('.prin-hero__bg-img');
      if (heroSection && heroBg && typeof ScrollTrigger !== 'undefined') {
        gsap.to(heroBg, {
          yPercent: 12,
          ease: 'none',
          scrollTrigger: {
            trigger: heroSection,
            start: 'top top',
            end: 'bottom top',
            scrub: true
          }
        });
      }

      const quoteBand = root.querySelector('.prin-quote-band');
      const quoteBg = root.querySelector('.prin-quote-band__bg');
      if (quoteBand && quoteBg && typeof ScrollTrigger !== 'undefined') {
        gsap.to(quoteBg, {
          yPercent: 10,
          ease: 'none',
          scrollTrigger: {
            trigger: quoteBand,
            start: 'top bottom',
            end: 'bottom top',
            scrub: true
          }
        });
      }

      // 3. Quote Card Reveal
      const quoteCard = root.querySelector('.prin-quote-card');
      if (quoteCard && typeof ScrollTrigger !== 'undefined') {
        gsap.from(quoteCard, {
          y: 30,
          scale: 0.97,
          opacity: 0,
          duration: 0.85,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: quoteCard,
            start: 'top 84%',
            once: true
          }
        });
      }

      // 4. Letter Reading Progress Rail
      const letterSheet = root.querySelector('.prin-letter-sheet');
      const readingFill = root.querySelector('.prin-reading-fill');
      if (letterSheet && readingFill && typeof ScrollTrigger !== 'undefined') {
        gsap.fromTo(
          readingFill,
          { scaleY: 0 },
          {
            scaleY: 1,
            ease: 'none',
            scrollTrigger: {
              trigger: letterSheet,
              start: 'top 78%',
              end: 'bottom 68%',
              scrub: 0.25
            }
          }
        );
      }

      // 5. Letter Paragraphs Stagger
      const paragraphs = root.querySelectorAll('.principal-letter-body p');
      if (paragraphs.length && letterSheet && typeof ScrollTrigger !== 'undefined') {
        gsap.from(paragraphs, {
          y: 18,
          opacity: 0,
          duration: 0.72,
          stagger: 0.12,
          ease: 'power2.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: letterSheet,
            start: 'top 80%',
            once: true
          }
        });
      }

      // 6. Signature Calligraphy Flourish Draw
      const sigPath = root.querySelector('.prin-sig-path');
      const sigContainer = root.querySelector('.prin-letter__signature');
      if (sigPath && sigContainer && typeof sigPath.getTotalLength === 'function' && typeof ScrollTrigger !== 'undefined') {
        const len = sigPath.getTotalLength();
        gsap.set(sigPath, { strokeDasharray: len, strokeDashoffset: len });
        gsap.to(sigPath, {
          strokeDashoffset: 0,
          duration: 1.25,
          ease: 'power2.out',
          scrollTrigger: {
            trigger: sigContainer,
            start: 'top 88%',
            once: true
          }
        });
      }

      // 7. Sidebar Dossier Cards
      const sideCards = root.querySelectorAll('.prin-side-card');
      if (sideCards.length && typeof ScrollTrigger !== 'undefined') {
        gsap.from(sideCards, {
          y: 26,
          opacity: 0,
          duration: 0.75,
          stagger: 0.12,
          ease: 'power2.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: root.querySelector('.prin-sidebar') || sideCards[0],
            start: 'top 82%',
            once: true
          }
        });
      }

      // 8. Wing Principal Cards
      const wingCards = root.querySelectorAll('.prin-wing-card');
      if (wingCards.length && typeof ScrollTrigger !== 'undefined') {
        gsap.from(wingCards, {
          y: 28,
          opacity: 0,
          duration: 0.8,
          stagger: 0.12,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: root.querySelector('.prin-wings-grid') || wingCards[0],
            start: 'top 84%',
            once: true
          }
        });
      }

      // 9. Closing CTA Reveal
      const ctaCard = root.querySelector('.prin-cta-card');
      if (ctaCard && typeof ScrollTrigger !== 'undefined') {
        gsap.from(ctaCard, {
          y: 28,
          opacity: 0,
          duration: 0.85,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: ctaCard,
            start: 'top 86%',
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
    tiltElements.forEach(function (el) {
      if (el && el.vanillaTilt) el.vanillaTilt.destroy();
    });
    tiltElements = [];
  }

  global.NDPageAnimations = global.NDPageAnimations || {};
  global.NDPageAnimations.principal = { init: init, cleanup: cleanup };
})(window);
