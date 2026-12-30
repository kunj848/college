/**
 * Signature Sticky Navbar, Dropdowns, Announcement Bar, Mobile Drawer & Magnetic CTAs
 */
(function (global) {
  'use strict';

  let lastFocusEl = null;

  function updateScrolledState() {
    const header = document.getElementById('site-header');
    if (!header) return;
    if (window.scrollY > 36) {
      header.classList.add('is-scrolled');
    } else {
      header.classList.remove('is-scrolled');
    }
  }

  function updateActiveLinks(pageId) {
    document.querySelectorAll('[data-nav-id]').forEach(function (link) {
      const matchAttr = link.getAttribute('data-match-ids') || link.getAttribute('data-nav-id') || '';
      const ids = matchAttr.split(',').map(function (s) { return s.trim(); });
      link.classList.toggle('is-active', ids.indexOf(pageId) !== -1);
    });
    document.querySelectorAll('[data-dropdown-id]').forEach(function (item) {
      item.classList.toggle('is-active', item.getAttribute('data-dropdown-id') === pageId);
    });
    document.querySelectorAll('.mobile-drawer__link').forEach(function (link) {
      const href = link.getAttribute('href') || '';
      const map = {
        home: 'index.php',
        about: 'about.php',
        'vision-mission': 'vision-mission.php',
        management: 'management.php',
        principal: 'principal.php',
        academics: 'academics.php',
        bca: 'bca.php',
        nursing: 'nursing.php',
        gnm: 'gnm.php',
        'pb-bsc-nursing': 'pb-bsc-nursing.php',
        'bsc-nursing': 'bsc-nursing.php',
        'msc-nursing': 'msc-nursing.php',
        faculty: 'faculty.php',
        events: 'events.php',
        'student-activities': 'student-activities.php',
        achievements: 'achievements.php',
        gallery: 'gallery.php',
        notices: 'notices.php'
      };
      const target = map[pageId] || '';
      if (target && href.endsWith(target)) {
        link.classList.add('is-active');
      } else if (!href.includes('#')) {
        link.classList.remove('is-active');
      }
    });
  }

  function initAnnouncementBar() {
    const bar = document.getElementById('announcement-bar');
    const closeBtn = document.getElementById('announcement-close');
    if (!bar || !closeBtn) {
      document.documentElement.style.setProperty('--announcement-offset', '0px');
      document.body.classList.add('announcement-closed');
      return;
    }
    function syncAnnouncementOffset() {
      const h = bar.classList.contains('is-dismissed') ? 0 : bar.offsetHeight;
      document.documentElement.style.setProperty('--announcement-offset', h + 'px');
    }

    try {
      if (sessionStorage.getItem('ndnakum-announcement-closed') === '1') {
        bar.classList.add('is-dismissed');
        document.body.classList.add('announcement-closed');
      }
    } catch (e) {}

    syncAnnouncementOffset();
    window.addEventListener('resize', syncAnnouncementOffset, { passive: true });

    closeBtn.addEventListener('click', function () {
      bar.classList.add('is-dismissed');
      document.body.classList.add('announcement-closed');
      syncAnnouncementOffset();
      try {
        sessionStorage.setItem('ndnakum-announcement-closed', '1');
      } catch (e) {}
    });
  }

  function initMobileDrawer() {
    const toggleBtn = document.getElementById('mobile-menu-toggle');
    const closeBtn = document.getElementById('mobile-menu-close');
    const drawer = document.getElementById('mobile-drawer');
    const backdrop = document.getElementById('mobile-drawer-backdrop');
    if (!toggleBtn || !drawer) return;

    function openDrawer() {
      lastFocusEl = document.activeElement;
      drawer.classList.add('is-open');
      drawer.setAttribute('aria-hidden', 'false');
      toggleBtn.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
      if (closeBtn) closeBtn.focus();
    }

    function closeDrawer() {
      drawer.classList.remove('is-open');
      drawer.setAttribute('aria-hidden', 'true');
      toggleBtn.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
      if (lastFocusEl && typeof lastFocusEl.focus === 'function') {
        lastFocusEl.focus();
      }
    }

    toggleBtn.addEventListener('click', openDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);

    drawer.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', closeDrawer);
    });

    drawer.querySelectorAll('.mobile-accordion__trigger').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const parent = btn.closest('.mobile-accordion');
        if (!parent) return;
        const isOpen = parent.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
        closeDrawer();
      }
    });

    document.body.style.overflow = '';

    window.addEventListener('resize', function () {
      if (window.innerWidth > 1060 && drawer.classList.contains('is-open')) {
        closeDrawer();
      }
    }, { passive: true });

    global.NDNavbarCloseDrawer = closeDrawer;
  }

  function closeAllDropdowns(dismissHover) {
    const header = document.getElementById('site-header');
    document.querySelectorAll('.nav-item.has-dropdown').forEach(function (item) {
      item.classList.remove('is-open');
      if (dismissHover) {
        item.classList.add('is-dismissed');
      }
      const trigger = item.querySelector('.nav-link');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
    });
    if (header && document.activeElement && header.contains(document.activeElement)) {
      if (typeof document.activeElement.blur === 'function') {
        document.activeElement.blur();
      }
    }
  }

  function initDropdownKeyboard() {
    document.querySelectorAll('.nav-item.has-dropdown').forEach(function (item) {
      const trigger = item.querySelector('.nav-link');
      if (!trigger) return;

      item.addEventListener('mouseenter', function () {
        if (!item.classList.contains('is-dismissed')) {
          trigger.setAttribute('aria-expanded', 'true');
        }
      });
      item.addEventListener('mouseleave', function () {
        trigger.setAttribute('aria-expanded', 'false');
        item.classList.remove('is-open');
        item.classList.remove('is-dismissed');
      });
      item.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          closeAllDropdowns(true);
          trigger.focus();
        }
      });
      trigger.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          item.classList.remove('is-dismissed');
          item.classList.add('is-open');
          trigger.setAttribute('aria-expanded', 'true');
          const firstLink = item.querySelector('.nav-dropdown a');
          if (firstLink) firstLink.focus();
        }
      });
      item.querySelectorAll('.nav-dropdown__link, .nav-link').forEach(function (lnk) {
        lnk.addEventListener('click', function () {
          closeAllDropdowns(true);
        });
      });
    });

    document.addEventListener('click', function (e) {
      if (!e.target.closest('.nav-item.has-dropdown')) {
        closeAllDropdowns(false);
      }
    });
  }

  function initMagneticButtons() {
    const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    if (reduced || coarse || typeof gsap === 'undefined') return;

    document.querySelectorAll('[data-magnetic]').forEach(function (btn) {
      if (btn.dataset.magneticBound === '1') return;
      btn.dataset.magneticBound = '1';

      btn.addEventListener('mousemove', function (e) {
        const rect = btn.getBoundingClientRect();
        const x = (e.clientX - rect.left - rect.width / 2) * 0.22;
        const y = (e.clientY - rect.top - rect.height / 2) * 0.22;
        gsap.to(btn, { x: x, y: y, duration: 0.32, ease: 'power2.out' });
      });

      btn.addEventListener('mouseleave', function () {
        gsap.to(btn, { x: 0, y: 0, duration: 0.45, ease: 'elastic.out(1, 0.5)' });
      });
    });
  }

  function initNavbar() {
    updateScrolledState();
    window.addEventListener('scroll', updateScrolledState, { passive: true });
    initAnnouncementBar();
    initMobileDrawer();
    initDropdownKeyboard();
    initMagneticButtons();
  }

  global.NDNavbar = {
    init: initNavbar,
    updateActive: updateActiveLinks,
    bindMagnetic: initMagneticButtons,
    closeDropdowns: closeAllDropdowns
  };
})(window);
