/**
 * Nakum Admin Pro — Lightweight SaaS Micro-Interactions (GSAP-enhanced, zero-dependency safe)
 * Handles:
 * - Tab visibility pausing for ambient mesh background
 * - Subtle workspace & Bento card staggered entrance
 * - Desktop-only cursor spotlight + max 2deg tilt on KPI cards
 * - One-time numeric counter animation
 * - Quick-select handlers for BCA Semester Cards & Nursing Programme Cards
 */
(function () {
  'use strict';

  const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;

  // Pause ambient mesh background when browser tab is hidden
  document.addEventListener('visibilitychange', function () {
    document.body.classList.toggle('adm-tab-hidden', document.visibilityState === 'hidden');
  });

  // Desktop-only spotlight & subtle 2deg tilt on KPI cards
  if (!reducedMotion && finePointer) {
    document.querySelectorAll('.adm-bento-kpi').forEach(function (card) {
      card.addEventListener('pointermove', function (e) {
        const rect = card.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        card.style.setProperty('--mx', x.toFixed(1) + 'px');
        card.style.setProperty('--my', y.toFixed(1) + 'px');
        const rx = ((y / rect.height) - 0.5) * -3.2; // max ~1.6deg
        const ry = ((x / rect.width) - 0.5) * 3.2;
        card.style.transform = 'perspective(700px) rotateX(' + rx.toFixed(2) + 'deg) rotateY(' + ry.toFixed(2) + 'deg) translateY(-4px)';
      });
      card.addEventListener('pointerleave', function () {
        card.style.transform = '';
      });
    });
  }

  // Smooth GSAP entrance & counters (gracefully skipped when GSAP absent or reduced-motion)
  function runAnimations() {
    if (reducedMotion || typeof window.gsap === 'undefined') return;
    const gsap = window.gsap;

    const mainContent = document.getElementById('adm-main-content');
    if (mainContent) {
      gsap.from(mainContent, {
        opacity: 0,
        y: 12,
        duration: 0.35,
        ease: 'power2.out',
        clearProps: 'transform,opacity'
      });
    }

    const bentoItems = document.querySelectorAll('.adm-bento-kpi, .adm-sem-card, .adm-nursing-prog-card, .adm-acad-card');
    if (bentoItems.length) {
      gsap.from(bentoItems, {
        y: 16,
        opacity: 0,
        scale: 0.985,
        duration: 0.42,
        stagger: 0.04,
        ease: 'power2.out',
        clearProps: 'transform,opacity'
      });
    }

    document.querySelectorAll('[data-counter-target]').forEach(function (el) {
      const target = parseInt(el.getAttribute('data-counter-target') || '0', 10);
      if (isNaN(target) || target <= 0) return;
      const obj = { val: 0 };
      gsap.to(obj, {
        val: target,
        duration: 0.8,
        ease: 'power2.out',
        onUpdate: function () {
          el.textContent = String(Math.round(obj.val));
        }
      });
    });
  }

  // Helper: Select department/course/period in syllabus-form.php & smooth scroll to form
  function bindSyllabusQuickSelect() {
    const form = document.getElementById('nd-intelligent-syllabus-form');
    if (!form) return;
    const deptSel = document.getElementById('syl-department');
    const courseSel = document.getElementById('syl-course');
    const periodSel = document.getElementById('syl-period');

    function dispatchChange(el) {
      if (!el) return;
      el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    document.querySelectorAll('[data-select-bca-sem]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const semKey = btn.getAttribute('data-select-bca-sem') || '';
        if (deptSel && deptSel.value !== 'BCA') {
          deptSel.value = 'BCA';
          dispatchChange(deptSel);
        }
        setTimeout(function () {
          if (courseSel && courseSel.value !== 'bca') {
            courseSel.value = 'bca';
            dispatchChange(courseSel);
          }
          setTimeout(function () {
            if (periodSel && semKey) {
              periodSel.value = semKey;
              dispatchChange(periodSel);
            }
            form.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
          }, 90);
        }, 60);
      });
    });

    document.querySelectorAll('[data-select-nursing-course]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const courseKey = btn.getAttribute('data-select-nursing-course') || '';
        if (deptSel && deptSel.value !== 'Nursing') {
          deptSel.value = 'Nursing';
          dispatchChange(deptSel);
        }
        setTimeout(function () {
          if (courseSel && courseKey) {
            courseSel.value = courseKey;
            dispatchChange(courseSel);
          }
          form.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
        }, 90);
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      runAnimations();
      bindSyllabusQuickSelect();
    });
  } else {
    runAnimations();
    bindSyllabusQuickSelect();
  }
})();
