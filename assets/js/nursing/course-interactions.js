/**
 * Nursing FAQ Accordion Interactions
 */
(function (global) {
  'use strict';

  function initFaq(root) {
    root.querySelectorAll('[data-faq-group]').forEach(function (group) {
      const triggers = group.querySelectorAll('.faq-trigger');
      triggers.forEach(function (btn) {
        btn.addEventListener('click', function () {
          const item = btn.closest('.faq-item');
          const panelId = btn.getAttribute('aria-controls');
          const panel = panelId ? document.getElementById(panelId) : null;
          if (!item || !panel) return;

          const isOpen = item.classList.contains('is-open');
          item.classList.toggle('is-open', !isOpen);
          btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');

          if (isOpen) {
            panel.hidden = true;
          } else {
            panel.hidden = false;
            if (typeof gsap !== 'undefined' && !(global.NDSharedAnim && global.NDSharedAnim.isReducedMotion())) {
              gsap.fromTo(panel, { opacity: 0, y: -6 }, { opacity: 1, y: 0, duration: 0.32, ease: 'power2.out', clearProps: 'transform,opacity' });
            }
          }
          if (typeof ScrollTrigger !== 'undefined') ScrollTrigger.refresh();
        });
      });
    });
  }

  function init(container) {
    const root = container || document;
    initFaq(root);
  }

  global.NDCourseInteractions = { init: init };
})(window);
