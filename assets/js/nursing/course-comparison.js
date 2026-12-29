/**
 * Interactive Course Comparison Toggle Controller
 */
(function (global) {
  'use strict';

  function init(container) {
    const root = container || document;
    const buttons = root.querySelectorAll('[data-compare-toggle]');
    if (!buttons.length) return;

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const selectedCount = root.querySelectorAll('[data-compare-toggle].is-selected').length;
        const willDeselect = btn.classList.contains('is-selected');
        if (willDeselect && selectedCount <= 1) {
          return; // Keep at least 1 program visible
        }
        const active = btn.classList.toggle('is-selected');
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        const colId = btn.getAttribute('data-compare-toggle');
        root.querySelectorAll('[data-compare-col="' + colId + '"]').forEach(function (cell) {
          cell.classList.toggle('is-hidden-col', !active);
        });
      });
    });
  }

  global.NDCourseComparison = { init: init };
})(window);
