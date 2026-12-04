/**
 * Shared GSAP Animation Presets & Utilities
 * Provides reusable data-animate presets with gsap.context() isolation & full cleanup.
 */
(function (global) {
  'use strict';

  let sharedCtx = null;

  function isReducedMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function splitHeadingChars(el) {
    if (!el || el.dataset.splitDone === '1') return [];
    const text = el.textContent.trim();
    if (!text) return [];
    el.setAttribute('aria-label', text);
    el.textContent = '';
    const chars = [];
    text.split(' ').forEach(function (word, wIdx, words) {
      const wordSpan = document.createElement('span');
      wordSpan.style.display = 'inline-block';
      wordSpan.style.whiteSpace = 'nowrap';
      Array.from(word).forEach(function (ch) {
        const wrap = document.createElement('span');
        wrap.className = 'split-char-wrap';
        const inner = document.createElement('span');
        inner.className = 'split-char';
        inner.textContent = ch;
        wrap.appendChild(inner);
        wordSpan.appendChild(wrap);
        chars.push(inner);
      });
      el.appendChild(wordSpan);
      if (wIdx < words.length - 1) {
        el.appendChild(document.createTextNode(' '));
      }
    });
    el.dataset.splitDone = '1';
    return chars;
  }

  function initSharedAnimations(scope) {
    cleanup();
    if (typeof gsap === 'undefined' || isReducedMotion()) return;
    if (typeof ScrollTrigger !== 'undefined') {
      gsap.registerPlugin(ScrollTrigger);
    }

    const root = scope || document;

    sharedCtx = gsap.context(function () {
      // Fade Up
      root.querySelectorAll('[data-animate="fade-up"]').forEach(function (el) {
        gsap.from(el, {
          y: 34,
          opacity: 0,
          duration: 0.85,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: el,
            start: 'top 88%',
            once: true
          }
        });
      });

      // Reveal Left
      root.querySelectorAll('[data-animate="reveal-left"]').forEach(function (el) {
        gsap.from(el, {
          x: -44,
          opacity: 0,
          duration: 0.9,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: el,
            start: 'top 86%',
            once: true
          }
        });
      });

      // Reveal Right
      root.querySelectorAll('[data-animate="reveal-right"]').forEach(function (el) {
        gsap.from(el, {
          x: 44,
          opacity: 0,
          duration: 0.9,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: el,
            start: 'top 86%',
            once: true
          }
        });
      });

      // Image Clip-Path Mask Reveal
      root.querySelectorAll('[data-animate="image-mask"]').forEach(function (el) {
        gsap.fromTo(
          el,
          { clipPath: 'inset(0 0 100% 0)', opacity: 0.35 },
          {
            clipPath: 'inset(0 0 0% 0)',
            opacity: 1,
            duration: 1.05,
            ease: 'power4.out',
            clearProps: 'clipPath,opacity',
            scrollTrigger: {
              trigger: el,
              start: 'top 85%',
              once: true
            }
          }
        );
      });

      // Stagger Children
      root.querySelectorAll('[data-animate="stagger"]').forEach(function (container) {
        const children = container.children;
        if (!children || !children.length) return;
        gsap.from(children, {
          y: 28,
          opacity: 0,
          duration: 0.72,
          stagger: 0.1,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: container,
            start: 'top 85%',
            once: true
          }
        });
      });

      // Numeric Counter
      root.querySelectorAll('[data-animate="counter"]').forEach(function (el) {
        const rawTarget = el.getAttribute('data-target');
        const num = parseFloat(rawTarget);
        if (Number.isNaN(num)) return;
        const suffix = el.getAttribute('data-suffix') || '';
        const pad = el.getAttribute('data-pad') === '2';
        const state = { val: 0 };
        gsap.to(state, {
          val: num,
          duration: 1.5,
          ease: 'power2.out',
          scrollTrigger: {
            trigger: el,
            start: 'top 88%',
            once: true
          },
          onUpdate: function () {
            const rounded = Math.round(state.val);
            el.textContent = (pad && rounded < 10 ? '0' + rounded : String(rounded)) + suffix;
          }
        });
      });

      // Subtle Parallax Image
      root.querySelectorAll('[data-animate="parallax"]').forEach(function (el) {
        gsap.to(el, {
          yPercent: -8,
          ease: 'none',
          scrollTrigger: {
            trigger: el,
            start: 'top bottom',
            end: 'bottom top',
            scrub: true
          }
        });
      });
    }, root);
  }

  function cleanup() {
    if (sharedCtx) {
      sharedCtx.revert();
      sharedCtx = null;
    }
  }

  global.NDSharedAnim = {
    init: initSharedAnimations,
    cleanup: cleanup,
    splitChars: splitHeadingChars,
    isReducedMotion: isReducedMotion
  };
})(window);
