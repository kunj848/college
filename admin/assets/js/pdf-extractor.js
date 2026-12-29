/* ==========================================================================
   N.D. Nakum College — Intelligent PDF & OCR Syllabus Auto-Extractor
   Layer 1: PDF.js text + canvas rendering
   Layer 2: Tesseract.js Web Worker OCR (English & Gujarati) on scanned pages
   Layer 3: Server structured parser API (/api/syllabus-extract.php)
   ========================================================================== */
(function (global) {
  'use strict';

  const MAX_TEXT_SCAN_PAGES = 45;
  const MAX_AUTO_OCR_PAGES = 10;

  let pdfDoc = null;
  let currentFileBlobUrl = null;
  let currentPage = 1;
  let currentScale = 1.15;
  let renderInFlight = false;
  let extractedSubjects = [];
  let activeSubjectIndex = 0;
  let extractionMeta = null;
  let ocrCacheByPage = {};

  function el(id) {
    return document.getElementById(id);
  }

  function setProgress(stageLabel, pct, metaText, spinning) {
    const banner = el('syl-extraction-banner');
    const txt = el('syl-stage-text');
    const bar = el('syl-stage-progress');
    const meta = el('syl-stage-pages');
    const spin = el('syl-stage-spinner');
    if (banner) banner.hidden = false;
    if (txt) txt.textContent = stageLabel;
    if (bar) bar.style.width = Math.max(0, Math.min(100, pct)) + '%';
    if (meta && typeof metaText === 'string') meta.textContent = metaText;
    if (spin) spin.hidden = !spinning;
  }

  function renderWarnings(warnings) {
    const box = el('syl-extraction-warnings');
    if (!box) return;
    box.innerHTML = '';
    if (!Array.isArray(warnings) || !warnings.length) {
      box.hidden = true;
      return;
    }
    warnings.forEach(function (w) {
      const div = document.createElement('div');
      const level = w.level === 'danger' ? 'error' : (w.level === 'warning' ? 'warning' : 'info');
      div.className = 'adm-alert adm-alert--' + level;
      div.textContent = w.message || '';
      box.appendChild(div);
    });
    box.hidden = false;
  }

  function updatePdfControls() {
    const inp = el('pdf-page-input');
    const totalEl = el('pdf-page-total');
    const zoomLbl = el('pdf-zoom-label');
    const prevBtn = el('pdf-prev-page');
    const nextBtn = el('pdf-next-page');
    const total = pdfDoc ? pdfDoc.numPages : 1;

    if (inp) {
      inp.value = String(currentPage);
      inp.max = String(total);
    }
    if (totalEl) totalEl.textContent = String(total);
    if (zoomLbl) zoomLbl.textContent = Math.round(currentScale * 100) + '%';
    if (prevBtn) prevBtn.disabled = currentPage <= 1;
    if (nextBtn) nextBtn.disabled = currentPage >= total;
  }

  async function renderPdfPage(pageNumber) {
    const canvas = el('pdf-preview-canvas');
    const iframe = el('pdf-fallback-iframe');
    if (!pdfDoc || !canvas) {
      if (iframe && currentFileBlobUrl) {
        iframe.src = currentFileBlobUrl + '#page=' + Math.max(1, pageNumber);
        iframe.hidden = false;
        if (canvas) canvas.hidden = true;
      }
      return;
    }

    const total = pdfDoc.numPages || 1;
    currentPage = Math.max(1, Math.min(total, parseInt(pageNumber, 10) || 1));
    updatePdfControls();

    if (renderInFlight) return;
    renderInFlight = true;
    try {
      const page = await pdfDoc.getPage(currentPage);
      const viewport = page.getViewport({ scale: currentScale });
      const ctx = canvas.getContext('2d');
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      canvas.width = Math.floor(viewport.width * dpr);
      canvas.height = Math.floor(viewport.height * dpr);
      canvas.style.width = Math.floor(viewport.width) + 'px';
      canvas.style.height = Math.floor(viewport.height) + 'px';
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      canvas.hidden = false;
      if (iframe) iframe.hidden = true;
      await page.render({ canvasContext: ctx, viewport: viewport }).promise;
    } catch (_) {
      if (iframe && currentFileBlobUrl) {
        iframe.src = currentFileBlobUrl;
        iframe.hidden = false;
        canvas.hidden = true;
      }
    } finally {
      renderInFlight = false;
    }
  }

  function showEvidence(fieldLabel, ev) {
    const strip = el('pdf-evidence-strip');
    const title = el('pdf-evidence-title');
    const snip = el('pdf-evidence-snippet');
    if (!strip || !ev) return;
    if (title) {
      title.textContent = fieldLabel + (ev.page ? ' (PDF Page ' + ev.page + ' • ' + (ev.method || 'extracted') + ')' : '');
    }
    if (snip) {
      snip.textContent = ev.snippet || 'No exact snippet captured; review manually.';
    }
    strip.hidden = false;
    if (ev.page && pdfDoc) {
      renderPdfPage(ev.page);
    }
  }

  function setBadgeState(key, ev) {
    const btn = el('badge-' + key);
    if (!btn) return;
    const status = (ev && ev.status) || 'RED';
    btn.className = 'nd-vbadge nd-evidence-btn nd-vbadge--' + status.toLowerCase();
    btn.textContent = status === 'GREEN' ? 'Verified' : (status === 'YELLOW' ? 'Review' : (status === 'BLUE' ? 'Auto Config' : 'Missing'));
    btn.title = (ev && ev.snippet) ? ev.snippet : 'Click to inspect PDF source';
  }

  function syncPayloadHiddenInput() {
    const hiddenSubjects = el('syl-subjects-payload');
    const hiddenMeta = el('syl-extraction-meta-payload');
    const subjNameInp = el('syl-subj-name');
    const subjCodeInp = el('syl-subj-code');
    const titleInp = el('syl-title');

    if (hiddenSubjects) {
      hiddenSubjects.value = extractedSubjects.length ? JSON.stringify(extractedSubjects) : '';
    }
    if (hiddenMeta && extractionMeta) {
      hiddenMeta.value = JSON.stringify(extractionMeta);
    }

    const active = extractedSubjects[activeSubjectIndex] || extractedSubjects[0];
    if (active) {
      if (subjNameInp && !subjNameInp.disabled && active.subject_name) {
        subjNameInp.value = active.subject_name;
      }
      if (subjCodeInp && !subjCodeInp.disabled && active.subject_code) {
        subjCodeInp.value = active.subject_code;
      }
      if (titleInp && titleInp.dataset.userEdited !== '1' && active.subject_name) {
        const courseSel = el('syl-course');
        const periodSel = el('syl-period');
        const cLabel = courseSel && courseSel.selectedIndex >= 0 ? courseSel.options[courseSel.selectedIndex].textContent : '';
        const pLabel = periodSel && periodSel.selectedIndex >= 0 && periodSel.value ? periodSel.options[periodSel.selectedIndex].textContent : '';
        if (extractedSubjects.length > 1 && cLabel && pLabel) {
          titleInp.value = cLabel + ' - ' + pLabel + ' (' + extractedSubjects.length + ' Subjects)';
        } else if (active.subject_code) {
          titleInp.value = active.subject_code + ' — ' + active.subject_name;
        } else {
          titleInp.value = active.subject_name;
        }
      }
    }
  }

  function renderUnitsEditor(units) {
    const container = el('ext-units-list');
    if (!container) return;
    container.innerHTML = '';

    if (!Array.isArray(units) || !units.length) {
      const emptyP = document.createElement('p');
      emptyP.style.cssText = 'margin:0;font-size:0.8rem;color:var(--adm-muted);';
      emptyP.textContent = 'No structured unit headings detected yet. Click "+ Add Unit" to add units manually.';
      container.appendChild(emptyP);
      return;
    }

    units.forEach(function (u, uIdx) {
      const det = document.createElement('details');
      det.className = 'nd-unit-item';
      if (uIdx === 0) det.open = true;

      const sum = document.createElement('summary');
      const leftSpan = document.createElement('span');
      leftSpan.textContent = 'Unit ' + (u.unit_number || (uIdx + 1)) + ': ' + (u.unit_title || 'Untitled');

      const btnBar = document.createElement('span');
      btnBar.style.cssText = 'display:inline-flex;gap:0.25rem;';

      const upBtn = document.createElement('button');
      upBtn.type = 'button';
      upBtn.className = 'adm-btn adm-btn--ghost adm-btn--xs';
      upBtn.textContent = '↑';
      upBtn.disabled = uIdx === 0;
      upBtn.addEventListener('click', function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        const swap = units[uIdx - 1];
        units[uIdx - 1] = units[uIdx];
        units[uIdx] = swap;
        renderUnitsEditor(units);
        syncPayloadHiddenInput();
      });

      const downBtn = document.createElement('button');
      downBtn.type = 'button';
      downBtn.className = 'adm-btn adm-btn--ghost adm-btn--xs';
      downBtn.textContent = '↓';
      downBtn.disabled = uIdx === units.length - 1;
      downBtn.addEventListener('click', function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        const swap = units[uIdx + 1];
        units[uIdx + 1] = units[uIdx];
        units[uIdx] = swap;
        renderUnitsEditor(units);
        syncPayloadHiddenInput();
      });

      const delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.className = 'adm-btn adm-btn--danger adm-btn--xs';
      delBtn.textContent = '×';
      delBtn.addEventListener('click', function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        units.splice(uIdx, 1);
        renderUnitsEditor(units);
        syncPayloadHiddenInput();
      });

      btnBar.append(upBtn, downBtn, delBtn);
      sum.append(leftSpan, btnBar);

      const grid = document.createElement('div');
      grid.className = 'nd-unit-fields';

      function makeField(lblText, val, onChg, full) {
        const wrap = document.createElement('div');
        wrap.className = 'adm-field' + (full ? ' adm-field--full' : '');
        const lbl = document.createElement('label');
        lbl.textContent = lblText;
        const inp = full ? document.createElement('textarea') : document.createElement('input');
        if (full) {
          inp.className = 'adm-textarea';
          inp.rows = 2;
        } else {
          inp.type = 'text';
          inp.style.cssText = 'border:1px solid var(--adm-border);border-radius:8px;padding:0.42rem 0.6rem;background:var(--adm-input-bg);color:var(--text-primary);width:100%;';
        }
        inp.value = val || '';
        inp.addEventListener('input', function () {
          onChg(inp.value);
          leftSpan.textContent = 'Unit ' + (u.unit_number || (uIdx + 1)) + ': ' + (u.unit_title || 'Untitled');
          syncPayloadHiddenInput();
        });
        wrap.append(lbl, inp);
        return wrap;
      }

      grid.append(
        makeField('Unit Number', u.unit_number, function (v) { u.unit_number = v; }, false),
        makeField('Unit Title', u.unit_title, function (v) { u.unit_title = v; }, false),
        makeField('Teaching Hours', u.teaching_hours, function (v) { u.teaching_hours = v; }, false),
        makeField('Marks / Weightage', u.weightage, function (v) { u.weightage = v; }, false),
        makeField('Unit Topics & Subtopics', u.topics, function (v) { u.topics = v; }, true)
      );

      det.append(sum, grid);
      container.appendChild(det);
    });
  }

  function loadSubjectIntoInspector(index) {
    if (!extractedSubjects.length) return;
    activeSubjectIndex = Math.max(0, Math.min(extractedSubjects.length - 1, index));
    const s = extractedSubjects[activeSubjectIndex];

    const counterEl = el('ext-subj-counter');
    if (counterEl) {
      counterEl.textContent = 'Subject ' + (activeSubjectIndex + 1) + ' of ' + extractedSubjects.length;
    }

    const fieldMap = {
      'ext-subj-code': s.subject_code || '',
      'ext-subj-name': s.subject_name || '',
      'ext-subj-cat': s.subject_category || '',
      'ext-delivery-mode': s.delivery_mode || '',
      'ext-scheme': s.scheme || (extractionMeta && extractionMeta.scheme) || '',
      'ext-prereq': s.prerequisites || '',
      'ext-credits': s.credits !== null && typeof s.credits !== 'undefined' ? String(s.credits) : '',
      'ext-teaching-hours': s.teaching_hours || '',
      'ext-external-marks': s.external_marks !== null && typeof s.external_marks !== 'undefined' ? String(s.external_marks) : '',
      'ext-internal-marks': s.internal_marks !== null && typeof s.internal_marks !== 'undefined' ? String(s.internal_marks) : '',
      'ext-practical-marks': s.practical_marks !== null && typeof s.practical_marks !== 'undefined' ? String(s.practical_marks) : '',
      'ext-total-marks': s.total_marks !== null && typeof s.total_marks !== 'undefined' ? String(s.total_marks) : '',
      'ext-subj-desc': s.subject_description || '',
      'ext-outcomes': Array.isArray(s.learning_outcomes) ? s.learning_outcomes.join('\n') : '',
      'ext-ref-books': Array.isArray(s.reference_books) ? s.reference_books.join('\n') : '',
    };

    Object.keys(fieldMap).forEach(function (fid) {
      const node = el(fid);
      if (node) node.value = fieldMap[fid];
    });

    const evMap = s.field_evidence || {};
    ['subject_code', 'subject_name', 'subject_category', 'credits', 'total_marks', 'subject_description'].forEach(function (k) {
      setBadgeState(k, evMap[k]);
    });

    if (!Array.isArray(s.units)) s.units = [];
    renderUnitsEditor(s.units);
    renderSubjectsTable();

    if (s.page_start && pdfDoc) {
      renderPdfPage(s.page_start);
    }
    syncPayloadHiddenInput();
  }

  function renderSubjectsTable() {
    const tbody = el('nd-subjects-tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    extractedSubjects.forEach(function (s, idx) {
      const tr = document.createElement('tr');
      if (idx === activeSubjectIndex) tr.className = 'is-active-subject';

      const tdSel = document.createElement('td');
      const chk = document.createElement('input');
      chk.type = 'checkbox';
      chk.checked = s.selected !== false;
      chk.setAttribute('aria-label', 'Select subject ' + (s.subject_name || idx + 1));
      chk.addEventListener('change', function () {
        s.selected = chk.checked;
        syncPayloadHiddenInput();
      });
      tdSel.appendChild(chk);

      const tdCode = document.createElement('td');
      tdCode.innerHTML = '<strong>' + escapeHtml(s.subject_code || 'Missing') + '</strong>';

      const tdName = document.createElement('td');
      tdName.textContent = s.subject_name || 'Not detected — Enter manually';

      const tdCat = document.createElement('td');
      tdCat.textContent = s.subject_category || 'Requires verification';

      const tdCred = document.createElement('td');
      tdCred.textContent = s.credits || '—';

      const tdMarks = document.createElement('td');
      tdMarks.textContent = s.total_marks || '—';

      const tdPages = document.createElement('td');
      tdPages.textContent = (s.page_start || 1) + (s.page_end && s.page_end !== s.page_start ? '–' + s.page_end : '');

      const tdStat = document.createElement('td');
      const statSpan = document.createElement('span');
      const hasDup = !!s.duplicate_record;
      statSpan.className = 'nd-vbadge ' + (hasDup ? 'nd-vbadge--red' : (s.review_required ? 'nd-vbadge--yellow' : 'nd-vbadge--green'));
      statSpan.textContent = hasDup ? 'Duplicate' : (s.review_required ? 'Review' : 'Verified');
      tdStat.appendChild(statSpan);

      const tdAct = document.createElement('td');
      const actDiv = document.createElement('div');
      actDiv.className = 'adm-actions';

      const editBtn = document.createElement('button');
      editBtn.type = 'button';
      editBtn.className = 'adm-btn adm-btn--navy adm-btn--xs';
      editBtn.textContent = 'Edit';
      editBtn.addEventListener('click', function () {
        loadSubjectIntoInspector(idx);
      });
      actDiv.appendChild(editBtn);

      if (idx > 0) {
        const mergeBtn = document.createElement('button');
        mergeBtn.type = 'button';
        mergeBtn.className = 'adm-btn adm-btn--ghost adm-btn--xs';
        mergeBtn.textContent = 'Merge ↑';
        mergeBtn.title = 'Merge into subject above';
        mergeBtn.addEventListener('click', function () {
          const prev = extractedSubjects[idx - 1];
          prev.page_end = Math.max(prev.page_end || 1, s.page_end || 1);
          if (Array.isArray(s.units) && s.units.length) {
            prev.units = (prev.units || []).concat(s.units);
          }
          if (!prev.subject_code && s.subject_code) prev.subject_code = s.subject_code;
          if (!prev.credits && s.credits) prev.credits = s.credits;
          if (!prev.total_marks && s.total_marks) prev.total_marks = s.total_marks;
          extractedSubjects.splice(idx, 1);
          loadSubjectIntoInspector(Math.max(0, idx - 1));
        });
        actDiv.appendChild(mergeBtn);
      }

      if (extractedSubjects.length > 1) {
        const remBtn = document.createElement('button');
        remBtn.type = 'button';
        remBtn.className = 'adm-btn adm-btn--danger adm-btn--xs';
        remBtn.textContent = 'Remove';
        remBtn.addEventListener('click', function () {
          extractedSubjects.splice(idx, 1);
          loadSubjectIntoInspector(Math.min(activeSubjectIndex, extractedSubjects.length - 1));
        });
        actDiv.appendChild(remBtn);
      }

      tdAct.appendChild(actDiv);
      tr.append(tdSel, tdCode, tdName, tdCat, tdCred, tdMarks, tdPages, tdStat, tdAct);
      tbody.appendChild(tr);
    });
  }

  function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function bindInspectorInputs() {
    const bindings = [
      ['ext-subj-code', 'subject_code'],
      ['ext-subj-name', 'subject_name'],
      ['ext-subj-cat', 'subject_category'],
      ['ext-delivery-mode', 'delivery_mode'],
      ['ext-scheme', 'scheme'],
      ['ext-prereq', 'prerequisites'],
      ['ext-credits', 'credits'],
      ['ext-teaching-hours', 'teaching_hours'],
      ['ext-external-marks', 'external_marks'],
      ['ext-internal-marks', 'internal_marks'],
      ['ext-practical-marks', 'practical_marks'],
      ['ext-total-marks', 'total_marks'],
      ['ext-subj-desc', 'subject_description'],
    ];

    bindings.forEach(function (pair) {
      const node = el(pair[0]);
      const key = pair[1];
      if (!node || node.dataset.bound === '1') return;
      node.dataset.bound = '1';
      const evType = node.tagName === 'SELECT' ? 'change' : 'input';
      node.addEventListener(evType, function () {
        const s = extractedSubjects[activeSubjectIndex];
        if (!s) return;
        s[key] = node.value.trim() || null;
        if (s.field_evidence && s.field_evidence[key]) {
          s.field_evidence[key].status = s[key] ? 'GREEN' : 'RED';
          setBadgeState(key, s.field_evidence[key]);
        }
        renderSubjectsTable();
        syncPayloadHiddenInput();
      });
    });

    const outEl = el('ext-outcomes');
    if (outEl && outEl.dataset.bound !== '1') {
      outEl.dataset.bound = '1';
      outEl.addEventListener('input', function () {
        const s = extractedSubjects[activeSubjectIndex];
        if (!s) return;
        s.learning_outcomes = outEl.value.split(/\r?\n/).map(function (x) { return x.trim(); }).filter(Boolean);
        syncPayloadHiddenInput();
      });
    }

    const refEl = el('ext-ref-books');
    if (refEl && refEl.dataset.bound !== '1') {
      refEl.dataset.bound = '1';
      refEl.addEventListener('input', function () {
        const s = extractedSubjects[activeSubjectIndex];
        if (!s) return;
        s.reference_books = refEl.value.split(/\r?\n/).map(function (x) { return x.trim(); }).filter(Boolean);
        syncPayloadHiddenInput();
      });
    }

    document.querySelectorAll('.nd-evidence-btn').forEach(function (btn) {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', function () {
        const s = extractedSubjects[activeSubjectIndex];
        if (!s) return;
        const key = btn.getAttribute('data-ev-key');
        const ev = (s.field_evidence && s.field_evidence[key]) || null;
        showEvidence(key.replace(/_/g, ' ').toUpperCase(), ev || { page: s.page_start || 1, snippet: 'Manual entry field' });
      });
    });

    const addUnitBtn = el('ext-add-unit-btn');
    if (addUnitBtn && addUnitBtn.dataset.bound !== '1') {
      addUnitBtn.dataset.bound = '1';
      addUnitBtn.addEventListener('click', function () {
        const s = extractedSubjects[activeSubjectIndex];
        if (!s) return;
        if (!Array.isArray(s.units)) s.units = [];
        s.units.push({
          unit_number: s.units.length + 1,
          unit_title: 'Unit ' + (s.units.length + 1),
          topics: '',
          teaching_hours: '',
          weightage: '',
          page_number: currentPage,
        });
        renderUnitsEditor(s.units);
        syncPayloadHiddenInput();
      });
    }

    const addSubjBtn = el('ext-add-subject-btn');
    if (addSubjBtn && addSubjBtn.dataset.bound !== '1') {
      addSubjBtn.dataset.bound = '1';
      addSubjBtn.addEventListener('click', function () {
        extractedSubjects.push({
          selected: true,
          subject_name: '',
          subject_code: '',
          subject_category: '',
          delivery_mode: '',
          credits: null,
          total_marks: null,
          units: [],
          learning_outcomes: [],
          reference_books: [],
          page_start: currentPage,
          page_end: currentPage,
          field_evidence: {},
          review_required: true,
        });
        const ws = el('nd-smart-workspace');
        if (ws) ws.hidden = false;
        loadSubjectIntoInspector(extractedSubjects.length - 1);
      });
    }

    const selAllBtn = el('ext-select-all-btn');
    if (selAllBtn && selAllBtn.dataset.bound !== '1') {
      selAllBtn.dataset.bound = '1';
      selAllBtn.addEventListener('click', function () {
        const allChecked = extractedSubjects.every(function (s) { return s.selected !== false; });
        extractedSubjects.forEach(function (s) { s.selected = !allChecked; });
        renderSubjectsTable();
        syncPayloadHiddenInput();
      });
    }
  }

  async function runOcrOnCanvas(canvas, lang, pageNo, stepLabel) {
    if (typeof Tesseract === 'undefined' || typeof Tesseract.createWorker !== 'function') {
      return { text: '', confidence: null, error: 'Tesseract.js library unavailable' };
    }
    const worker = await Tesseract.createWorker(lang || 'eng', 1, {
      logger: function (m) {
        if (m && m.status === 'recognizing text' && typeof m.progress === 'number') {
          setProgress(stepLabel + ' (' + Math.round(m.progress * 100) + '%)', 45 + Math.round(m.progress * 35), 'OCR Page ' + pageNo, true);
        }
      },
    });
    try {
      const res = await worker.recognize(canvas);
      const data = res && res.data ? res.data : {};
      return {
        text: (data.text || '').trim(),
        confidence: typeof data.confidence === 'number' ? data.confidence : null,
      };
    } finally {
      await worker.terminate();
    }
  }

  async function renderOffscreenForOcr(pageNumber) {
    const page = await pdfDoc.getPage(pageNumber);
    const viewport = page.getViewport({ scale: 2.0 });
    const offCanvas = document.createElement('canvas');
    offCanvas.width = Math.floor(viewport.width);
    offCanvas.height = Math.floor(viewport.height);
    const ctx = offCanvas.getContext('2d');
    await page.render({ canvasContext: ctx, viewport: viewport }).promise;
    return offCanvas;
  }

  function formatPageTextItems(items) {
    if (!Array.isArray(items) || !items.length) return '';
    const lines = [];
    let lastY = null;
    let buf = [];
    items.forEach(function (it) {
      const str = (it.str || '').trim();
      const y = it.transform ? Math.round(it.transform[5]) : null;
      if (lastY !== null && y !== null && Math.abs(y - lastY) > 4) {
        if (buf.length) lines.push(buf.join(' '));
        buf = [];
      }
      if (str) buf.push(str);
      if (it.hasEOL && buf.length) {
        lines.push(buf.join(' '));
        buf = [];
      }
      lastY = y;
    });
    if (buf.length) lines.push(buf.join(' '));
    return lines.join('\n').trim();
  }

  async function sendToExtractorApi(pages, pdfTitle, totalPages, rawFile) {
    const form = el('nd-intelligent-syllabus-form');
    const url = form ? form.getAttribute('data-extract-url') : '';
    if (!url) throw new Error('Extraction endpoint URL missing.');

    const deptSel = el('syl-department');
    const courseSel = el('syl-course');
    const periodSel = el('syl-period');
    const sessionSel = el('syl-session');
    const useAiCb = el('syl-use-ai');
    const csrfToken = (global.ND_ADMIN && global.ND_ADMIN.csrfToken)
      || (global.NDAdminConfig && global.NDAdminConfig.csrfToken)
      || ((document.querySelector('#nd-intelligent-syllabus-form input[name="csrf_token"]') || {}).value)
      || '';

    const fd = new FormData();
    fd.append('csrf_token', csrfToken);
    fd.append('department', deptSel ? deptSel.value : '');
    fd.append('course', courseSel ? courseSel.value : '');
    fd.append('year_semester', periodSel ? periodSel.value : '');
    fd.append('academic_year', sessionSel ? sessionSel.value : '');
    fd.append('pdf_title', pdfTitle || '');
    fd.append('total_pages', String(totalPages || pages.length || 1));
    fd.append('use_ai', useAiCb && useAiCb.checked ? '1' : '0');

    if (pages && pages.length) {
      fd.append('pages_json', JSON.stringify(pages));
    } else if (rawFile) {
      fd.append('pdf_file', rawFile);
    }

    const resp = await fetch(url, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrfToken },
      body: fd,
    });
    const rawText = await resp.text();
    let json = null;
    try {
      json = rawText ? JSON.parse(rawText) : null;
    } catch (_) {
      throw new Error('Server returned an unexpected response while reading PDF (' + (resp.status || 'network error') + ').');
    }
    if (!resp.ok || !json || !json.ok) {
      throw new Error((json && json.message) || 'PDF extraction request failed.');
    }
    return json.data;
  }

  function applyExtractionResult(data) {
    extractionMeta = {
      document_type: data.document_type || '',
      total_pages: data.total_pages || 1,
      scheme: data.scheme || '',
      detected_university: data.detected_university || '',
      detected_semesters: data.detected_semesters || [],
      academic_session: data.academic_session || '',
      warnings: data.warnings || [],
    };

    const pagesCountEl = el('syl-file-pages');
    if (pagesCountEl) {
      pagesCountEl.textContent = (data.total_pages || 1) + ' Page' + ((data.total_pages || 1) === 1 ? '' : 's') + ' • ' + (data.document_type || 'Analyzed');
    }

    renderWarnings(data.warnings || []);

    // Never silently replace the administrator's selected academic year!
    const sessionSel = el('syl-session');
    if (sessionSel && data.academic_session && data.academic_session !== sessionSel.value) {
      if (global.NDAdminUI) {
        global.NDAdminUI.toast('Uploaded PDF mentions Academic Year ' + data.academic_session + ' while ' + sessionSel.value + ' is selected.', 'warning');
      }
    }

    // Auto-select Semester ONLY if user hasn't picked one yet and PDF clearly identifies a single semester
    const periodSel = el('syl-period');
    if (periodSel && !periodSel.disabled && !periodSel.value && data.semester) {
      const hasOpt = Array.from(periodSel.options).some(function (o) { return o.value === data.semester; });
      if (hasOpt) {
        periodSel.value = data.semester;
        periodSel.dispatchEvent(new Event('change'));
      }
    }

    extractedSubjects = Array.isArray(data.subjects) && data.subjects.length
      ? data.subjects.map(function (s) {
        return Object.assign({ selected: true }, s);
      })
      : [];

    const ws = el('nd-smart-workspace');
    if (ws) ws.hidden = false;

    const subjTableCard = el('nd-subjects-table-card');
    if (subjTableCard) {
      subjTableCard.hidden = extractedSubjects.length <= 1;
    }

    if (extractedSubjects.length) {
      loadSubjectIntoInspector(0);
    }
    setProgress('Ready for Review — ' + extractedSubjects.length + ' subject(s) structured', 100, (data.total_pages || 1) + ' Pages Analyzed', false);
  }

  async function analyzeFile(file) {
    if (!file) return;
    ocrCacheByPage = {};

    if (currentFileBlobUrl) URL.revokeObjectURL(currentFileBlobUrl);
    currentFileBlobUrl = URL.createObjectURL(file);

    const ocrLang = (el('syl-ocr-lang') && el('syl-ocr-lang').value) || 'eng';
    setProgress('Validating PDF...', 10, file.name, true);
    renderWarnings([]);

    if (typeof pdfjsLib === 'undefined') {
      // Pure PHP server fallback if CDN PDF.js failed to load
      try {
        setProgress('Uploading PDF to server text parser fallback...', 45, file.name, true);
        const data = await sendToExtractorApi([], file.name, 1, file);
        pdfDoc = null;
        updatePdfControls();
        renderPdfPage(1);
        applyExtractionResult(data);
      } catch (err) {
        setProgress('PDF inspection notice', 100, 'Manual entry active', false);
        renderWarnings([{ level: 'danger', message: err.message || 'Unable to parse PDF automatically. Manual entry remains available.' }]);
      }
      return;
    }

    try {
      if (pdfjsLib.GlobalWorkerOptions) {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
      }
      setProgress('Reading Document...', 18, file.name, true);
      const buf = await file.arrayBuffer();
      const loadingTask = pdfjsLib.getDocument({ data: buf });
      pdfDoc = await loadingTask.promise;

      const totalPages = pdfDoc.numPages || 1;
      const pagesCountEl = el('syl-file-pages');
      if (pagesCountEl) pagesCountEl.textContent = totalPages + ' Page' + (totalPages === 1 ? '' : 's');

      let pdfTitle = file.name;
      try {
        const meta = await pdfDoc.getMetadata();
        if (meta && meta.info && meta.info.Title) pdfTitle = String(meta.info.Title);
      } catch (_) {}

      await renderPdfPage(1);

      const scanLimit = Math.min(totalPages, MAX_TEXT_SCAN_PAGES);
      const pagesPayload = [];
      const scannedQueue = [];

      for (let p = 1; p <= scanLimit; p++) {
        setProgress('Extracting Text (Page ' + p + ' of ' + scanLimit + ')...', 20 + Math.round((p / scanLimit) * 20), totalPages + ' Pages', true);
        const pg = await pdfDoc.getPage(p);
        const tc = await pg.getTextContent();
        const txt = formatPageTextItems(tc.items);
        if (txt.length >= 35) {
          pagesPayload.push({ page: p, text: txt, source: 'pdf_text', confidence: null });
        } else {
          scannedQueue.push(p);
          pagesPayload.push({ page: p, text: txt, source: 'scanned_empty', confidence: null });
        }
      }

      if (scannedQueue.length) {
        const ocrTarget = scannedQueue.slice(0, MAX_AUTO_OCR_PAGES);
        for (let idx = 0; idx < ocrTarget.length; idx++) {
          const pgNum = ocrTarget[idx];
          setProgress('Performing OCR (' + ocrLang + ') on scanned page ' + pgNum + '...', 42 + Math.round((idx / ocrTarget.length) * 38), 'Scanned OCR ' + (idx + 1) + '/' + ocrTarget.length, true);
          const offCanvas = await renderOffscreenForOcr(pgNum);
          const ocrRes = await runOcrOnCanvas(offCanvas, ocrLang, pgNum, 'Performing OCR (Page ' + pgNum + ')');
          ocrCacheByPage[pgNum] = ocrRes;
          const entry = pagesPayload.find(function (x) { return x.page === pgNum; });
          if (entry && ocrRes.text) {
            entry.text = ocrRes.text;
            entry.source = 'ocr';
            entry.confidence = ocrRes.confidence;
          }
        }
      }

      setProgress('Identifying University, Semester & Subjects...', 86, 'Structuring extraction', true);
      const data = await sendToExtractorApi(pagesPayload, pdfTitle, totalPages, null);

      if (totalPages > MAX_TEXT_SCAN_PAGES) {
        data.warnings = data.warnings || [];
        data.warnings.push({
          level: 'info',
          code: 'LARGE_PDF_CAPPED',
          message: 'Large PDF (' + totalPages + ' pages): Initial scan analyzed the first ' + scanLimit + ' pages to keep browser responsive. Browse any page and click "OCR Page" if needed.',
        });
      }
      if (scannedQueue.length > MAX_AUTO_OCR_PAGES) {
        data.warnings = data.warnings || [];
        data.warnings.push({
          level: 'info',
          code: 'OCR_PAGE_LIMIT',
          message: 'Scanned PDF detected (' + scannedQueue.length + ' image pages). Automatic OCR scanned the first ' + MAX_AUTO_OCR_PAGES + ' scanned pages; browse further pages and click "OCR Page" if needed.',
        });
      }

      applyExtractionResult(data);
    } catch (err) {
      pdfDoc = null;
      const msg = (err && err.name === 'PasswordException')
        ? 'This PDF is password-protected or encrypted. Automatic extraction cannot unlock it; please unlock the PDF or enter fields manually.'
        : ((err && err.message) || 'Corrupted or unreadable PDF detected. Manual syllabus entry remains available.');
      setProgress('Extraction Unavailable — Manual Entry Ready', 100, 'Fallback active', false);
      renderWarnings([{ level: 'danger', message: msg }]);
      const ws = el('nd-smart-workspace');
      if (ws) ws.hidden = false;
      extractedSubjects = [{
        selected: true,
        subject_name: '',
        subject_code: '',
        subject_category: '',
        delivery_mode: '',
        units: [],
        learning_outcomes: [],
        reference_books: [],
        field_evidence: {},
        review_required: true,
      }];
      loadSubjectIntoInspector(0);
    }
  }

  async function loadPdfFromUrl(pdfUrl) {
    if (!pdfUrl || typeof pdfjsLib === 'undefined') return;
    if (pdfjsLib.GlobalWorkerOptions) {
      pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
    }
    try {
      const resp = await fetch(pdfUrl);
      if (!resp.ok) throw new Error('Unable to fetch stored PDF.');
      const blob = await resp.blob();
      const file = new File([blob], 'stored-syllabus.pdf', { type: 'application/pdf' });
      await analyzeFile(file);
    } catch (err) {
      renderWarnings([{ level: 'warning', message: err.message || 'Could not load PDF preview.' }]);
    }
  }

  function clearExtractor() {
    pdfDoc = null;
    extractedSubjects = [];
    extractionMeta = null;
    ocrCacheByPage = {};
    if (currentFileBlobUrl) {
      URL.revokeObjectURL(currentFileBlobUrl);
      currentFileBlobUrl = null;
    }
    const banner = el('syl-extraction-banner');
    const ws = el('nd-smart-workspace');
    const hidSub = el('syl-subjects-payload');
    const hidMeta = el('syl-extraction-meta-payload');
    const strip = el('pdf-evidence-strip');
    if (banner) banner.hidden = true;
    if (ws) ws.hidden = true;
    if (hidSub) hidSub.value = '';
    if (hidMeta) hidMeta.value = '';
    if (strip) strip.hidden = true;
  }

  function initViewerControls() {
    const prev = el('pdf-prev-page');
    const next = el('pdf-next-page');
    const pageInp = el('pdf-page-input');
    const zoomIn = el('pdf-zoom-in');
    const zoomOut = el('pdf-zoom-out');
    const fsBtn = el('pdf-fullscreen-btn');
    const ocrCurr = el('pdf-ocr-current-btn');

    if (prev) prev.addEventListener('click', function () { renderPdfPage(currentPage - 1); });
    if (next) next.addEventListener('click', function () { renderPdfPage(currentPage + 1); });
    if (pageInp) pageInp.addEventListener('change', function () { renderPdfPage(pageInp.value); });
    if (zoomIn) zoomIn.addEventListener('click', function () { currentScale = Math.min(2.4, currentScale + 0.2); renderPdfPage(currentPage); });
    if (zoomOut) zoomOut.addEventListener('click', function () { currentScale = Math.max(0.6, currentScale - 0.2); renderPdfPage(currentPage); });
    if (fsBtn) {
      fsBtn.addEventListener('click', function () {
        const pane = el('nd-pdf-viewer-panel');
        if (pane) pane.classList.toggle('is-fullscreen');
      });
    }
    if (ocrCurr) {
      ocrCurr.addEventListener('click', async function () {
        if (!pdfDoc) return;
        const lang = (el('syl-ocr-lang') && el('syl-ocr-lang').value) || 'eng';
        try {
          setProgress('Running on-demand OCR for Page ' + currentPage + '...', 55, 'Page ' + currentPage, true);
          const canvas = await renderOffscreenForOcr(currentPage);
          const res = await runOcrOnCanvas(canvas, lang, currentPage, 'OCR Page ' + currentPage);
          const data = await sendToExtractorApi([{ page: currentPage, text: res.text, source: 'ocr', confidence: res.confidence }], 'Page ' + currentPage, pdfDoc.numPages, null);
          applyExtractionResult(data);
        } catch (err) {
          setProgress('OCR Notice', 100, '', false);
          renderWarnings([{ level: 'warning', message: err.message || 'On-demand OCR failed.' }]);
        }
      });
    }
  }

  function init() {
    const form = el('nd-intelligent-syllabus-form');
    const pdfInput = el('syl-pdf-input');
    const reanalyzeBtn = el('syl-reanalyze-btn');
    const analyzeExistingBtn = el('syl-analyze-existing-btn');
    const openManualBtn = el('syl-open-manual-workspace');
    const saveDraftBtn = el('syl-save-draft-btn');
    const editJsonEl = el('nd-edit-subjects-json');

    if (!form) return;

    bindInspectorInputs();
    initViewerControls();

    // Pre-hydrate structured workspace if editing a structured record
    if (editJsonEl) {
      try {
        const parsed = JSON.parse(editJsonEl.textContent || '[]');
        if (Array.isArray(parsed) && parsed.length) {
          extractedSubjects = parsed;
          const ws = el('nd-smart-workspace');
          if (ws) ws.hidden = false;
          loadSubjectIntoInspector(0);
          const exUrl = form.getAttribute('data-existing-pdf-url');
          if (exUrl && typeof pdfjsLib !== 'undefined') {
            currentFileBlobUrl = exUrl;
          }
        }
      } catch (_) {}
    }

    if (pdfInput) {
      pdfInput.addEventListener('change', function () {
        if (!pdfInput.files || !pdfInput.files.length) return;
        if (pdfInput.files.length === 1) {
          analyzeFile(pdfInput.files[0]);
        } else {
          clearExtractor();
          const ws = el('nd-smart-workspace');
          if (ws) ws.hidden = true;
        }
      });
    }

    if (reanalyzeBtn) {
      reanalyzeBtn.addEventListener('click', function () {
        const file = pdfInput && pdfInput.files && pdfInput.files[0];
        if (file) {
          analyzeFile(file);
        } else {
          const exUrl = form.getAttribute('data-existing-pdf-url');
          if (exUrl) loadPdfFromUrl(exUrl);
        }
      });
    }

    if (analyzeExistingBtn) {
      analyzeExistingBtn.addEventListener('click', function () {
        const exUrl = form.getAttribute('data-existing-pdf-url');
        if (exUrl) loadPdfFromUrl(exUrl);
      });
    }

    if (openManualBtn) {
      openManualBtn.addEventListener('click', function () {
        const ws = el('nd-smart-workspace');
        if (!ws) return;
        ws.hidden = !ws.hidden;
        if (!ws.hidden && !extractedSubjects.length) {
          extractedSubjects = [{
            selected: true,
            subject_name: (el('syl-subj-name') && el('syl-subj-name').value) || '',
            subject_code: (el('syl-subj-code') && el('syl-subj-code').value) || '',
            subject_category: '',
            delivery_mode: '',
            units: [],
            learning_outcomes: [],
            reference_books: [],
            field_evidence: {},
            review_required: false,
          }];
          loadSubjectIntoInspector(0);
        }
      });
    }

    if (saveDraftBtn) {
      saveDraftBtn.addEventListener('click', function () {
        const statusSel = el('syl-status');
        if (statusSel) statusSel.value = 'draft';
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit(el('syl-submit-btn'));
        } else {
          form.submit();
        }
      });
    }

    // Intercept AJAX duplicate resolution only if subjects exist and duplicate_mode === 'ask'
    const dupModalUpdate = el('adm-dup-update');
    const dupModalRev = el('adm-dup-revision');
    const dupModalSkip = el('adm-dup-skip');
    const dupModeInp = el('syl-duplicate-mode');

    function submitWithDupMode(mode) {
      if (dupModeInp) dupModeInp.value = mode;
      if (global.NDAdminUI) global.NDAdminUI.closeModal('adm-duplicate-modal');
      form.dataset.submitting = '0';
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit(el('syl-submit-btn'));
      } else {
        form.submit();
      }
    }

    if (dupModalUpdate) dupModalUpdate.addEventListener('click', function () { submitWithDupMode('update_existing'); });
    if (dupModalRev) dupModalRev.addEventListener('click', function () { submitWithDupMode('save_revision'); });
    if (dupModalSkip) dupModalSkip.addEventListener('click', function () { submitWithDupMode('skip'); });
  }

  document.addEventListener('DOMContentLoaded', init);

  global.NDPdfExtractor = {
    analyzeFile: analyzeFile,
    loadPdfFromUrl: loadPdfFromUrl,
    clear: clearExtractor,
    syncPayload: syncPayloadHiddenInput,
  };
})(window);
