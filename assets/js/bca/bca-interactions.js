/**
 * B.C.A. Interactive Systems:
 * 1. VanillaTilt.js + Reusable 3D Glassmorphism Cards (fine pointer only)
 * 2. Interactive Technology Ecosystem Orbit & Pills
 * 3. Six-Semester Academic Syllabus Portal (Tabs, Search, Expandable Units, Print & PDF Reader/Modal)
 * 4. Swiper.js Coverflow Computing Showcase + GLightbox Gallery
 */
(function (global) {
  'use strict';

  let listeners = [];
  let lightboxInstance = null;
  let swiperInstance = null;
  let tiltInstances = [];
  let customCards = [];

  function bind(el, type, fn, opts) {
    if (!el) return;
    el.addEventListener(type, fn, opts);
    listeners.push({ el: el, type: type, fn: fn, opts: opts });
  }

  function initCards3D(root, profile) {
    if (!profile.finePointer || profile.reducedMotion) return;

    const allCards = Array.from(root.querySelectorAll('.bca-card-3d'));
    allCards.forEach(function (card) {
      bind(card, 'mousemove', function (e) {
        const r = card.getBoundingClientRect();
        card.style.setProperty('--bca-mx', (e.clientX - r.left) + 'px');
        card.style.setProperty('--bca-my', (e.clientY - r.top) + 'px');
      }, { passive: true });
    });

    const vanillaTargets = Array.from(root.querySelectorAll('.bca-tilt-card'));
    if (typeof VanillaTilt !== 'undefined' && vanillaTargets.length) {
      VanillaTilt.init(vanillaTargets, {
        max: 7,
        speed: 400,
        scale: 1.025,
        glare: true,
        'max-glare': 0.12
      });
      tiltInstances = vanillaTargets;
    }

    customCards = allCards.filter(function (c) {
      return !c.classList.contains('bca-tilt-card') && !c.classList.contains('bca-card-3d--no-tilt');
    });
    customCards.forEach(function (card) {
      bind(card, 'mousemove', function (e) {
        const r = card.getBoundingClientRect();
        const px = (e.clientX - r.left) / r.width;
        const py = (e.clientY - r.top) / r.height;
        const rx = ((0.5 - py) * 12).toFixed(2);
        const ry = ((px - 0.5) * 12).toFixed(2);
        card.style.transform = 'perspective(1000px) rotateX(' + rx + 'deg) rotateY(' + ry + 'deg) scale3d(1.02, 1.02, 1.02)';
      }, { passive: true });

      bind(card, 'mouseleave', function () {
        card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
      });
    });
  }

  function initTechOrbit(root) {
    const stage = root.querySelector('[data-bca-orbit-stage]');
    const titleEl = root.querySelector('[data-bca-tech-title]');
    const catEl = root.querySelector('[data-bca-tech-cat]');
    const descEl = root.querySelector('[data-bca-tech-desc]');
    const pauseBtn = root.querySelector('[data-bca-orbit-toggle]');
    const triggers = Array.from(root.querySelectorAll('[data-bca-tech-id]'));

    if (!triggers.length) return;

    function selectTech(btn) {
      const id = btn.getAttribute('data-bca-tech-id');
      triggers.forEach(function (t) {
        const match = t.getAttribute('data-bca-tech-id') === id;
        t.classList.toggle('is-active', match);
        t.setAttribute('aria-pressed', match ? 'true' : 'false');
      });
      if (titleEl) titleEl.textContent = btn.getAttribute('data-tech-name') || '';
      if (catEl) catEl.textContent = btn.getAttribute('data-tech-cat') || '';
      if (descEl) descEl.textContent = btn.getAttribute('data-tech-desc') || '';
    }

    triggers.forEach(function (btn) {
      bind(btn, 'click', function () { selectTech(btn); });
      bind(btn, 'focus', function () { selectTech(btn); });
      bind(btn, 'mouseenter', function () { selectTech(btn); });
    });

    if (pauseBtn && stage) {
      bind(pauseBtn, 'click', function () {
        const paused = stage.classList.toggle('is-paused');
        pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
        pauseBtn.textContent = paused ? 'Resume Orbit' : 'Pause Orbit';
      });
    }
  }

  function initCurriculumPortal(root, profile) {
    const scopeRoot = root || document;
    const payloadEl = scopeRoot.querySelector('#bca-curriculum-json');
    if (!payloadEl) return;

    let portalConfig = null;
    try {
      portalConfig = JSON.parse(payloadEl.textContent || '{}');
    } catch (err) {
      return;
    }

    const semesters = Array.isArray(portalConfig.semesters) ? portalConfig.semesters : [];
    if (!semesters.length) return;

    const verifiedPapers = [];
    semesters.forEach(function (sem) {
      (sem.subjects || []).forEach(function (subj) {
        if (subj.pdf_url) verifiedPapers.push(subj);
      });
    });

    const semTabs = Array.from(scopeRoot.querySelectorAll('[data-cur-sem]'));
    const bcSem = scopeRoot.querySelector('[data-cur-bc-sem]');
    const bcSubj = scopeRoot.querySelector('[data-cur-bc-subj]');
    const searchInput = scopeRoot.querySelector('[data-cur-search]');
    const clearBtn = scopeRoot.querySelector('[data-cur-search-clear]');
    const resetSearchBtn = scopeRoot.querySelector('[data-cur-search-reset]');
    const printBtn = scopeRoot.querySelector('[data-cur-print]');
    const countEl = scopeRoot.querySelector('[data-cur-subj-count]');
    const semHeadingEl = scopeRoot.querySelector('[data-cur-sem-heading]');
    const semNoteEl = scopeRoot.querySelector('[data-cur-sem-note]');
    const semStatusEl = scopeRoot.querySelector('[data-cur-sem-status]');
    const tbodyEl = scopeRoot.querySelector('[data-cur-tbody]');
    const emptyEl = scopeRoot.querySelector('[data-cur-empty]');

    const pdfDock = scopeRoot.querySelector('[data-cur-pdf-dock]');
    const pdfVerified = scopeRoot.querySelector('[data-cur-pdf-verified]');
    const pdfPending = scopeRoot.querySelector('[data-cur-pdf-pending]');
    const pdfToggleBtn = scopeRoot.querySelector('[data-cur-pdf-toggle]');
    const pdfToggleText = scopeRoot.querySelector('[data-cur-pdf-toggle-text]');
    const pdfHideBtn = scopeRoot.querySelector('[data-cur-pdf-hide]');
    const pdfFilenameEl = scopeRoot.querySelector('[data-cur-pdf-filename]');
    const pdfIframeEl = scopeRoot.querySelector('[data-cur-pdf-iframe]');
    const pdfOpenLink = scopeRoot.querySelector('[data-cur-pdf-open]');
    const pdfDownloadLink = scopeRoot.querySelector('[data-cur-pdf-download]');
    const pdfExpandBtn = scopeRoot.querySelector('[data-cur-pdf-expand]');
    const inlinePaperBtns = Array.from(scopeRoot.querySelectorAll('[data-cur-inline-paper]'));
    const jumpSem1Btn = scopeRoot.querySelector('[data-cur-jump-sem1]');

    const modal = scopeRoot.querySelector('#bca-pdf-modal') || document.getElementById('bca-pdf-modal');
    const modalIframe = modal ? modal.querySelector('.bca-pdf-modal__iframe') : null;
    const modalTitle = modal ? modal.querySelector('#bca-pdf-modal-title') : null;
    const modalOpenLink = modal ? modal.querySelector('[data-bca-modal-open-link]') : null;
    const modalDownloadLink = modal ? modal.querySelector('[data-bca-modal-download-link]') : null;
    const modalPaperBtns = modal ? Array.from(modal.querySelectorAll('[data-cur-modal-paper]')) : [];
    const modalCloseBtns = modal ? Array.from(modal.querySelectorAll('[data-bca-pdf-modal-close]')) : [];

    let currentSem = semesters[0];
    let currentPdfSubj = verifiedPapers[0] || null;
    let pdfUserHidden = false;
    let lastModalTrigger = null;

    function escHtml(val) {
      return String(val == null ? '' : val)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function refreshScroll() {
      if (typeof ScrollTrigger !== 'undefined') ScrollTrigger.refresh();
    }

    function updateInlinePdf(subj, ensureShown) {
      if (!subj || !subj.pdf_url) return;
      currentPdfSubj = subj;

      if (ensureShown) {
        pdfUserHidden = false;
      }

      if (pdfFilenameEl) pdfFilenameEl.textContent = subj.file_label || (subj.code + '.pdf');
      if (pdfOpenLink) pdfOpenLink.setAttribute('href', subj.pdf_url);
      if (pdfDownloadLink) {
        pdfDownloadLink.setAttribute('href', subj.pdf_url);
        if (subj.download_filename) pdfDownloadLink.setAttribute('download', subj.download_filename);
      }
      if (pdfExpandBtn) {
        pdfExpandBtn.setAttribute('data-pdf-id', subj.id || '');
        pdfExpandBtn.setAttribute('data-pdf-url', subj.pdf_url);
        pdfExpandBtn.setAttribute('data-pdf-title', subj.full_title || '');
        pdfExpandBtn.setAttribute('data-pdf-download', subj.download_filename || '');
      }
      if (pdfIframeEl) {
        const nextSrc = subj.pdf_url + '#toolbar=1&navpanes=0&view=FitH';
        if (pdfIframeEl.getAttribute('src') !== nextSrc) {
          pdfIframeEl.setAttribute('src', nextSrc);
        }
      }
      inlinePaperBtns.forEach(function (b) {
        b.classList.toggle('is-active', b.getAttribute('data-cur-inline-paper') === subj.id);
      });
      syncPdfVisibility();
    }

    function syncPdfVisibility() {
      const semHasPdfs = !!(currentSem && currentSem.verified && verifiedPapers.length);
      if (pdfToggleBtn) {
        pdfToggleBtn.hidden = !semHasPdfs;
        pdfToggleBtn.setAttribute('aria-pressed', !pdfUserHidden ? 'true' : 'false');
      }
      if (pdfToggleText) {
        pdfToggleText.textContent = pdfUserHidden ? 'Show PDF Preview' : 'Hide PDF Preview';
      }
      if (!pdfDock) return;

      if (semHasPdfs) {
        if (pdfVerified) pdfVerified.hidden = false;
        if (pdfPending) pdfPending.hidden = true;
        pdfDock.hidden = pdfUserHidden;
      } else {
        if (pdfVerified) pdfVerified.hidden = true;
        if (pdfPending) pdfPending.hidden = false;
        pdfDock.hidden = false;
      }
      refreshScroll();
    }

    function openPdfModal(trigger, overridePaper) {
      if (!modal) return;
      lastModalTrigger = trigger || null;
      const paper = overridePaper || currentPdfSubj || verifiedPapers[0];
      const srcUrl = (paper && paper.pdf_url) || (trigger && trigger.getAttribute('data-pdf-url')) || '';
      const srcTitle = (paper && paper.full_title) || (trigger && trigger.getAttribute('data-pdf-title')) || '';
      const srcDownload = (paper && paper.download_filename) || (trigger && trigger.getAttribute('data-pdf-download')) || '';
      const srcId = (paper && paper.id) || (trigger && trigger.getAttribute('data-pdf-id')) || '';
      if (!srcUrl) return;

      if (modalTitle && srcTitle) modalTitle.textContent = srcTitle;
      if (modalOpenLink) modalOpenLink.setAttribute('href', srcUrl);
      if (modalDownloadLink) {
        modalDownloadLink.setAttribute('href', srcUrl);
        if (srcDownload) modalDownloadLink.setAttribute('download', srcDownload);
      }
      if (modalIframe) {
        const nextSrc = srcUrl + '#toolbar=1&view=FitH';
        if (modalIframe.getAttribute('src') !== nextSrc) {
          modalIframe.setAttribute('src', nextSrc);
        }
      }
      modalPaperBtns.forEach(function (btn) {
        btn.classList.toggle('is-active', btn.getAttribute('data-cur-modal-paper') === srcId);
      });

      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      if (global.NDLenis && typeof global.NDLenis.stop === 'function') {
        global.NDLenis.stop();
      }
      const closeTarget = modal.querySelector('.bca-pdf-modal__close');
      if (closeTarget && typeof closeTarget.focus === 'function') {
        closeTarget.focus();
      }
    }

    function closePdfModal() {
      if (!modal || modal.hidden) return;
      modal.hidden = true;
      document.body.style.overflow = '';
      if (global.NDLenis && typeof global.NDLenis.start === 'function') {
        global.NDLenis.start();
      }
      if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
        lastModalTrigger.focus();
      }
    }

    function buildTableRows(subjects, query, semVerified) {
      if (!tbodyEl) return;
      const q = (query || '').trim().toLowerCase();
      const filtered = subjects.filter(function (subj) {
        if (!q) return true;
        const unitBlob = (subj.units || []).map(function (u) {
          return (u.tag || '') + ' ' + (u.title || '') + ' ' + (u.topics || '');
        }).join(' ');
        const haystack = [subj.code, subj.name, subj.full_title, subj.category, subj.focus, unitBlob].join(' ').toLowerCase();
        return haystack.indexOf(q) !== -1;
      });

      if (countEl) {
        countEl.textContent = filtered.length + (filtered.length === 1 ? ' Subject' : ' Subjects');
      }

      if (!filtered.length) {
        tbodyEl.innerHTML = '';
        if (emptyEl) emptyEl.hidden = false;
        refreshScroll();
        return;
      }
      if (emptyEl) emptyEl.hidden = true;

      tbodyEl.innerHTML = filtered.map(function (subj, idx) {
        const isFirst = idx === 0 && !q;
        const rowId = subj.id || ('subj-' + idx);
        const hasPdf = !!subj.pdf_url;

        const unitsHtml = (subj.units || []).map(function (u) {
          return (
            '<article class="bca-syl-unit-card">' +
              '<div class="bca-syl-unit-card__head">' +
                '<span class="bca-mono bca-syl-unit-tag">' + escHtml(u.tag || 'MODULE') + '</span>' +
                '<span class="bca-mono bca-syl-unit-meta">' + escHtml(u.hours || '') + ' &bull; ' + escHtml(u.marks || '') + '</span>' +
              '</div>' +
              '<h4>' + escHtml(u.title || '') + '</h4>' +
              '<p>' + escHtml(u.topics || '') + '</p>' +
            '</article>'
          );
        }).join('');

        const loHtml = (subj.outcomes || []).map(function (lo) {
          return '<li>' + escHtml(lo) + '</li>';
        }).join('');

        const refHtml = (subj.references || []).map(function (ref) {
          return '<li>' + escHtml(ref) + '</li>';
        }).join('');

        const teachHtml = subj.teaching_methods
          ? '<p class="bca-teaching-note"><strong>Teaching &amp; Attendance:</strong> ' + escHtml(subj.teaching_methods) + '</p>'
          : '';

        const actionsHtml =
          '<button type="button" class="bca-act-btn bca-act-btn--primary" data-cur-expand="' + escHtml(rowId) + '" aria-expanded="' + (isFirst ? 'true' : 'false') + '" aria-controls="cur-detail-' + escHtml(rowId) + '">' +
            '<span>' + (isFirst ? 'Hide Details' : 'Syllabus Details') + '</span>' +
          '</button>' +
          (hasPdf
            ? '<button type="button" class="bca-act-btn" data-cur-preview="' + escHtml(rowId) + '">Preview PDF</button>' +
              '<a href="' + escHtml(subj.pdf_url) + '" download="' + escHtml(subj.download_filename) + '" data-no-barba class="bca-act-btn bca-act-btn--gold">Download PDF</a>'
            : '');

        return (
          '<tr class="bca-syl-row' + (isFirst ? ' is-expanded' : '') + '" data-cur-row="' + escHtml(rowId) + '">' +
            '<td data-label="Code"><span class="bca-syl-code">' + escHtml(subj.code || (semVerified ? '' : 'MOD')) + '</span></td>' +
            '<td data-label="Subject Name"><strong class="bca-syl-name">' + escHtml(subj.full_title || subj.name) + '</strong><span class="bca-syl-cat">' + escHtml(subj.category || '') + '</span></td>' +
            '<td data-label="Theory">' + escHtml(subj.theory_col || '') + '</td>' +
            '<td data-label="Practical">' + escHtml(subj.practical_col || '') + '</td>' +
            '<td data-label="Credits"><span class="bca-mono">' + escHtml(subj.credits || 'TBD') + '</span></td>' +
            '<td data-label="Exam Marks"><span class="bca-mono">' + escHtml(subj.marks || 'Univ. Norms') + '</span></td>' +
            '<td data-label="Actions"><div class="bca-syl-row-actions">' + actionsHtml + '</div></td>' +
          '</tr>' +
          '<tr class="bca-syl-detail-row" id="cur-detail-' + escHtml(rowId) + '" data-cur-detail="' + escHtml(rowId) + '"' + (isFirst ? '' : ' hidden') + '>' +
            '<td colspan="7">' +
              '<div class="bca-syl-detail-box">' +
                '<div class="bca-syl-detail-top">' +
                  '<div><span class="bca-syl-detail-label">Course Objectives &amp; Description</span><p>' + escHtml(subj.objectives || '') + '</p></div>' +
                  '<div class="bca-syl-detail-meta"><span><strong>Pre-requisite:</strong> ' + escHtml(subj.prerequisite || '') + '</span><span><strong>Contact Hours:</strong> ' + escHtml(subj.hours || '') + ' (' + escHtml(subj.hours_detail || '') + ')</span></div>' +
                '</div>' +
                (unitsHtml ? '<div class="bca-syl-units-grid">' + unitsHtml + '</div>' : '') +
                '<div class="bca-syl-subcols">' +
                  (loHtml ? '<div><h4>Learning Outcomes &amp; Teaching</h4><ul class="bca-lo-list">' + loHtml + '</ul>' + teachHtml + '</div>' : '') +
                  (refHtml ? '<div><h4>Recommended Reference Books</h4><ol class="bca-ref-list">' + refHtml + '</ol></div>' : '') +
                '</div>' +
              '</div>' +
            '</td>' +
          '</tr>'
        );
      }).join('');

      refreshScroll();
    }

    function selectSemester(semId, animate) {
      const target = semesters.find(function (s) { return s.id === semId; }) || semesters[0];
      if (!target) return;
      currentSem = target;

      semTabs.forEach(function (btn) {
        const active = btn.getAttribute('data-cur-sem') === target.id;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
      });

      if (bcSem) bcSem.textContent = target.label || 'Semester';
      if (bcSubj) bcSubj.textContent = target.verified ? 'Official CBCS Syllabus' : 'Indicative Curriculum';
      if (semHeadingEl) {
        semHeadingEl.textContent = (target.label || 'Semester') + (target.verified ? ' — Official CBCS Curriculum' : ' — Indicative Curriculum Tracks');
      }
      if (semNoteEl) {
        semNoteEl.textContent = target.verified
          ? 'Verified University CBCS Syllabus with official PDF documents, theory/practical marks breakdown, and expandable unit details.'
          : 'Indicative subject topics mapped from existing B.C.A. curriculum overview. Exact paper codes, credits, and marks are confirmed by the college office.';
      }
      if (semStatusEl) {
        semStatusEl.textContent = target.verified ? 'Verified CBCS PDFs' : 'Indicative Overview';
      }

      const query = searchInput ? searchInput.value : '';
      buildTableRows(target.subjects || [], query, !!target.verified);

      if (target.verified && verifiedPapers[0]) {
        updateInlinePdf(currentPdfSubj || verifiedPapers[0], false);
      } else {
        syncPdfVisibility();
      }

      if (animate && tbodyEl && typeof gsap !== 'undefined' && profile && !profile.reducedMotion) {
        gsap.fromTo(tbodyEl, { y: 10, opacity: 0.35 }, { y: 0, opacity: 1, duration: 0.28, ease: 'power2.out', clearProps: 'transform,opacity' });
      }
    }

    // Event bindings via registry `bind()`
    semTabs.forEach(function (tab, idx) {
      bind(tab, 'click', function () {
        selectSemester(tab.getAttribute('data-cur-sem'), true);
      });
      bind(tab, 'keydown', function (e) {
        if (e.key === 'ArrowRight') {
          e.preventDefault();
          const next = semTabs[(idx + 1) % semTabs.length];
          next.focus();
          selectSemester(next.getAttribute('data-cur-sem'), true);
        } else if (e.key === 'ArrowLeft') {
          e.preventDefault();
          const prev = semTabs[(idx - 1 + semTabs.length) % semTabs.length];
          prev.focus();
          selectSemester(prev.getAttribute('data-cur-sem'), true);
        }
      });
    });

    // Event delegation on syllabus table body for Expand Details & Preview PDF buttons
    if (tbodyEl) {
      bind(tbodyEl, 'click', function (e) {
        const expBtn = e.target.closest('[data-cur-expand]');
        if (expBtn) {
          const rowId = expBtn.getAttribute('data-cur-expand');
          const mainRow = tbodyEl.querySelector('[data-cur-row="' + rowId + '"]');
          const detailRow = tbodyEl.querySelector('[data-cur-detail="' + rowId + '"]');
          if (!detailRow) return;
          const nextOpen = detailRow.hidden;
          detailRow.hidden = !nextOpen;
          if (mainRow) mainRow.classList.toggle('is-expanded', nextOpen);
          expBtn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
          const spanEl = expBtn.querySelector('span');
          if (spanEl) spanEl.textContent = nextOpen ? 'Hide Details' : 'Syllabus Details';
          if (nextOpen && typeof gsap !== 'undefined' && profile && !profile.reducedMotion) {
            const box = detailRow.querySelector('.bca-syl-detail-box');
            if (box) gsap.fromTo(box, { y: -6, opacity: 0.4 }, { y: 0, opacity: 1, duration: 0.26, ease: 'power2.out', clearProps: 'transform,opacity' });
          }
          refreshScroll();
          return;
        }

        const prevBtn = e.target.closest('[data-cur-preview]');
        if (prevBtn) {
          const targetId = prevBtn.getAttribute('data-cur-preview');
          const found = verifiedPapers.find(function (p) { return p.id === targetId; });
          if (found) {
            updateInlinePdf(found, true);
            if (pdfDock && typeof pdfDock.scrollIntoView === 'function') {
              pdfDock.scrollIntoView({ behavior: (profile && profile.reducedMotion) ? 'auto' : 'smooth', block: 'nearest' });
            }
          }
        }
      });
    }

    if (searchInput) {
      bind(searchInput, 'input', function () {
        const val = searchInput.value || '';
        if (clearBtn) clearBtn.hidden = val.length === 0;
        buildTableRows(currentSem.subjects || [], val, !!currentSem.verified);
      });
    }

    function resetSearch() {
      if (searchInput) searchInput.value = '';
      if (clearBtn) clearBtn.hidden = true;
      buildTableRows(currentSem.subjects || [], '', !!currentSem.verified);
    }

    if (clearBtn) bind(clearBtn, 'click', resetSearch);
    if (resetSearchBtn) bind(resetSearchBtn, 'click', resetSearch);

    if (printBtn) {
      bind(printBtn, 'click', function () {
        if (typeof window.print === 'function') window.print();
      });
    }

    if (pdfToggleBtn) {
      bind(pdfToggleBtn, 'click', function () {
        pdfUserHidden = !pdfUserHidden;
        syncPdfVisibility();
      });
    }
    if (pdfHideBtn) {
      bind(pdfHideBtn, 'click', function () {
        pdfUserHidden = true;
        syncPdfVisibility();
      });
    }
    if (jumpSem1Btn) {
      bind(jumpSem1Btn, 'click', function () {
        pdfUserHidden = false;
        selectSemester('sem-1', true);
      });
    }

    inlinePaperBtns.forEach(function (btn) {
      bind(btn, 'click', function () {
        const pid = btn.getAttribute('data-cur-inline-paper');
        const found = verifiedPapers.find(function (p) { return p.id === pid; });
        if (found) updateInlinePdf(found, true);
      });
    });

    Array.from(scopeRoot.querySelectorAll('[data-bca-pdf-modal-open]')).forEach(function (btn) {
      bind(btn, 'click', function () {
        openPdfModal(btn, currentPdfSubj || verifiedPapers[0]);
      });
    });

    modalPaperBtns.forEach(function (btn) {
      bind(btn, 'click', function () {
        const pid = btn.getAttribute('data-cur-modal-paper');
        const found = verifiedPapers.find(function (p) { return p.id === pid; });
        if (found) updateInlinePdf(found, false);
        openPdfModal(btn, found || {
          id: pid,
          pdf_url: btn.getAttribute('data-pdf-url'),
          full_title: btn.getAttribute('data-pdf-title'),
          download_filename: btn.getAttribute('data-pdf-download')
        });
      });
    });

    modalCloseBtns.forEach(function (btn) {
      bind(btn, 'click', closePdfModal);
    });

    bind(document, 'keydown', function (e) {
      if (e.key === 'Escape' && modal && !modal.hidden) {
        closePdfModal();
      }
    });
  }

  function initSwiper(root, profile) {
    const swiperEl = root.querySelector('[data-bca-swiper]');
    if (!swiperEl || typeof Swiper === 'undefined') return;

    swiperInstance = new Swiper(swiperEl, {
      slidesPerView: 1,
      spaceBetween: 22,
      grabCursor: true,
      effect: profile.tier === 'desktop' && !profile.reducedMotion ? 'coverflow' : 'slide',
      coverflowEffect: {
        rotate: 8,
        stretch: 0,
        depth: 70,
        modifier: 1,
        slideShadows: false
      },
      navigation: {
        nextEl: swiperEl.querySelector('[data-bca-swiper-next]'),
        prevEl: swiperEl.querySelector('[data-bca-swiper-prev]')
      },
      pagination: {
        el: swiperEl.querySelector('.bca-swiper-pagination'),
        clickable: true
      },
      breakpoints: {
        680: { slidesPerView: 2 },
        1080: { slidesPerView: 3 }
      }
    });
  }

  function initGallery(root) {
    if (typeof GLightbox !== 'undefined' && root.querySelector('.bca-glightbox')) {
      lightboxInstance = GLightbox({ selector: '.bca-glightbox', touchNavigation: true });
    }
  }

  function init(root, profile) {
    destroy();
    const scope = root || document;
    initCards3D(scope, profile);
    initTechOrbit(scope);
    initCurriculumPortal(scope, profile);
    initSwiper(scope, profile);
    initGallery(scope);
  }

  function destroy() {
    document.body.style.overflow = '';
    if (global.NDLenis && typeof global.NDLenis.start === 'function') {
      global.NDLenis.start();
    }
    listeners.forEach(function (l) {
      l.el.removeEventListener(l.type, l.fn, l.opts);
    });
    listeners = [];
    tiltInstances.forEach(function (el) {
      if (el && el.vanillaTilt) el.vanillaTilt.destroy();
    });
    tiltInstances = [];
    customCards.forEach(function (c) {
      c.style.transform = '';
    });
    customCards = [];
    if (swiperInstance && typeof swiperInstance.destroy === 'function') {
      swiperInstance.destroy(true, true);
      swiperInstance = null;
    }
    if (lightboxInstance && typeof lightboxInstance.destroy === 'function') {
      lightboxInstance.destroy();
      lightboxInstance = null;
    }
  }

  global.BCAInteractions = { init: init, destroy: destroy };
})(window);
