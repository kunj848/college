/**
 * N. D. Nakum Institute of Nursing & B.C.A. College
 * Public Faculty Full Profile Modal (Strictly Sanitized Public Data + Focus Trap)
 */
(function (global) {
  'use strict';

  let cleanupFns = [];
  let lastTrigger = null;

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderChips(items, isNursing) {
    if (!Array.isArray(items) || !items.length) return '';
    const cls = isNursing ? 'fac-chip fac-chip--nursing' : 'fac-chip fac-chip--bca';
    return '<div class="fac-chip-list">' + items.map(function (it) {
      return '<span class="' + cls + '">' + esc(it) + '</span>';
    }).join('') + '</div>';
  }

  function init(root) {
    cleanup();
    const scope = root || document;
    const modal = scope.querySelector('#fac-quick-modal') || document.getElementById('fac-quick-modal');
    if (!modal) return;

    const dialog = modal.querySelector('.fac-modal__dialog');
    const body = modal.querySelector('[data-fac-modal-body]');
    const closeBtns = Array.from(modal.querySelectorAll('[data-fac-modal-close]'));

    function closeModal() {
      if (modal.hidden) return;
      modal.hidden = true;
      document.body.style.overflow = '';
      if (global.NDLenis && typeof global.NDLenis.start === 'function') {
        global.NDLenis.start();
      }
      if (lastTrigger && typeof lastTrigger.focus === 'function') {
        lastTrigger.focus();
      }
      lastTrigger = null;
    }

    function openModal(data, trigger) {
      if (!data || !body) return;
      lastTrigger = trigger || null;

      const isNursing = String(data.department_slug || '').toLowerCase() === 'nursing';
      const portraitHtml = data.photo_url
        ? '<img src="' + esc(data.photo_url) + '" alt="' + esc(data.display_name || 'Faculty') + '" style="object-position:center 20%;">'
        : '<div class="fac-modal__initials">' + esc(data.initials || 'ND') + '</div>';

      const sections = [];
      const bio = data.biography || data.short_intro || '';
      if (bio) {
        sections.push('<div class="fac-modal__section"><h3>Academic Biography</h3><p class="fac-modal__prose">' + esc(bio) + '</p></div>');
      }
      if (data.teaching_philosophy) {
        sections.push('<div class="fac-modal__section"><h3>Teaching Philosophy</h3><blockquote class="fac-quote-box">&ldquo;' + esc(data.teaching_philosophy) + '&rdquo;</blockquote></div>');
      }
      if (Array.isArray(data.education) && data.education.length) {
        sections.push(
          '<div class="fac-modal__section"><h3>Education</h3><div class="fac-modal__list">'
          + data.education.map(function (ed) {
              const title = ed.degree + (ed.specialization ? ' — ' + ed.specialization : '');
              const meta = [ed.institution, ed.year].filter(Boolean).join(' · ');
              return '<div class="fac-modal__list-item"><strong>' + esc(title) + '</strong>' + (meta ? '<span>' + esc(meta) + '</span>' : '') + '</div>';
            }).join('')
          + '</div></div>'
        );
      }
      if (Array.isArray(data.experience) && data.experience.length) {
        sections.push(
          '<div class="fac-modal__section"><h3>Experience</h3><div class="fac-modal__list">'
          + data.experience.map(function (ex) {
              const meta = [ex.org, ex.range].filter(Boolean).join(' · ');
              return '<div class="fac-modal__list-item"><strong>' + esc(ex.role) + '</strong>' + (meta ? '<span>' + esc(meta) + '</span>' : '') + (ex.desc ? '<span>' + esc(ex.desc) + '</span>' : '') + '</div>';
            }).join('')
          + '</div></div>'
        );
      }
      if (Array.isArray(data.skill_groups) && data.skill_groups.length) {
        sections.push(
          '<div class="fac-modal__section"><h3>' + (isNursing ? 'Specializations &amp; Clinical Skills' : 'Technical &amp; Domain Skills') + '</h3>'
          + data.skill_groups.map(function (grp) {
              return '<div style="margin-bottom:0.65rem;"><div class="fac-skill-group__label">' + esc(grp.label) + '</div>' + renderChips(grp.items, isNursing) + '</div>';
            }).join('')
          + '</div>'
        );
      }
      if (data.subjects_summary) {
        sections.push('<div class="fac-modal__section"><h3>' + (isNursing ? 'Courses Taught' : 'Teaching Subjects') + '</h3><p class="fac-modal__prose">' + esc(data.subjects_summary) + '</p></div>');
      }
      if (Array.isArray(data.certifications) && data.certifications.length) {
        sections.push('<div class="fac-modal__section"><h3>Certifications</h3>' + renderChips(data.certifications, isNursing) + '</div>');
      }
      if (Array.isArray(data.research_areas) && data.research_areas.length) {
        sections.push('<div class="fac-modal__section"><h3>Research Areas</h3>' + renderChips(data.research_areas, isNursing) + '</div>');
      }
      if (data.achievements) {
        sections.push('<div class="fac-modal__section"><h3>Achievements</h3><p class="fac-modal__prose">' + esc(data.achievements) + '</p></div>');
      }
      if (data.publications) {
        sections.push('<div class="fac-modal__section"><h3>Publications</h3><p class="fac-modal__prose">' + esc(data.publications) + '</p></div>');
      }

      const links = data.links || {};
      const linkHtml = [
        links.github ? '<a href="' + esc(links.github) + '" target="_blank" rel="noopener noreferrer" class="fac-ext-link">GitHub &nearr;</a>' : '',
        links.linkedin ? '<a href="' + esc(links.linkedin) + '" target="_blank" rel="noopener noreferrer" class="fac-ext-link">LinkedIn &nearr;</a>' : '',
        links.portfolio ? '<a href="' + esc(links.portfolio) + '" target="_blank" rel="noopener noreferrer" class="fac-ext-link">Portfolio &nearr;</a>' : ''
      ].filter(Boolean).join('');

      body.innerHTML = ''
        + '<div class="fac-modal__layout--full">'
        + '  <aside class="fac-modal__side">'
        + '    <div class="fac-modal__portrait" style="max-width:100%;">' + portraitHtml + '</div>'
        + '    <span class="fac-chip ' + (isNursing ? 'fac-chip--nursing' : 'fac-chip--bca') + '" style="align-self:flex-start;">' + esc(data.department_label || '') + '</span>'
        + '    <h2 class="fac-modal__name" id="fac-modal-title" style="margin:0.15rem 0 0;">' + esc(data.display_name || '') + '</h2>'
        + '    <p class="fac-modal__desig" style="margin:0;">' + esc(data.designation || '') + '</p>'
        + '    <div style="font-family:\'JetBrains Mono\',monospace;font-size:0.72rem;color:#64748B;">' + esc(data.faculty_code || '') + '</div>'
        + (data.highest_qualification ? '<div class="fac-modal__meta-box"><span>Education</span><strong>' + esc(data.highest_qualification) + '</strong></div>' : '')
        + (data.experience_label ? '<div class="fac-modal__meta-box"><span>Experience</span><strong>' + esc(data.experience_label) + '</strong></div>' : '')
        + (linkHtml ? '<div class="fac-ext-links" style="margin-top:0.25rem;">' + linkHtml + '</div>' : '')
        + (data.detail_url ? '<a href="' + esc(data.detail_url) + '" class="btn btn--gold" style="text-align:center;margin-top:0.35rem;">Open Full Page &rarr;</a>' : '')
        + '  </aside>'
        + '  <div class="fac-modal__scroll">'
        + (sections.length ? sections.join('') : '<p class="fac-modal__prose">Academic details will be updated soon.</p>')
        + '  </div>'
        + '</div>';

      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      if (global.NDLenis && typeof global.NDLenis.stop === 'function') {
        global.NDLenis.stop();
      }
      if (dialog) {
        dialog.scrollTop = 0;
      }

      const closeBtn = modal.querySelector('.fac-modal__close');
      if (closeBtn && typeof closeBtn.focus === 'function') {
        closeBtn.focus();
      }
    }

    const triggerBtns = Array.from(scope.querySelectorAll('[data-faculty-profile]'));
    triggerBtns.forEach(function (btn) {
      const handler = function () {
        const raw = btn.getAttribute('data-faculty-profile');
        if (!raw) return;
        try {
          openModal(JSON.parse(raw), btn);
        } catch (e) {
          // Ignore malformed JSON gracefully
        }
      };
      btn.addEventListener('click', handler);
      cleanupFns.push(function () { btn.removeEventListener('click', handler); });
    });

    closeBtns.forEach(function (btn) {
      btn.addEventListener('click', closeModal);
      cleanupFns.push(function () { btn.removeEventListener('click', closeModal); });
    });

    const onKeyDown = function (e) {
      if (modal.hidden) return;
      if (e.key === 'Escape') {
        closeModal();
        return;
      }
      if (e.key === 'Tab' && dialog) {
        const focusable = Array.from(dialog.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'));
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    };
    document.addEventListener('keydown', onKeyDown);
    cleanupFns.push(function () { document.removeEventListener('keydown', onKeyDown); });
  }

  function cleanup() {
    cleanupFns.forEach(function (fn) {
      try { fn(); } catch (e) {}
    });
    cleanupFns = [];
    document.body.style.overflow = '';
    if (global.NDLenis && typeof global.NDLenis.start === 'function') {
      global.NDLenis.start();
    }
  }

  global.NDFacultyProfile = { init: init, cleanup: cleanup };
})(window);
