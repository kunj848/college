/**
 * Page: Principal's Desk — Premium GSAP & ScrollTrigger Choreography
 * Barba-safe lifecycle (init / cleanup), GPU-friendly transforms, reduced-motion aware.
 * Reuses existing GSAP 3, ScrollTrigger, and VanillaTilt instances loaded globally.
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

    // Gentle 3D tilt (max 3deg) only on desktop fine pointers
    if (typeof VanillaTilt !== 'undefined' && !coarse && !reduced && isDesktop) {
      tiltElements = Array.from(root.querySelectorAll('[data-tilt-principal]'));
      if (tiltElements.length) {
        VanillaTilt.init(tiltElements, {
          max: 3,
          speed: 550,
          glare: true,
          'max-glare': 0.08,
          perspective: 1200,
          scale: 1.01
        });
      }
    }

    const goldSweep = root.querySelector('.prin-gold-sweep');
    if (typeof gsap === 'undefined' || reduced) {
      if (goldSweep) goldSweep.classList.add('is-swept');
      return;
    }

    ctx = gsap.context(function () {
      // 1. Background image smooth reveal + one-time slow cinematic zoom (max scale 1.06)
      const heroBg = root.querySelector('.prin-hero__bg-img');
      const heroSection = root.querySelector('.prin-hero');
      if (heroBg) {
        gsap.fromTo(
          heroBg,
          { opacity: 0.72, scale: 1.0 },
          { opacity: 1, scale: 1.06, duration: 8.5, ease: 'sine.out' }
        );
        if (heroSection && typeof ScrollTrigger !== 'undefined') {
          gsap.to(heroBg, {
            yPercent: 10,
            ease: 'none',
            scrollTrigger: {
              trigger: heroSection,
              start: 'top top',
              end: 'bottom top',
              scrub: 0.4
            }
          });
        }
      }

      // 2. Hero Typography Choreography (Orange-marked section)
      const kicker = root.querySelector('.prin-kicker');
      if (kicker) {
        gsap.from(kicker, {
          x: -25,
          opacity: 0,
          duration: 0.65,
          ease: 'power3.out',
          clearProps: 'transform,opacity'
        });
      }

      const maskLines = root.querySelectorAll('.prin-mask-inner');
      if (maskLines.length) {
        gsap.from(maskLines, {
          y: 35,
          opacity: 0,
          duration: 0.82,
          stagger: 0.12,
          delay: 0.12,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          onComplete: function () {
            if (goldSweep) goldSweep.classList.add('is-swept');
          }
        });
      }

      const heroRule = root.querySelector('.prin-hero__rule');
      if (heroRule) {
        gsap.from(heroRule, {
          scaleX: 0,
          duration: 0.8,
          delay: 0.36,
          ease: 'power3.out',
          clearProps: 'transform'
        });
      }

      const identityAndDesc = root.querySelectorAll('.prin-hero__identity, .prin-hero__desc');
      if (identityAndDesc.length) {
        gsap.from(identityAndDesc, {
          y: 18,
          opacity: 0,
          duration: 0.65,
          stagger: 0.1,
          delay: 0.42,
          ease: 'power2.out',
          clearProps: 'transform,opacity'
        });
      }

      const heroActions = root.querySelector('.prin-hero__actions');
      if (heroActions) {
        gsap.from(heroActions, {
          y: 16,
          opacity: 0,
          duration: 0.62,
          delay: 0.58,
          ease: 'power2.out',
          clearProps: 'transform,opacity'
        });
      }

      // 3. Hero Card Entrance + Subtle Internal Text Reveal (Red-marked area)
      const heroCard = root.querySelector('.prin-hero-card');
      if (heroCard) {
        gsap.from(heroCard, {
          y: 30,
          scale: 0.97,
          opacity: 0,
          duration: 0.8,
          delay: 0.22,
          ease: 'power3.out',
          clearProps: 'transform,opacity'
        });

        const hQuoteIcon = heroCard.querySelector('.prin-card-quote-icon');
        if (hQuoteIcon) {
          gsap.from(hQuoteIcon, {
            scale: 0.86,
            opacity: 0,
            duration: 0.55,
            delay: 0.48,
            ease: 'power2.out',
            clearProps: 'transform,opacity'
          });
        }

        const hCardHeading = heroCard.querySelector('.prin-card-heading');
        if (hCardHeading) {
          gsap.from(hCardHeading, {
            y: 12,
            opacity: 0,
            duration: 0.6,
            delay: 0.52,
            ease: 'power2.out',
            clearProps: 'transform,opacity'
          });
        }

        const hCardLines = heroCard.querySelectorAll('.prin-card-line');
        if (hCardLines.length) {
          gsap.from(hCardLines, {
            y: 10,
            opacity: 0,
            duration: 0.6,
            stagger: 0.08,
            delay: 0.58,
            ease: 'power2.out',
            clearProps: 'transform,opacity'
          });
        }
      }

      // 4. Below-fold Glass Cards Entrance + Text Reveal
      const scrollCards = root.querySelectorAll('.prin-profile-card, .prin-wing-profile');
      if (typeof ScrollTrigger !== 'undefined') {
        scrollCards.forEach(function (card) {
          gsap.from(card, {
            y: 30,
            scale: 0.97,
            opacity: 0,
            duration: 0.8,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: card,
              start: 'top 86%',
              once: true
            }
          });

          const innerLines = card.querySelectorAll('.prin-card-heading, .prin-card-line');
          if (innerLines.length) {
            gsap.from(innerLines, {
              y: 12,
              opacity: 0,
              duration: 0.6,
              stagger: 0.08,
              delay: 0.16,
              ease: 'power2.out',
              clearProps: 'transform,opacity',
              scrollTrigger: {
                trigger: card,
                start: 'top 84%',
                once: true
              }
            });
          }
        });
      }

      // 5. Reading Progress Rail & Message Paragraphs
      const msgCard = root.querySelector('.prin-message-card');
      const readingFill = root.querySelector('.prin-reading-fill');
      if (msgCard && readingFill && typeof ScrollTrigger !== 'undefined') {
        gsap.fromTo(
          readingFill,
          { scaleY: 0 },
          {
            scaleY: 1,
            ease: 'none',
            scrollTrigger: {
              trigger: msgCard,
              start: 'top 80%',
              end: 'bottom 68%',
              scrub: 0.25
            }
          }
        );
      }

      const msgParas = root.querySelectorAll('.prin-message-card .prin-salutation, .prin-message-card .prin-message-body p');
      if (msgParas.length && msgCard && typeof ScrollTrigger !== 'undefined') {
        gsap.from(msgParas, {
          y: 16,
          opacity: 0,
          duration: 0.68,
          stagger: 0.09,
          ease: 'power2.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: msgCard,
            start: 'top 82%',
            once: true
          }
        });
      }

      // Signature calligraphy stroke draw
      const sigPath = root.querySelector('.prin-sig-path');
      const sigRow = root.querySelector('.prin-signature-row');
      if (sigPath && sigRow && typeof sigPath.getTotalLength === 'function' && typeof ScrollTrigger !== 'undefined') {
        const len = sigPath.getTotalLength();
        gsap.set(sigPath, { strokeDasharray: len, strokeDashoffset: len });
        gsap.to(sigPath, {
          strokeDashoffset: 0,
          duration: 1.15,
          ease: 'power2.out',
          scrollTrigger: {
            trigger: sigRow,
            start: 'top 88%',
            once: true
          }
        });
      }

      // 6. Wing Editorial Letters
      const wingLetters = root.querySelectorAll('.prin-wing-letter');
      if (typeof ScrollTrigger !== 'undefined') {
        wingLetters.forEach(function (letter) {
          const items = letter.querySelectorAll('.prin-wing-quote, .prin-salutation, .prin-message-body p, .prin-sig-name');
          if (!items.length) return;
          gsap.from(items, {
            y: 14,
            opacity: 0,
            duration: 0.64,
            stagger: 0.08,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: letter,
              start: 'top 84%',
              once: true
            }
          });
        });
      }

      // 7. Closing CTA Band Reveal
      const ctaCard = root.querySelector('.prin-cta-card');
      if (ctaCard && typeof ScrollTrigger !== 'undefined') {
        gsap.from(ctaCard, {
          y: 26,
          scale: 0.98,
          opacity: 0,
          duration: 0.78,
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
