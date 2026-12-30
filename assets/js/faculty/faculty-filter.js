/**
 * N. D. Nakum Institute of Nursing & B.C.A. College
 * Public Faculty Directory — Adaptive Layout Switcher & GSAP Flip Filter Engine
 */
(function (global) {
  'use strict';

  let cleanupFns = [];
  let activeFlipTween = null;

  /**
   * Reusable adaptive layout switcher (exposed globally as window.updateFacultyLayout)
   */
  function updateFacultyLayout(visibleCards) {
    const container = document.querySelector('[data-faculty-grid]');
    if (!container) return 'empty';

    const count = Array.isArray(visibleCards) ? visibleCards.length : 0;
    container.classList.remove(
      'faculty-layout--empty',
      'faculty-layout--single',
      'faculty-layout--double',
      'faculty-layout--triple',
      'faculty-layout--multiple'
    );

    const layout =
      count === 0 ? 'empty' :
      count === 1 ? 'single' :
      count === 2 ? 'double' :
      count === 3 ? 'triple' :
      'multiple';

    container.classList.add('faculty-layout--' + layout);
    container.dataset.facultyCount = String(count);
    return layout;
  }

  function init(root) {
    cleanup();
    const scope = root || document;
    const grid = scope.querySelector('[data-faculty-grid]');
    if (!grid) return;

    const section = scope.querySelector('.fac-directory');
    const tabs = Array.from(scope.querySelectorAll('[data-faculty-filter]'));
    const cards = Array.from(grid.querySelectorAll('[data-faculty-card]'));
    const searchInput = scope.querySelector('[data-faculty-search]');
    const desigSelect = scope.querySelector('[data-faculty-designation]');
    const clearBtn = scope.querySelector('[data-faculty-clear]');
    const countEl = scope.querySelector('[data-faculty-count]');
    const emptyEl = scope.querySelector('[data-faculty-empty]');
    const emptyResetBtn = scope.querySelector('[data-faculty-empty-reset]');
    const reduced = global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();

    let activeDept = 'all';
    const activeTab = tabs.find(function (t) { return t.classList.contains('is-active'); });
    if (activeTab) {
      activeDept = activeTab.getAttribute('data-faculty-filter') || 'all';
    }

    function syncUrl(dept) {
      try {
        const url = new URL(window.location.href);
        if (dept === 'bca' || dept === 'nursing') {
          url.searchParams.set('dept', dept);
        } else {
          url.searchParams.delete('dept');
        }
        window.history.replaceState({}, '', url.toString());
      } catch (e) {
        // Ignore restricted history APIs
      }
    }

    function applyFilter(animate) {
      const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
      const desig = desigSelect ? desigSelect.value.trim().toLowerCase() : '';
      const hasActiveFilter = activeDept !== 'all' || q !== '' || desig !== '';

      if (section) {
        section.setAttribute('data-active-dept', activeDept);
      }

      // Cancel any in-flight Flip tween on rapid clicks to prevent overlaps
      if (activeFlipTween && typeof activeFlipTween.kill === 'function') {
        activeFlipTween.kill();
        activeFlipTween = null;
      }

      const prevLayout = grid.dataset.facultyCount === '1' ? 'single' : 'multi';
      const useFlip = animate && !reduced && typeof Flip !== 'undefined' && cards.length > 0;
      const flipState = useFlip ? Flip.getState(cards) : null;

      const visibleCards = [];
      cards.forEach(function (card) {
        const dept = (card.getAttribute('data-faculty-dept') || '').toLowerCase();
        const cDesig = (card.getAttribute('data-faculty-desig') || '').toLowerCase();
        const haystack = (card.getAttribute('data-faculty-search-text') || '').toLowerCase();

        const deptOk = activeDept === 'all' || dept === activeDept;
        const desigOk = desig === '' || cDesig === desig;
        const queryOk = q === '' || haystack.indexOf(q) !== -1;
        const show = deptOk && desigOk && queryOk;

        card.classList.toggle('is-hidden', !show);
        if (show) visibleCards.push(card);
      });

      const nextLayout = updateFacultyLayout(visibleCards);

      if (countEl) {
        const total = cards.length;
        const vCount = visibleCards.length;
        if (total === 0) {
          countEl.textContent = '0 profiles published';
        } else if (vCount === total && !hasActiveFilter) {
          countEl.textContent = vCount + (vCount === 1 ? ' faculty member' : ' faculty members');
        } else {
          countEl.textContent = 'Showing ' + vCount + ' of ' + total;
        }
      }

      if (clearBtn) {
        clearBtn.hidden = !hasActiveFilter;
      }

      if (emptyEl) {
        emptyEl.hidden = visibleCards.length > 0;
      }

      if (flipState && typeof Flip !== 'undefined') {
        activeFlipTween = Flip.from(flipState, {
          duration: 0.62,
          ease: 'power3.inOut',
          stagger: 0.03,
          scale: false,
          absolute: false,
          onEnter: function (els) {
            return gsap.fromTo(
              els,
              { opacity: 0, y: 18, scale: 0.96 },
              { opacity: 1, y: 0, scale: 1, duration: 0.45, ease: 'power3.out', clearProps: 'transform,opacity' }
            );
          },
          onLeave: function (els) {
            return gsap.to(els, { opacity: 0, scale: 0.96, duration: 0.2 });
          },
          onComplete: function () {
            activeFlipTween = null;
            if (nextLayout === 'single' && prevLayout !== 'single' && typeof global.NDFacultyPlaySingle === 'function') {
              global.NDFacultyPlaySingle(visibleCards[0]);
            }
          }
        });
      } else if (animate && nextLayout === 'single' && prevLayout !== 'single' && typeof global.NDFacultyPlaySingle === 'function') {
        global.NDFacultyPlaySingle(visibleCards[0]);
      }

      if (typeof ScrollTrigger !== 'undefined') {
        ScrollTrigger.refresh();
      }
    }

    function setDept(dept, shouldSyncUrl) {
      activeDept = dept;
      tabs.forEach(function (t) {
        const isActive = (t.getAttribute('data-faculty-filter') || 'all') === dept;
        t.classList.toggle('is-active', isActive);
        t.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
      if (shouldSyncUrl) syncUrl(dept);
      applyFilter(true);
    }

    function resetAll() {
      if (searchInput) searchInput.value = '';
      if (desigSelect) desigSelect.value = '';
      setDept('all', true);
    }

    tabs.forEach(function (tab) {
      const handler = function () {
        setDept(tab.getAttribute('data-faculty-filter') || 'all', true);
      };
      tab.addEventListener('click', handler);
      cleanupFns.push(function () { tab.removeEventListener('click', handler); });
    });

    if (searchInput) {
      let timer = null;
      const onInput = function () {
        if (timer) clearTimeout(timer);
        timer = setTimeout(function () { applyFilter(true); }, 180);
      };
      searchInput.addEventListener('input', onInput);
      cleanupFns.push(function () {
        if (timer) clearTimeout(timer);
        searchInput.removeEventListener('input', onInput);
      });
    }

    if (desigSelect) {
      const onChange = function () { applyFilter(true); };
      desigSelect.addEventListener('change', onChange);
      cleanupFns.push(function () { desigSelect.removeEventListener('change', onChange); });
    }

    if (clearBtn) {
      clearBtn.addEventListener('click', resetAll);
      cleanupFns.push(function () { clearBtn.removeEventListener('click', resetAll); });
    }

    if (emptyResetBtn) {
      emptyResetBtn.addEventListener('click', resetAll);
      cleanupFns.push(function () { emptyResetBtn.removeEventListener('click', resetAll); });
    }

    // Initial layout sync (no Flip animation on first paint)
    applyFilter(false);
  }

  function cleanup() {
    if (activeFlipTween && typeof activeFlipTween.kill === 'function') {
      activeFlipTween.kill();
      activeFlipTween = null;
    }
    cleanupFns.forEach(function (fn) {
      try { fn(); } catch (e) {}
    });
    cleanupFns = [];
  }

  global.updateFacultyLayout = updateFacultyLayout;
  global.NDFacultyFilter = { init: init, cleanup: cleanup, updateLayout: updateFacultyLayout };
})(window);
