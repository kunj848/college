/**
 * Page: Management & Trust Animations
 * Preserves hero & governance animations and runs the 9-step Shivshakti Education Trust
 * center sequence, SVG connection draws, and Left/Right institution card choreography.
 * Barba-safe (init / cleanup) with prefers-reduced-motion support.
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

    if (typeof VanillaTilt !== 'undefined' && !coarse && !reduced && isDesktop) {
      const legacyTilt = Array.from(root.querySelectorAll('[data-tilt-management]'));
      if (legacyTilt.length) {
        VanillaTilt.init(legacyTilt, { max: 5, speed: 440, glare: true, 'max-glare': 0.1 });
      }

      const instTilt = Array.from(root.querySelectorAll('[data-tilt-inst]'));
      if (instTilt.length) {
        VanillaTilt.init(instTilt, {
          max: 3,
          speed: 520,
          glare: true,
          'max-glare': 0.08,
          perspective: 1200,
          scale: 1.01
        });
      }

      tiltElements = legacyTilt.concat(instTilt);
    }

    const showcase = root.querySelector('.management-trust-showcase');
    const goldSweep = root.querySelector('.mts-gold-sweep');

    if (typeof gsap === 'undefined' || reduced) {
      if (goldSweep) goldSweep.classList.add('is-swept');
      if (showcase) showcase.classList.add('is-connected');
      return;
    }

    if (typeof ScrollTrigger !== 'undefined') {
      gsap.registerPlugin(ScrollTrigger);
    }

    ctx = gsap.context(function () {
      // 1. Existing Hero Animations (Preserved)
      const heroItems = root.querySelectorAll('.management-hero-stagger > *');
      if (heroItems.length) {
        gsap.from(heroItems, {
          y: 28,
          opacity: 0,
          duration: 0.85,
          stagger: 0.1,
          ease: 'power3.out',
          clearProps: 'transform,opacity'
        });
      }

      const heroPillars = root.querySelectorAll('.management-hero-pillar');
      if (heroPillars.length) {
        gsap.from(heroPillars, {
          y: 16,
          opacity: 0,
          duration: 0.55,
          stagger: 0.08,
          delay: 0.35,
          ease: 'power2.out',
          clearProps: 'transform,opacity'
        });
      }

      const heroPortrait = root.querySelector('.management-hero-portrait');
      if (heroPortrait) {
        gsap.fromTo(
          heroPortrait,
          { clipPath: 'inset(10% 0% 10% 0% round 18px)', scale: 0.94, opacity: 0 },
          {
            clipPath: 'inset(0% 0% 0% 0% round 18px)',
            scale: 1,
            opacity: 1,
            duration: 1.05,
            delay: 0.18,
            ease: 'power3.out',
            clearProps: 'clipPath,transform,opacity'
          }
        );
      }

      // 2. Three-Column Educational Trust Showcase (9-Step Synchronized Timeline)
      if (showcase) {
        const connPaths = showcase.querySelectorAll('.mts-conn-path');
        const connNodes = showcase.querySelectorAll('.mts-conn-node');

        if (!isMobile && connPaths.length) {
          connPaths.forEach(function (p) {
            if (typeof p.getTotalLength === 'function') {
              const len = p.getTotalLength();
              gsap.set(p, { strokeDasharray: len, strokeDashoffset: len });
            }
          });
          if (connNodes.length) {
            gsap.set(connNodes, { scale: 0, opacity: 0, transformOrigin: 'center center' });
          }
        }

        const tl = gsap.timeline({
          scrollTrigger: {
            trigger: showcase,
            start: 'top 78%',
            once: true
          }
        });

        // ANIMATION 01 — Academic Icon
        const trustIcon = showcase.querySelector('.mts-trust-icon');
        if (trustIcon) {
          tl.from(trustIcon, {
            scale: 0.8,
            opacity: 0,
            duration: 0.7,
            ease: 'power3.out',
            clearProps: 'transform,opacity'
          }, 0);
        }

        // ANIMATION 02 — Top Label ("OUR EDUCATIONAL LEGACY")
        const legacyLabel = showcase.querySelector('.mts-legacy-label');
        if (legacyLabel) {
          tl.from(legacyLabel, {
            letterSpacing: '0.3em',
            y: 12,
            opacity: 0,
            duration: 0.6,
            ease: 'power2.out',
            clearProps: 'letterSpacing,transform,opacity'
          }, 0.12);
        }

        // ANIMATION 03 — Golden Divider (center-out)
        const divider = showcase.querySelector('.mts-gold-divider');
        if (divider) {
          tl.from(divider, {
            scaleX: 0,
            transformOrigin: 'center center',
            duration: 0.8,
            ease: 'power3.out',
            clearProps: 'transform'
          }, 0.24);
        }

        // ANIMATION 04 — Trust Name ("Shivshakti Education Trust") masked reveal
        const trustLines = showcase.querySelectorAll('.mts-trust-heading .mts-mask-inner');
        if (trustLines.length) {
          tl.from(trustLines, {
            yPercent: 105,
            opacity: 0,
            duration: 0.9,
            stagger: 0.12,
            ease: 'power4.out',
            clearProps: 'transform,opacity'
          }, 0.34);
        }

        // ANIMATION 05 — Subtle one-time golden light sweep
        if (goldSweep) {
          tl.call(function () {
            goldSweep.classList.add('is-swept');
          }, null, 1.05);
        }

        const trustSub = showcase.querySelector('.mts-trust-sub');
        if (trustSub) {
          tl.from(trustSub, {
            y: 10,
            opacity: 0,
            duration: 0.55,
            ease: 'power2.out',
            clearProps: 'transform,opacity'
          }, 0.85);
        }

        // ANIMATION 06 — Management Label
        const mgmtLabel = showcase.querySelector('.mts-mgmt-label');
        if (mgmtLabel) {
          tl.from(mgmtLabel, {
            y: 15,
            opacity: 0,
            duration: 0.6,
            ease: 'power2.out',
            clearProps: 'transform,opacity'
          }, 1.02);
        }

        // ANIMATION 07 — Management Name ("Shri V. D. Nakum") word-by-word + underline
        const mgmtWords = showcase.querySelectorAll('.mts-mgmt-name .mts-word');
        if (mgmtWords.length) {
          tl.from(mgmtWords, {
            y: 14,
            opacity: 0,
            duration: 0.85,
            stagger: 0.08,
            ease: 'power3.out',
            clearProps: 'transform,opacity'
          }, 1.15);
        }

        const mgmtLine = showcase.querySelector('.mts-mgmt-underline');
        if (mgmtLine) {
          tl.from(mgmtLine, {
            scaleX: 0,
            transformOrigin: 'center center',
            duration: 0.75,
            ease: 'power3.out',
            clearProps: 'transform'
          }, 1.48);
        }

        // ANIMATION 08 — Inspirational Tagline (3 staggered lines)
        const taglineLines = showcase.querySelectorAll('.mts-tagline-line');
        if (taglineLines.length) {
          tl.from(taglineLines, {
            y: 16,
            opacity: 0,
            duration: 0.65,
            stagger: 0.18,
            ease: 'power2.out',
            clearProps: 'transform,opacity'
          }, 1.56);
        }

        // ANIMATION 09 — Supporting Description
        const supportMsg = showcase.querySelector('.mts-support-msg');
        if (supportMsg) {
          tl.from(supportMsg, {
            y: 12,
            opacity: 0,
            duration: 0.7,
            ease: 'power2.out',
            clearProps: 'transform,opacity'
          }, 2.15);
        }

        // Institution Card Entrances (Left -45px / Right +45px on desktop)
        const schoolCard = showcase.querySelector('.mts-inst-card--school');
        if (schoolCard) {
          tl.from(schoolCard, {
            x: isMobile ? 0 : -45,
            y: isMobile ? 24 : 0,
            scale: 0.97,
            opacity: 0,
            duration: 0.9,
            ease: 'power3.out',
            clearProps: 'transform,opacity'
          }, 0.25);

          const schoolItems = schoolCard.querySelectorAll('.mts-stagger-item');
          if (schoolItems.length) {
            tl.from(schoolItems, {
              y: 12,
              opacity: 0,
              duration: 0.55,
              stagger: 0.08,
              ease: 'power2.out',
              clearProps: 'transform,opacity'
            }, 0.65);
          }
        }

        const collegeCard = showcase.querySelector('.mts-inst-card--college');
        if (collegeCard) {
          tl.from(collegeCard, {
            x: isMobile ? 0 : 45,
            y: isMobile ? 24 : 0,
            scale: 0.97,
            opacity: 0,
            duration: 0.9,
            ease: 'power3.out',
            clearProps: 'transform,opacity'
          }, 0.35);

          const collegeItems = collegeCard.querySelectorAll('.mts-stagger-item');
          if (collegeItems.length) {
            tl.from(collegeItems, {
              y: 12,
              opacity: 0,
              duration: 0.55,
              stagger: 0.08,
              ease: 'power2.out',
              clearProps: 'transform,opacity'
            }, 0.75);
          }
        }

        // SVG Connecting Paths Draw + Traveling Light Pulse Activation
        if (!isMobile && connPaths.length) {
          tl.to(connPaths, {
            strokeDashoffset: 0,
            duration: 1.1,
            stagger: 0.14,
            ease: 'power2.inOut'
          }, 0.75);

          if (connNodes.length) {
            tl.to(connNodes, {
              scale: 1,
              opacity: 1,
              duration: 0.45,
              stagger: 0.08,
              ease: 'back.out(1.6)'
            }, 1.35);
          }

          tl.call(function () {
            showcase.classList.add('is-connected');
          }, null, 1.95);
        }
      }

      // 3. Existing Governance Principles Animations (Preserved)
      const nums = root.querySelectorAll('.governance-num');
      if (nums.length) {
        gsap.from(nums, {
          y: 14,
          opacity: 0,
          scale: 0.88,
          duration: 0.65,
          stagger: 0.12,
          ease: 'back.out(1.4)',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: '.governance-principles-grid',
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
  global.NDPageAnimations.management = { init: init, cleanup: cleanup };
})(window);
