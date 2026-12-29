/* N.D. Nakum College — Mini Admin Interactive Controller */
(function (global) {
  'use strict';

  function toast(message, variant) {
    const stack = document.getElementById('adm-toast-stack');
    if (!stack || !message) return;
    const item = document.createElement('div');
    item.className = 'adm-toast adm-toast--' + (variant || 'info');
    item.textContent = message;
    stack.appendChild(item);
    setTimeout(function () {
      item.remove();
    }, 4500);
  }

  function formatBytes(bytes) {
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
    if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return bytes + ' B';
  }

  function pulseElement(el) {
    if (!el) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    el.classList.remove('nd-value-pulse');
    void el.offsetWidth;
    el.classList.add('nd-value-pulse');
  }

  function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
  }

  function closeModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.hidden = true;
    if (id === 'adm-pdf-modal') {
      const iframe = document.getElementById('adm-pdf-iframe');
      if (iframe) iframe.src = 'about:blank';
    }
    const anyOpen = Array.from(document.querySelectorAll('.adm-modal')).some(function (m) { return !m.hidden; });
    if (!anyOpen) document.body.style.overflow = '';
  }

  function initSidebar() {
    const toggle = document.getElementById('adm-sidebar-toggle');
    const closeBtn = document.getElementById('adm-sidebar-close');
    const sidebar = document.getElementById('adm-sidebar');
    const backdrop = document.getElementById('adm-sidebar-backdrop');
    if (!toggle || !sidebar) return;

    function setOpen(open) {
      sidebar.classList.toggle('is-open', open);
      if (backdrop) backdrop.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', String(open));
    }

    toggle.addEventListener('click', function () { setOpen(!sidebar.classList.contains('is-open')); });
    if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
    if (backdrop) backdrop.addEventListener('click', function () { setOpen(false); });
  }

  function initModals() {
    document.querySelectorAll('[data-close-modal]').forEach(function (el) {
      el.addEventListener('click', function () {
        closeModal(el.getAttribute('data-close-modal'));
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        document.querySelectorAll('.adm-modal:not([hidden])').forEach(function (m) {
          closeModal(m.id);
        });
      }
    });

    document.addEventListener('click', function (e) {
      const pdfTrigger = e.target.closest('[data-preview-pdf]');
      if (pdfTrigger) {
        e.preventDefault();
        const url = pdfTrigger.getAttribute('data-preview-pdf');
        const dlUrl = pdfTrigger.getAttribute('data-download-pdf') || url;
        const title = pdfTrigger.getAttribute('data-preview-title') || 'Syllabus Document Preview';
        const titleEl = document.getElementById('adm-pdf-modal-title');
        const iframe = document.getElementById('adm-pdf-iframe');
        const dlLink = document.getElementById('adm-pdf-download-link');
        if (titleEl) titleEl.textContent = title;
        if (iframe) iframe.src = url;
        if (dlLink) dlLink.href = dlUrl;
        openModal('adm-pdf-modal');
        return;
      }

      const imgTrigger = e.target.closest('[data-preview-img]');
      if (imgTrigger) {
        e.preventDefault();
        const src = imgTrigger.getAttribute('data-preview-img');
        const title = imgTrigger.getAttribute('data-preview-title') || 'Image Preview';
        const titleEl = document.getElementById('adm-img-modal-title');
        const imgEl = document.getElementById('adm-img-preview-target');
        if (titleEl) titleEl.textContent = title;
        if (imgEl) imgEl.src = src;
        openModal('adm-img-modal');
        return;
      }

      const delTrigger = e.target.closest('[data-confirm-submit]');
      if (delTrigger) {
        e.preventDefault();
        const formId = delTrigger.getAttribute('data-confirm-submit');
        const msg = delTrigger.getAttribute('data-confirm-text') || 'Are you sure you want to delete this item permanently?';
        const form = document.getElementById(formId);
        const msgEl = document.getElementById('adm-confirm-message');
        const okBtn = document.getElementById('adm-confirm-ok');
        if (!form || !okBtn) return;
        if (msgEl) msgEl.textContent = msg;
        okBtn.onclick = function () {
          okBtn.disabled = true;
          closeModal('adm-confirm-modal');
          form.submit();
        };
        openModal('adm-confirm-modal');
      }
    });
  }

  function initIntelligentSyllabusEngine() {
    const form = document.getElementById('nd-intelligent-syllabus-form');
    const jsonEl = document.getElementById('nd-course-master-json');
    if (!form || !jsonEl || form.dataset.engineReady === '1') return;
    form.dataset.engineReady = '1';

    let master = { departments: [], courses: {} };
    try {
      master = JSON.parse(jsonEl.textContent || '{}');
    } catch (_) {
      return;
    }

    const courses = master.courses || {};
    const deptSel = document.getElementById('syl-department');
    const courseSel = document.getElementById('syl-course');
    const courseBox = document.getElementById('syl-course-box');
    const fullNameInput = document.getElementById('syl-full-name');
    const authorityInput = document.getElementById('syl-authority');
    const durationInput = document.getElementById('syl-duration');
    const periodSel = document.getElementById('syl-period');
    const periodBox = document.getElementById('syl-period-box');
    const periodLabelEl = document.getElementById('syl-period-label');
    const specWrap = document.getElementById('syl-spec-wrap');
    const specSel = document.getElementById('syl-spec');
    const subjNameWrap = document.getElementById('syl-subj-name-wrap');
    const subjNameInput = document.getElementById('syl-subj-name');
    const subjCodeWrap = document.getElementById('syl-subj-code-wrap');
    const subjCodeInput = document.getElementById('syl-subj-code');
    const titleInput = document.getElementById('syl-title');
    const inlineAlert = document.getElementById('syl-inline-alert');

    // Preview card nodes
    const previewCard = document.getElementById('syl-course-preview');
    const prevDisplay = document.getElementById('prev-course-display');
    const prevFull = document.getElementById('prev-course-full');
    const prevAuthType = document.getElementById('prev-authority-type');
    const prevAuthShort = document.getElementById('prev-authority-short');
    const prevDept = document.getElementById('prev-department');
    const prevAuthFull = document.getElementById('prev-authority-full');
    const prevDuration = document.getElementById('prev-duration');
    const prevStructure = document.getElementById('prev-structure');
    const prevPeriodsHead = document.getElementById('prev-periods-heading');
    const prevYearPills = document.getElementById('prev-year-pills');
    const prevRoute = document.getElementById('prev-route');

    // PDF Dropzone & Multi-PDF Batch Queue nodes
    const dropzone = document.getElementById('syl-dropzone');
    const pdfInput = document.getElementById('syl-pdf-input');
    const chooseBtn = document.getElementById('syl-choose-file-btn');
    const addMoreBtn = document.getElementById('syl-add-more-btn');
    const promptEl = document.getElementById('syl-dropzone-prompt');
    const selectedBar = document.getElementById('syl-selected-file-bar');
    const fileNameEl = document.getElementById('syl-file-name');
    const fileSizeEl = document.getElementById('syl-file-size');
    const filePreviewBtn = document.getElementById('syl-file-preview-btn');
    const fileClearBtn = document.getElementById('syl-file-clear-btn');
    const resetBtn = document.getElementById('syl-form-reset');
    const multiSemWrap = document.getElementById('nd-multi-sem-wrap');
    const multiSemCheckboxes = Array.from(document.querySelectorAll('#nd-multi-sem-grid input[name="semesters[]"]'));
    const multiSemAllBtn = document.getElementById('nd-multi-sem-all');
    const multiSemClearBtn = document.getElementById('nd-multi-sem-clear');
    const batchQueueEl = document.getElementById('nd-batch-queue');
    const batchListEl = document.getElementById('nd-batch-list');
    const batchCountEl = document.getElementById('nd-batch-count');
    const batchMetaPayloadEl = document.getElementById('syl-batch-meta-payload');

    let localPdfBlobUrl = null;
    let queuedBatchItems = [];
    let appendOnNextSelect = false;

    function getCheckedSemesters() {
      return multiSemCheckboxes.filter(function (cb) { return !cb.disabled && cb.checked; }).map(function (cb) { return cb.value; });
    }

    function syncPeriodFromMultiSem() {
      if (!periodSel) return;
      const checked = getCheckedSemesters();
      if (checked.length === 1 && periodSel.value !== checked[0]) {
        periodSel.value = checked[0];
        setPeriodHighlight();
        const cid = courseSel ? courseSel.value : '';
        if (cid && courses[cid]) maybeUpdateSuggestedTitle(courses[cid], false);
      } else if (checked.length > 1 && !periodSel.value) {
        periodSel.value = checked[0];
        setPeriodHighlight();
      }
      if (batchQueueEl && !batchQueueEl.hidden) {
        renderBatchQueue();
      }
    }

    function toggleMultiSemVisibility(dept) {
      if (!multiSemWrap) return;
      const isEdit = form.dataset.mode === 'edit';
      const show = !isEdit && dept === 'BCA';
      multiSemWrap.hidden = !show;
      multiSemCheckboxes.forEach(function (cb) {
        cb.disabled = !show;
        if (!show) cb.checked = false;
      });
    }

    function parseBcaFilenameMeta(filename) {
      const base = String(filename || '').replace(/\.pdf$/i, '');
      let sem = '';
      const semMatch = base.match(/\bsem(?:ester)?[\s_\-]*([1-6])\b/i);
      if (semMatch) {
        sem = 'sem-' + semMatch[1];
      }
      let subjCode = '';
      const codeMatch = base.match(/(?:^|[\s_\-])((?:BCA[\s_\-]*)?\d{3}(?:[\s_\-]*[A-Z])?)(?=[\s_\-]|$)/i);
      if (codeMatch) {
        subjCode = codeMatch[1].replace(/[\s_]+/g, '-').toUpperCase();
      }
      let cleanName = base
        .replace(/\b(?:microsoft\s+word|bca|sem(?:ester)?[\s_\-]*[1-6]|major[\s_\-]*\d*|minor[\s_\-]*\d*|20\d{2}[\s_\-]*\d{2,4})\b/ig, ' ')
        .replace(/[_\-]+/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
      if (!cleanName) cleanName = base.replace(/[_\-]+/g, ' ').trim();
      return { sem: sem, subject_code: subjCode, subject_name: cleanName };
    }

    function revokeBlob() {
      if (localPdfBlobUrl) {
        URL.revokeObjectURL(localPdfBlobUrl);
        localPdfBlobUrl = null;
      }
    }

    function revokeBatchBlobs() {
      queuedBatchItems.forEach(function (it) {
        if (it.blobUrl) URL.revokeObjectURL(it.blobUrl);
      });
      queuedBatchItems = [];
    }

    function syncInputFilesFromQueue() {
      if (!pdfInput || typeof DataTransfer === 'undefined') return;
      try {
        const dt = new DataTransfer();
        queuedBatchItems.forEach(function (it) { dt.items.add(it.file); });
        pdfInput.files = dt.files;
      } catch (_) {}
    }

    function syncBatchMetaPayload() {
      if (!batchMetaPayloadEl) return;
      if (queuedBatchItems.length <= 1 && getCheckedSemesters().length <= 1) {
        batchMetaPayloadEl.value = '';
        return;
      }
      const out = queuedBatchItems.map(function (it, idx) {
        return {
          index: idx,
          filename: it.file.name,
          semester: it.semester || '',
          subject_code: it.subject_code || '',
          subject_name: it.subject_name || '',
          syllabus_title: it.syllabus_title || ''
        };
      });
      batchMetaPayloadEl.value = JSON.stringify(out);
    }

    function renderBatchQueue() {
      if (!batchQueueEl || !batchListEl || !batchCountEl) return;
      if (queuedBatchItems.length <= 1) {
        batchQueueEl.hidden = true;
        batchListEl.innerHTML = '';
        batchCountEl.textContent = '0';
        syncBatchMetaPayload();
        return;
      }

      batchQueueEl.hidden = false;
      batchCountEl.textContent = String(queuedBatchItems.length);
      batchListEl.innerHTML = '';

      const cid = courseSel ? courseSel.value : '';
      const cInfo = cid && courses[cid] ? courses[cid] : null;
      const periods = (cInfo && cInfo.periods) ? cInfo.periods : { 'sem-1': 'Semester 1', 'sem-2': 'Semester 2', 'sem-3': 'Semester 3', 'sem-4': 'Semester 4', 'sem-5': 'Semester 5', 'sem-6': 'Semester 6' };
      const checkedMulti = getCheckedSemesters();

      queuedBatchItems.forEach(function (item, idx) {
        const card = document.createElement('div');
        card.className = 'nd-batch-item';

        const top = document.createElement('div');
        top.className = 'nd-batch-item__top';
        const fnStrong = document.createElement('strong');
        fnStrong.textContent = (idx + 1) + '. ' + item.file.name + ' (' + formatBytes(item.file.size) + ')';
        const actWrap = document.createElement('div');
        actWrap.className = 'adm-actions';

        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'adm-btn adm-btn--ghost adm-btn--xs';
        prevBtn.textContent = 'Preview';
        prevBtn.addEventListener('click', function () {
          if (!item.blobUrl) return;
          const titleEl = document.getElementById('adm-pdf-modal-title');
          const iframe = document.getElementById('adm-pdf-iframe');
          const dlLink = document.getElementById('adm-pdf-download-link');
          if (titleEl) titleEl.textContent = item.file.name;
          if (iframe) iframe.src = item.blobUrl;
          if (dlLink) dlLink.href = item.blobUrl;
          openModal('adm-pdf-modal');
        });

        const remBtn = document.createElement('button');
        remBtn.type = 'button';
        remBtn.className = 'adm-btn adm-btn--danger adm-btn--xs';
        remBtn.textContent = 'Remove';
        remBtn.addEventListener('click', function () {
          if (item.blobUrl) URL.revokeObjectURL(item.blobUrl);
          queuedBatchItems.splice(idx, 1);
          syncInputFilesFromQueue();
          if (queuedBatchItems.length === 0) {
            clearSelectedFile();
          } else if (queuedBatchItems.length === 1) {
            const single = queuedBatchItems[0].file;
            renderSelectedFileList([single], false);
            if (global.NDPdfExtractor) global.NDPdfExtractor.analyzeFile(single);
          } else {
            if (fileNameEl) fileNameEl.textContent = queuedBatchItems.length + ' PDFs Queued';
            if (fileSizeEl) fileSizeEl.textContent = formatBytes(queuedBatchItems.reduce(function (s, x) { return s + x.file.size; }, 0));
            renderBatchQueue();
          }
        });

        actWrap.append(prevBtn, remBtn);
        top.append(fnStrong, actWrap);

        const fields = document.createElement('div');
        fields.className = 'nd-batch-item__grid';

        // Semester selector per file
        const fSem = document.createElement('div');
        fSem.className = 'adm-field';
        const lSem = document.createElement('label');
        lSem.textContent = (cInfo && cInfo.period_field_label ? cInfo.period_field_label : 'Semester') + ' *';
        const bSem = document.createElement('div');
        bSem.className = 'adm-input-box';
        const sSem = document.createElement('select');
        if (checkedMulti.length > 1) {
          const optMulti = document.createElement('option');
          optMulti.value = 'checked_multi';
          optMulti.textContent = 'All Checked Semesters (' + checkedMulti.length + ')';
          if (item.semester === 'checked_multi') optMulti.selected = true;
          sSem.appendChild(optMulti);
        }
        Object.keys(periods).forEach(function (pk) {
          const o = document.createElement('option');
          o.value = pk;
          o.textContent = periods[pk];
          if (item.semester === pk) o.selected = true;
          sSem.appendChild(o);
        });
        sSem.addEventListener('change', function () {
          item.semester = sSem.value;
          syncBatchMetaPayload();
        });
        bSem.appendChild(sSem);
        fSem.append(lSem, bSem);

        // Title input
        const fTitle = document.createElement('div');
        fTitle.className = 'adm-field';
        const lTitle = document.createElement('label');
        lTitle.textContent = 'Syllabus Title *';
        const bTitle = document.createElement('div');
        bTitle.className = 'adm-input-box';
        const iTitle = document.createElement('input');
        iTitle.type = 'text';
        iTitle.maxLength = 160;
        iTitle.value = item.syllabus_title || '';
        iTitle.placeholder = 'Syllabus title';
        iTitle.addEventListener('input', function () {
          item.syllabus_title = iTitle.value;
          syncBatchMetaPayload();
        });
        bTitle.appendChild(iTitle);
        fTitle.append(lTitle, bTitle);

        // Subject Name
        const fSubj = document.createElement('div');
        fSubj.className = 'adm-field';
        const lSubj = document.createElement('label');
        lSubj.textContent = 'Subject Name (Optional)';
        const bSubj = document.createElement('div');
        bSubj.className = 'adm-input-box';
        const iSubj = document.createElement('input');
        iSubj.type = 'text';
        iSubj.maxLength = 140;
        iSubj.value = item.subject_name || '';
        iSubj.addEventListener('input', function () {
          item.subject_name = iSubj.value;
          syncBatchMetaPayload();
        });
        bSubj.appendChild(iSubj);
        fSubj.append(lSubj, bSubj);

        fields.append(fSem, fTitle, fSubj);
        card.append(top, fields);
        batchListEl.appendChild(card);
      });
      syncBatchMetaPayload();
    }

    function showError(msg) {
      if (!inlineAlert) return;
      inlineAlert.textContent = msg;
      inlineAlert.hidden = false;
      inlineAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function clearError() {
      if (!inlineAlert) return;
      inlineAlert.textContent = '';
      inlineAlert.hidden = true;
    }

    function clearSelectedFile() {
      revokeBlob();
      revokeBatchBlobs();
      if (pdfInput) pdfInput.value = '';
      if (selectedBar) selectedBar.hidden = true;
      if (promptEl) promptEl.hidden = false;
      if (fileNameEl) fileNameEl.textContent = '';
      if (fileSizeEl) fileSizeEl.textContent = '';
      if (batchQueueEl) batchQueueEl.hidden = true;
      if (batchListEl) batchListEl.innerHTML = '';
      if (batchMetaPayloadEl) batchMetaPayloadEl.value = '';
      if (global.NDPdfExtractor) global.NDPdfExtractor.clear();
    }

    function renderSelectedFileList(filesArray, appendMode) {
      const files = Array.from(filesArray || []).filter(Boolean);
      if (!files.length) {
        if (!appendMode) clearSelectedFile();
        return;
      }
      const maxMb = parseFloat((pdfInput && pdfInput.getAttribute('data-max-mb')) || '20');
      for (let i = 0; i < files.length; i++) {
        const f = files[i];
        const extOk = /\.pdf$/i.test(f.name);
        const mimeOk = !f.type || /^application\/(pdf|x-pdf|acrobat)$/i.test(f.type);
        if (!extOk || !mimeOk) {
          showError('Invalid file type "' + f.name + '". Please choose valid PDF documents (.pdf).');
          return;
        }
        if (f.size <= 0) {
          showError('PDF file "' + f.name + '" appears empty.');
          return;
        }
        if (f.size > maxMb * 1024 * 1024) {
          showError('File "' + f.name + '" exceeds the maximum allowed ' + maxMb + ' MB limit.');
          return;
        }
      }

      clearError();
      if (!appendMode) {
        revokeBlob();
        revokeBatchBlobs();
      }

      const checkedMulti = getCheckedSemesters();
      const defaultPeriod = (periodSel && periodSel.value) || (checkedMulti[0] || '');
      const cid = courseSel ? courseSel.value : '';
      const cInfo = cid && courses[cid] ? courses[cid] : null;
      const periods = (cInfo && cInfo.periods) ? cInfo.periods : {};

      files.forEach(function (f) {
        const exists = queuedBatchItems.some(function (q) { return q.file.name === f.name && q.file.size === f.size; });
        if (exists && appendMode) return;
        const parsed = parseBcaFilenameMeta(f.name);
        const chosenSem = parsed.sem || (checkedMulti.length > 1 ? 'checked_multi' : (defaultPeriod || Object.keys(periods)[0] || 'sem-1'));
        const semLbl = periods[chosenSem] || 'Syllabus';
        const autoTitle = (cInfo ? cInfo.display_name + ' - ' : '') + (chosenSem === 'checked_multi' ? '' : semLbl + ' ') + (parsed.subject_name ? '(' + parsed.subject_name + ')' : '');
        queuedBatchItems.push({
          file: f,
          blobUrl: URL.createObjectURL(f),
          semester: chosenSem,
          subject_code: parsed.subject_code,
          subject_name: parsed.subject_name,
          syllabus_title: autoTitle.replace(/\s+/g, ' ').trim()
        });
      });

      syncInputFilesFromQueue();

      if (queuedBatchItems.length === 1) {
        localPdfBlobUrl = queuedBatchItems[0].blobUrl;
        if (fileNameEl) fileNameEl.textContent = queuedBatchItems[0].file.name;
        if (fileSizeEl) fileSizeEl.textContent = formatBytes(queuedBatchItems[0].file.size);
        if (promptEl) promptEl.hidden = true;
        if (selectedBar) selectedBar.hidden = false;
        renderBatchQueue();
      } else {
        const totalSize = queuedBatchItems.reduce(function (sum, it) { return sum + it.file.size; }, 0);
        if (fileNameEl) fileNameEl.textContent = queuedBatchItems.length + ' Syllabus PDFs Selected';
        if (fileSizeEl) fileSizeEl.textContent = formatBytes(totalSize);
        const pgLbl = document.getElementById('syl-file-pages');
        if (pgLbl) pgLbl.textContent = 'Batch Queue Ready';
        if (promptEl) promptEl.hidden = true;
        if (selectedBar) selectedBar.hidden = false;
        if (global.NDPdfExtractor) global.NDPdfExtractor.clear();
        const banner = document.getElementById('syl-extraction-banner');
        if (banner) banner.hidden = true;
        renderBatchQueue();
      }
    }

    function setPeriodHighlight() {
      if (!prevYearPills || !periodSel) return;
      const chosen = periodSel.value || '';
      prevYearPills.querySelectorAll('[data-preview-period]').forEach(function (pill) {
        pill.classList.toggle('is-active', chosen !== '' && pill.getAttribute('data-preview-period') === chosen);
      });
    }

    function maybeUpdateSuggestedTitle(courseInfo, forceClear) {
      if (!titleInput) return;
      if (titleInput.dataset.userEdited === '1') return;
      const deptHint = (deptSel ? deptSel.value : '');
      toggleMultiSemVisibility(deptHint);
      const dropHintEl = document.getElementById('nd-pdf-drop-hint');
      const descArea = document.getElementById('syl-desc');
      if (dropHintEl) {
        dropHintEl.textContent = deptHint === 'BCA'
          ? 'Supports text PDFs, scanned MKBU PDFs (OCR), single subjects, or full semesters'
          : (deptHint === 'Nursing'
            ? 'Supports text PDFs, scanned GNC/MKBU PDFs (OCR), or full year curricula'
            : 'Supports text PDFs, scanned MKBU/GNC PDFs (OCR), single subjects, or full curricula');
      }
      if (descArea) {
        descArea.placeholder = deptHint === 'BCA'
          ? 'Optional BCA teaching notes, practical lab notes, or MKBU circular reference...'
          : 'Optional teaching notes, clinical hours note, or GNC/MKBU circular reference...';
      }

      if (!courseInfo) {
        titleInput.value = '';
        return;
      }
      const chosenVal = periodSel ? periodSel.value : '';
      if (chosenVal && courseInfo.periods && courseInfo.periods[chosenVal]) {
        titleInput.value = courseInfo.display_name + ' - ' + courseInfo.periods[chosenVal] + ' Syllabus';
      } else if (forceClear) {
        titleInput.value = '';
      }
    }

    function updatePreviewCard(courseInfo) {
      if (!previewCard) return;
      const deptHint = (deptSel ? deptSel.value : '');
      toggleMultiSemVisibility(deptHint);
      const dropHintEl = document.getElementById('nd-pdf-drop-hint');
      const descArea = document.getElementById('syl-desc');
      if (dropHintEl) {
        dropHintEl.textContent = deptHint === 'BCA'
          ? 'Supports text PDFs, scanned MKBU PDFs (OCR), single subjects, or full semesters'
          : (deptHint === 'Nursing'
            ? 'Supports text PDFs, scanned GNC/MKBU PDFs (OCR), or full year curricula'
            : 'Supports text PDFs, scanned MKBU/GNC PDFs (OCR), single subjects, or full curricula');
      }
      if (descArea) {
        descArea.placeholder = deptHint === 'BCA'
          ? 'Optional BCA teaching notes, practical lab notes, or MKBU circular reference...'
          : 'Optional teaching notes, clinical hours note, or GNC/MKBU circular reference...';
      }

      if (!courseInfo) {
        previewCard.classList.remove('is-visible');
        previewCard.hidden = true;
        return;
      }
      if (prevDisplay) prevDisplay.textContent = courseInfo.display_name;
      if (prevFull) prevFull.textContent = courseInfo.course_name;
      if (prevDept) prevDept.textContent = courseInfo.department;
      if (prevAuthFull) prevAuthFull.textContent = courseInfo.authority_full;
      if (prevAuthShort) {
        prevAuthShort.textContent = courseInfo.authority_short;
        pulseElement(prevAuthShort);
      }
      if (prevAuthType) {
        prevAuthType.textContent = courseInfo.authority_type;
        prevAuthType.className = 'nd-auth-type-badge ' + (courseInfo.authority_type === 'Nursing Council' ? 'is-council' : 'is-university');
        pulseElement(prevAuthType);
      }
      if (prevDuration) {
        prevDuration.textContent = courseInfo.duration_label;
        pulseElement(prevDuration);
      }
      if (prevStructure) prevStructure.textContent = courseInfo.academic_structure;
      if (prevPeriodsHead) {
        prevPeriodsHead.textContent = courseInfo.department === 'BCA' ? 'Available Semesters' : 'Available Academic Years';
      }
      if (prevRoute) prevRoute.textContent = courseInfo.frontend_route || '';

      if (prevYearPills) {
        prevYearPills.innerHTML = '';
        const pKeys = Object.keys(courseInfo.periods || {});
        pKeys.forEach(function (pk, idx) {
          const span = document.createElement('span');
          span.className = 'nd-year-pill';
          span.setAttribute('data-preview-period', pk);
          const b = document.createElement('b');
          b.textContent = String(idx + 1).padStart(2, '0');
          span.appendChild(b);
          span.appendChild(document.createTextNode(' ' + courseInfo.periods[pk]));
          prevYearPills.appendChild(span);
        });
        setPeriodHighlight();
      }

      previewCard.hidden = false;
      requestAnimationFrame(function () {
        previewCard.classList.add('is-visible');
      });
    }

    function applyContextFields(courseInfo, preserveSpec) {
      const specs = (courseInfo && courseInfo.specializations) || {};
      const hasSpecs = Object.keys(specs).length > 0;
      if (specWrap && specSel) {
        specWrap.hidden = !hasSpecs;
        specSel.disabled = !hasSpecs;
        if (hasSpecs) {
          const keepVal = preserveSpec ? (form.dataset.initialSpec || specSel.value) : '';
          specSel.innerHTML = '';
          Object.keys(specs).forEach(function (k) {
            const opt = document.createElement('option');
            opt.value = k;
            opt.textContent = specs[k];
            if (keepVal && keepVal === k) opt.selected = true;
            specSel.appendChild(opt);
          });
        } else {
          specSel.innerHTML = '';
        }
      }

      const showBcaSubj = !!(courseInfo && courseInfo.supports_subject_fields);
      if (subjNameWrap && subjNameInput) {
        subjNameWrap.hidden = !showBcaSubj;
        subjNameInput.disabled = !showBcaSubj;
      }
      if (subjCodeWrap && subjCodeInput) {
        subjCodeWrap.hidden = !showBcaSubj;
        subjCodeInput.disabled = !showBcaSubj;
      }
    }

    function populateCoursesForDept(dept, preserveCourseValue) {
      courseSel.innerHTML = '';
      if (!dept) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'Select Department First';
        courseSel.appendChild(opt);
        courseSel.value = '';
        courseSel.disabled = true;
        if (courseBox) courseBox.classList.add('is-disabled-box');
        return;
      }

      const defOpt = document.createElement('option');
      defOpt.value = '';
      defOpt.textContent = 'Select Course';
      courseSel.appendChild(defOpt);

      const matching = [];
      Object.keys(courses).forEach(function (cid) {
        if (courses[cid].department === dept) {
          matching.push(courses[cid]);
        }
      });

      matching.forEach(function (c) {
        const opt = document.createElement('option');
        opt.value = c.course_id;
        opt.textContent = c.display_name;
        if (preserveCourseValue && preserveCourseValue === c.course_id) {
          opt.selected = true;
        }
        courseSel.appendChild(opt);
      });

      courseSel.disabled = false;
      if (courseBox) courseBox.classList.remove('is-disabled-box');

      // Single-course department convenience when adding defaults to BCA or only 1 option?
      // Respect Phase 06: on Nursing there are 5 courses, stay unselected until user chooses;
      // on BCA if preserveCourseValue === 'bca' it selects BCA cleanly.
    }

    function syncPeriodForCourse(courseInfo, preservePeriodValue) {
      periodSel.innerHTML = '';
      const deptHint = (deptSel ? deptSel.value : '');
      toggleMultiSemVisibility(deptHint);
      const dropHintEl = document.getElementById('nd-pdf-drop-hint');
      const descArea = document.getElementById('syl-desc');
      if (dropHintEl) {
        dropHintEl.textContent = deptHint === 'BCA'
          ? 'Supports text PDFs, scanned MKBU PDFs (OCR), single subjects, or full semesters'
          : (deptHint === 'Nursing'
            ? 'Supports text PDFs, scanned GNC/MKBU PDFs (OCR), or full year curricula'
            : 'Supports text PDFs, scanned MKBU/GNC PDFs (OCR), single subjects, or full curricula');
      }
      if (descArea) {
        descArea.placeholder = deptHint === 'BCA'
          ? 'Optional BCA teaching notes, practical lab notes, or MKBU circular reference...'
          : 'Optional teaching notes, clinical hours note, or GNC/MKBU circular reference...';
      }

      if (!courseInfo) {
        const dept = deptSel ? deptSel.value : '';
        if (periodLabelEl) {
          periodLabelEl.textContent = dept === 'BCA' ? 'Semester' : (dept === 'Nursing' ? 'Academic Year' : 'Academic Year / Semester');
        }
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'Select Course First';
        periodSel.appendChild(opt);
        periodSel.value = '';
        periodSel.disabled = true;
        if (periodBox) periodBox.classList.add('is-disabled-box');
        return;
      }

      const lbl = courseInfo.period_field_label || 'Academic Year / Semester';
      if (periodLabelEl) periodLabelEl.textContent = lbl;

      const ph = document.createElement('option');
      ph.value = '';
      ph.textContent = 'Select ' + lbl;
      periodSel.appendChild(ph);

      const periods = courseInfo.periods || {};
      Object.keys(periods).forEach(function (pk) {
        const opt = document.createElement('option');
        opt.value = pk;
        opt.textContent = periods[pk];
        if (preservePeriodValue && preservePeriodValue === pk) {
          opt.selected = true;
        }
        periodSel.appendChild(opt);
      });

      periodSel.disabled = false;
      if (periodBox) periodBox.classList.remove('is-disabled-box');
    }

    function applyCourseSelection(preservePeriod, isInitial) {
      clearError();
      const dept = deptSel ? deptSel.value : '';
      const cid = courseSel ? courseSel.value : '';
      const courseInfo = (cid && courses[cid] && courses[cid].department === dept) ? courses[cid] : null;

      const deptHint = (deptSel ? deptSel.value : '');
      toggleMultiSemVisibility(deptHint);
      const dropHintEl = document.getElementById('nd-pdf-drop-hint');
      const descArea = document.getElementById('syl-desc');
      if (dropHintEl) {
        dropHintEl.textContent = deptHint === 'BCA'
          ? 'Supports text PDFs, scanned MKBU PDFs (OCR), single subjects, or full semesters'
          : (deptHint === 'Nursing'
            ? 'Supports text PDFs, scanned GNC/MKBU PDFs (OCR), or full year curricula'
            : 'Supports text PDFs, scanned MKBU/GNC PDFs (OCR), single subjects, or full curricula');
      }
      if (descArea) {
        descArea.placeholder = deptHint === 'BCA'
          ? 'Optional BCA teaching notes, practical lab notes, or MKBU circular reference...'
          : 'Optional teaching notes, clinical hours note, or GNC/MKBU circular reference...';
      }

      if (!courseInfo) {
        if (fullNameInput) fullNameInput.value = '';
        if (authorityInput) authorityInput.value = '';
        if (durationInput) durationInput.value = '';
        syncPeriodForCourse(null, '');
        applyContextFields(null, false);
        updatePreviewCard(null);
        if (!isInitial) maybeUpdateSuggestedTitle(null, true);
        return;
      }

      if (fullNameInput) {
        fullNameInput.value = courseInfo.course_name;
        if (!isInitial) pulseElement(fullNameInput);
      }
      if (authorityInput) {
        authorityInput.value = courseInfo.authority_display;
        if (!isInitial) pulseElement(authorityInput);
      }
      if (durationInput) {
        durationInput.value = courseInfo.duration_label;
        if (!isInitial) pulseElement(durationInput);
      }

      syncPeriodForCourse(courseInfo, preservePeriod ? (form.dataset.initialPeriod || '') : '');
      applyContextFields(courseInfo, !!isInitial);
      updatePreviewCard(courseInfo);

      if (!isInitial) {
        clearSelectedFile();
        maybeUpdateSuggestedTitle(courseInfo, true);
      }
    }

    function onDepartmentChange() {
      clearError();
      const dept = deptSel ? deptSel.value : '';
      if (fullNameInput) fullNameInput.value = '';
      if (authorityInput) authorityInput.value = '';
      if (durationInput) durationInput.value = '';
      clearSelectedFile();

      populateCoursesForDept(dept, dept === 'BCA' && form.dataset.defaultDept === 'BCA' ? 'bca' : '');
      applyCourseSelection(false, false);
    }

    if (deptSel) deptSel.addEventListener('change', onDepartmentChange);
    if (courseSel) courseSel.addEventListener('change', function () { applyCourseSelection(false, false); });
    if (periodSel) {
      periodSel.addEventListener('change', function () {
        clearError();
        setPeriodHighlight();
        const cid = courseSel ? courseSel.value : '';
        maybeUpdateSuggestedTitle(courses[cid] || null, false);
      });
    }

    if (titleInput) {
      titleInput.addEventListener('input', function () {
        titleInput.dataset.userEdited = titleInput.value.trim() !== '' ? '1' : '0';
      });
    }

    // Drag & Drop & Multi-File Selection Handlers
    if (chooseBtn && pdfInput) {
      chooseBtn.addEventListener('click', function () {
        appendOnNextSelect = false;
        pdfInput.click();
      });
    }
    if (addMoreBtn && pdfInput) {
      addMoreBtn.addEventListener('click', function () {
        appendOnNextSelect = true;
        pdfInput.click();
      });
    }
    multiSemCheckboxes.forEach(function (cb) {
      cb.addEventListener('change', syncPeriodFromMultiSem);
    });
    if (multiSemAllBtn) {
      multiSemAllBtn.addEventListener('click', function () {
        multiSemCheckboxes.forEach(function (cb) { if (!cb.disabled) cb.checked = true; });
        syncPeriodFromMultiSem();
      });
    }
    if (multiSemClearBtn) {
      multiSemClearBtn.addEventListener('click', function () {
        multiSemCheckboxes.forEach(function (cb) { cb.checked = false; });
        syncPeriodFromMultiSem();
      });
    }
    if (pdfInput) {
      pdfInput.addEventListener('change', function () {
        const picked = pdfInput.files && pdfInput.files.length ? Array.from(pdfInput.files) : [];
        const wasAppend = appendOnNextSelect;
        appendOnNextSelect = false;
        if (!picked.length) return;
        renderSelectedFileList(picked, wasAppend);
      });
    }
    if (fileClearBtn) {
      fileClearBtn.addEventListener('click', clearSelectedFile);
    }
    if (filePreviewBtn) {
      filePreviewBtn.addEventListener('click', function () {
        const targetUrl = localPdfBlobUrl || (queuedBatchItems[0] && queuedBatchItems[0].blobUrl);
        if (!targetUrl) return;
        const titleEl = document.getElementById('adm-pdf-modal-title');
        const iframe = document.getElementById('adm-pdf-iframe');
        const dlLink = document.getElementById('adm-pdf-download-link');
        if (titleEl) titleEl.textContent = (fileNameEl && fileNameEl.textContent) || 'Selected PDF Preview';
        if (iframe) iframe.src = targetUrl;
        if (dlLink) dlLink.href = targetUrl;
        openModal('adm-pdf-modal');
      });
    }
    if (dropzone && pdfInput) {
      ['dragenter', 'dragover'].forEach(function (evName) {
        dropzone.addEventListener(evName, function (e) {
          e.preventDefault();
          e.stopPropagation();
          dropzone.classList.add('is-dragover');
        });
      });
      ['dragleave', 'drop'].forEach(function (evName) {
        dropzone.addEventListener(evName, function (e) {
          e.preventDefault();
          e.stopPropagation();
          dropzone.classList.remove('is-dragover');
        });
      });
      dropzone.addEventListener('drop', function (e) {
        const files = e.dataTransfer && e.dataTransfer.files;
        if (!files || !files.length) return;
        const arr = Array.from(files);
        renderSelectedFileList(arr, queuedBatchItems.length > 0);
        if (queuedBatchItems.length === 1 && global.NDPdfExtractor) {
          global.NDPdfExtractor.analyzeFile(queuedBatchItems[0].file);
        }
      });
    }

    // Reset button handler
    if (resetBtn) {
      const performFormReset = function () {
        clearError();
        if (titleInput) {
          titleInput.dataset.userEdited = '0';
          titleInput.value = '';
        }
        clearSelectedFile();
        const defDept = form.dataset.defaultDept || '';
        if (deptSel) deptSel.value = defDept;
        populateCoursesForDept(defDept, defDept === 'BCA' ? 'bca' : '');
        applyCourseSelection(false, false);
        const sessEl = document.getElementById('syl-session');
        if (sessEl && global.ND_ADMIN && global.ND_ADMIN.currentAcademicYear && !document.querySelector('#nd-intelligent-syllabus-form input[name="id"]')) {
          sessEl.value = global.ND_ADMIN.currentAcademicYear;
          sessEl.dispatchEvent(new Event('change'));
        }
        const extractedPanel = document.getElementById('nd-extracted-panel');
        if (extractedPanel) extractedPanel.hidden = true;
        if (global.NDAdminUI && global.NDAdminUI.setStepperStep) {
          global.NDAdminUI.setStepperStep(1);
        }
        toast('Syllabus workspace reset.', 'info');
      };

      resetBtn.addEventListener('click', function () {
        if (document.getElementById('adm-reset-modal')) {
          openModal('adm-reset-modal');
        } else {
          performFormReset();
        }
      });

      const resetConfirmOk = document.getElementById('adm-reset-confirm-ok');
      if (resetConfirmOk) {
        resetConfirmOk.addEventListener('click', function () {
          closeModal('adm-reset-modal');
          performFormReset();
        });
      }
    }

    // Strict Client Validation hook attached before submit lock
    form._ndValidateBeforeSubmit = function () {
      clearError();
      const dept = deptSel ? deptSel.value.trim() : '';
      const cid = courseSel ? courseSel.value.trim() : '';
      const periodVal = periodSel ? periodSel.value.trim() : '';
      const titleVal = titleInput ? titleInput.value.trim() : '';
      const isEdit = form.dataset.mode === 'edit';
      const checkedMulti = getCheckedSemesters();
      const isMultiFile = !isEdit && queuedBatchItems.length > 1;

      if (!dept) {
        showError('Please select a Department (BCA or Nursing).');
        if (deptSel) deptSel.focus();
        return false;
      }
      const cInfo = courses[cid];
      if (!cid || !cInfo || cInfo.department !== dept) {
        showError('Please select a valid Course belonging to ' + dept + '.');
        if (courseSel) courseSel.focus();
        return false;
      }
      if ((!periodVal || !(cInfo.periods && cInfo.periods[periodVal])) && !checkedMulti.length && !isMultiFile) {
        showError('Please select a valid ' + (cInfo.period_field_label || 'Academic Year / Semester') + ' for ' + cInfo.display_name + '.');
        if (periodSel) periodSel.focus();
        return false;
      }
      if (!isMultiFile && !titleVal) {
        showError('Please enter a Syllabus Title.');
        if (titleInput) titleInput.focus();
        return false;
      }
      if (!isEdit && (!pdfInput || !pdfInput.files || !pdfInput.files.length)) {
        showError('Please choose or drop a valid Syllabus PDF file before saving.');
        if (chooseBtn) chooseBtn.focus();
        return false;
      }
      syncInputFilesFromQueue();
      syncBatchMetaPayload();
      if (global.NDPdfExtractor && !isMultiFile) {
        global.NDPdfExtractor.syncPayload();
      }
      const subPayloadEl = document.getElementById('syl-subjects-payload');
      const dupModeEl = document.getElementById('syl-duplicate-mode');
      if (subPayloadEl && subPayloadEl.value && dupModeEl && dupModeEl.value === 'ask') {
        try {
          const parsedSubs = JSON.parse(subPayloadEl.value);
          const dupItem = Array.isArray(parsedSubs) && parsedSubs.find(function (x) {
            return x && x.selected !== false && x.duplicate_record;
          });
          if (dupItem && dupItem.duplicate_record) {
            const msgNode = document.getElementById('adm-dup-message');
            if (msgNode) {
              msgNode.textContent = 'Existing syllabus record found for "' + (dupItem.subject_code || dupItem.subject_name || 'this subject') + '" (' + (dupItem.duplicate_record.syllabus_title || '') + '). Choose how you want to proceed:';
            }
            openModal('adm-duplicate-modal');
            return false;
          }
        } catch (_) {}
      }
      return true;
    };

    // Hydrate initial state (Edit preserves saved period & title without resetting)
    const initDept = form.dataset.initialDept || '';
    const initCourse = form.dataset.initialCourse || '';
    if (deptSel) deptSel.value = initDept;
    populateCoursesForDept(initDept, initCourse);
    applyCourseSelection(true, true);
  }

  function initDuplicateSubmitGuard() {
    document.querySelectorAll('form[data-admin-lock]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (form.dataset.submitting === '1') {
          e.preventDefault();
          return;
        }
        if (typeof form._ndValidateBeforeSubmit === 'function' && !form._ndValidateBeforeSubmit()) {
          e.preventDefault();
          return;
        }
        const pdfInp = form.querySelector('input[type="file"][data-max-mb]');
        if (pdfInp && pdfInp.files && pdfInp.files.length) {
          const maxMb = parseFloat(pdfInp.getAttribute('data-max-mb') || '20');
          for (let i = 0; i < pdfInp.files.length; i++) {
            if (pdfInp.files[i].size > maxMb * 1024 * 1024) {
              e.preventDefault();
              toast('Selected file "' + pdfInp.files[i].name + '" exceeds ' + maxMb + ' MB limit.', 'error');
              return;
            }
          }
        }
        form.dataset.submitting = '1';
        const btn = form.querySelector('button[type="submit"]');
        if (btn) {
          btn.disabled = true;
          btn.classList.add('is-loading');
          const lbl = btn.querySelector('[data-btn-label]');
          if (lbl) lbl.textContent = 'Processing...';
        }
      });
    });
  }

  function initMultiImagePreview() {
    document.querySelectorAll('input[type="file"][data-multi-preview]').forEach(function (input) {
      const targetId = input.getAttribute('data-multi-preview');
      const box = document.getElementById(targetId);
      if (!box) return;
      input.addEventListener('change', function () {
        box.innerHTML = '';
        const files = Array.from(input.files || []);
        files.forEach(function (file) {
          if (!/^image\/(jpeg|png|webp)$/i.test(file.type)) {
            toast('Unsupported image format skipped: ' + file.name, 'error');
            return;
          }
          const tile = document.createElement('div');
          tile.className = 'adm-img-tile';
          const img = document.createElement('img');
          const bar = document.createElement('div');
          bar.className = 'adm-img-tile__bar';
          bar.style.fontSize = '0.72rem';
          bar.textContent = file.name.slice(0, 18);
          const reader = new FileReader();
          reader.onload = function (ev) { img.src = ev.target.result; };
          reader.readAsDataURL(file);
          tile.append(img, bar);
          box.appendChild(tile);
        });
      });
    });
  }

  function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const inp = document.getElementById(btn.getAttribute('data-toggle-password'));
        if (!inp) return;
        inp.type = inp.type === 'password' ? 'text' : 'password';
      });
    });
  }

  function initClientFilters() {
    document.querySelectorAll('[data-filter-table]').forEach(function (container) {
      const tableSel = container.getAttribute('data-filter-table');
      const table = document.querySelector(tableSel);
      if (!table) return;
      const tbody = table.querySelector('tbody');
      const controls = Array.from(container.querySelectorAll('[data-filter-key]'));
      const pageSize = parseInt(table.getAttribute('data-paginate') || '0', 10);
      let currentPage = 1;
      let pagerBar = null;

      if (pageSize > 0 && table.parentElement) {
        pagerBar = document.createElement('div');
        pagerBar.className = 'adm-pagination';
        pagerBar.hidden = true;
        table.parentElement.insertAdjacentElement('afterend', pagerBar);
      }

      function renderPagination(matchedRows) {
        if (!pagerBar || pageSize <= 0) return;
        const total = matchedRows.length;
        const totalPages = Math.max(1, Math.ceil(total / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;

        const startIdx = (currentPage - 1) * pageSize;
        const endIdx = startIdx + pageSize;
        matchedRows.forEach(function (row, idx) {
          row.hidden = idx < startIdx || idx >= endIdx;
        });

        if (total <= pageSize) {
          pagerBar.hidden = true;
          pagerBar.innerHTML = '';
          return;
        }
        pagerBar.hidden = false;
        const showFrom = total === 0 ? 0 : startIdx + 1;
        const showTo = Math.min(total, endIdx);

        let html = '<span class="adm-pagination__info">Showing ' + showFrom + '&ndash;' + showTo + ' of ' + total + ' records</span>';
        html += '<div class="adm-pagination__controls">';
        html += '<button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-page="' + (currentPage - 1) + '"' + (currentPage <= 1 ? ' disabled' : '') + '>Prev</button>';
        for (let p = 1; p <= totalPages; p++) {
          if (totalPages > 7 && Math.abs(p - currentPage) > 1 && p !== 1 && p !== totalPages) {
            if (p === 2 || p === totalPages - 1) {
              html += '<span class="adm-pagination__dots">&hellip;</span>';
            }
            continue;
          }
          html += '<button type="button" class="adm-btn ' + (p === currentPage ? 'adm-btn--navy' : 'adm-btn--ghost') + ' adm-btn--xs" data-page="' + p + '">' + p + '</button>';
        }
        html += '<button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-page="' + (currentPage + 1) + '"' + (currentPage >= totalPages ? ' disabled' : '') + '>Next</button>';
        html += '</div>';
        pagerBar.innerHTML = html;

        pagerBar.querySelectorAll('button[data-page]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            const np = parseInt(btn.getAttribute('data-page') || '1', 10);
            if (!isNaN(np) && np >= 1 && np <= totalPages) {
              currentPage = np;
              apply(false);
            }
          });
        });
      }

      function apply(resetPage) {
        if (resetPage !== false) currentPage = 1;
        const rows = Array.from(table.querySelectorAll('tbody tr[data-row]'));
        const matched = [];
        const filters = {};
        controls.forEach(function (ctrl) {
          filters[ctrl.getAttribute('data-filter-key')] = (ctrl.value || '').trim().toLowerCase();
        });

        rows.forEach(function (row) {
          let ok = true;
          Object.keys(filters).forEach(function (k) {
            const want = filters[k];
            if (!want || want === 'all') return;
            if (k === 'q') {
              const txt = (row.getAttribute('data-search') || row.textContent || '').toLowerCase();
              if (txt.indexOf(want) === -1) ok = false;
            } else {
              const val = (row.getAttribute('data-' + k) || '').toLowerCase();
              if (val !== want) ok = false;
            }
          });
          row.hidden = !ok;
          if (ok) matched.push(row);
        });

        renderPagination(matched);

        const emptyNote = document.querySelector(tableSel + '-empty');
        if (emptyNote) emptyNote.hidden = matched.length > 0;
      }

      if (table.hasAttribute('data-sortable') && tbody) {
        const ths = Array.from(table.querySelectorAll('thead th'));
        ths.forEach(function (th, colIdx) {
          const label = (th.textContent || '').trim();
          if (!label || label === 'Actions' || label === 'Cover' || label === '#') return;
          th.classList.add('is-sortable');
          th.setAttribute('tabindex', '0');
          th.setAttribute('title', 'Click to sort by ' + label);
          const sortCol = function () {
            const curDir = th.getAttribute('data-sort-dir') === 'asc' ? 'desc' : 'asc';
            ths.forEach(function (other) { other.removeAttribute('data-sort-dir'); });
            th.setAttribute('data-sort-dir', curDir);
            const allRows = Array.from(tbody.querySelectorAll('tr[data-row]'));
            allRows.sort(function (a, b) {
              const aTxt = ((a.children[colIdx] && a.children[colIdx].textContent) || '').trim();
              const bTxt = ((b.children[colIdx] && b.children[colIdx].textContent) || '').trim();
              const cmp = aTxt.localeCompare(bTxt, undefined, { numeric: true, sensitivity: 'base' });
              return curDir === 'asc' ? cmp : -cmp;
            });
            allRows.forEach(function (r) { tbody.appendChild(r); });
            apply(true);
          };
          th.addEventListener('click', sortCol);
          th.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              sortCol();
            }
          });
        });
      }

      controls.forEach(function (ctrl) {
        ctrl.addEventListener(ctrl.tagName === 'INPUT' ? 'input' : 'change', function () { apply(true); });
      });

      // Apply immediately (handles pre-filled ?q= quick searches and initial pagination)
      apply(true);
    });
  }

  function setStepperStep(stepNum) {
    const stepper = document.getElementById('nd-syl-stepper');
    if (!stepper) return;
    stepper.querySelectorAll('.nd-stepper__item').forEach(function (item) {
      const s = parseInt(item.getAttribute('data-step') || '0', 10);
      item.classList.toggle('is-complete', s < stepNum);
      item.classList.toggle('is-active', s === stepNum);
    });
  }

  function initThemeAndShell() {
    const themeBtn = document.getElementById('adm-theme-toggle');
    if (themeBtn) {
      const themeLabelEl = document.getElementById('adm-theme-label');
      const resolveTheme = function (pref) {
        if (pref === 'system') {
          return (global.matchMedia && global.matchMedia('(prefers-color-scheme: light)').matches) ? 'light' : 'dark';
        }
        return pref === 'light' ? 'light' : 'dark';
      };
      const applyThemePref = function (pref) {
        const cleanPref = (pref === 'light' || pref === 'system') ? pref : 'dark';
        const resolved = resolveTheme(cleanPref);
        document.documentElement.setAttribute('data-adm-theme', resolved);
        document.documentElement.setAttribute('data-adm-theme-pref', cleanPref);
        try { localStorage.setItem('nd_admin_theme', cleanPref); } catch (e) {}
        themeBtn.setAttribute('aria-pressed', resolved === 'dark' ? 'true' : 'false');
        const nextLabel = cleanPref === 'dark' ? 'Dark' : (cleanPref === 'light' ? 'Light' : 'Auto');
        themeBtn.title = 'Theme: ' + nextLabel + ' (click to cycle Dark / Light / System)';
        if (themeLabelEl) themeLabelEl.textContent = nextLabel;
        global.dispatchEvent(new CustomEvent('nd:themechange', { detail: { pref: cleanPref, theme: resolved } }));
      };
      const initialPref = document.documentElement.getAttribute('data-adm-theme-pref') || 'dark';
      applyThemePref(initialPref);
      themeBtn.addEventListener('click', function () {
        const curPref = document.documentElement.getAttribute('data-adm-theme-pref') || 'dark';
        const order = ['dark', 'light', 'system'];
        const nextPref = order[(order.indexOf(curPref) + 1) % order.length];
        applyThemePref(nextPref);
      });
      if (global.matchMedia) {
        const mq = global.matchMedia('(prefers-color-scheme: light)');
        if (mq && mq.addEventListener) {
          mq.addEventListener('change', function () {
            if ((document.documentElement.getAttribute('data-adm-theme-pref') || 'dark') === 'system') {
              applyThemePref('system');
            }
          });
        }
      }
      global.NDAdminTheme = { apply: applyThemePref };
    }

    const collapseBtn = document.getElementById('adm-sidebar-collapse-btn');
    if (collapseBtn) {
      const syncCollapse = function (collapsed) {
        collapseBtn.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
      };
      syncCollapse(document.documentElement.getAttribute('data-adm-sidebar') === 'collapsed');
      collapseBtn.addEventListener('click', function () {
        const isCollapsed = document.documentElement.getAttribute('data-adm-sidebar') === 'collapsed';
        if (isCollapsed) {
          document.documentElement.removeAttribute('data-adm-sidebar');
          try { localStorage.setItem('nd_admin_sidebar_collapsed', '0'); } catch (e) {}
          syncCollapse(false);
        } else {
          document.documentElement.setAttribute('data-adm-sidebar', 'collapsed');
          try { localStorage.setItem('nd_admin_sidebar_collapsed', '1'); } catch (e) {}
          syncCollapse(true);
        }
      });
    }

    const profileMenu = document.getElementById('adm-profile-menu');
    const profileTrigger = document.getElementById('adm-profile-trigger');
    const profileDropdown = document.getElementById('adm-profile-dropdown');
    if (profileMenu && profileTrigger && profileDropdown) {
      const setMenuOpen = function (open) {
        profileDropdown.hidden = !open;
        profileTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      };
      profileTrigger.addEventListener('click', function (e) {
        e.stopPropagation();
        setMenuOpen(profileDropdown.hidden);
      });
      document.addEventListener('click', function (e) {
        if (!profileDropdown.hidden && !profileMenu.contains(e.target)) {
          setMenuOpen(false);
        }
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !profileDropdown.hidden) {
          setMenuOpen(false);
          profileTrigger.focus();
        }
      });
    }

    document.querySelectorAll('[data-open-logout-modal]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (profileDropdown) {
          profileDropdown.hidden = true;
          if (profileTrigger) profileTrigger.setAttribute('aria-expanded', 'false');
        }
        openModal('adm-logout-modal');
      });
    });

    // Live Academic Year Current badge updater
    [
      ['syl-session', 'syl-session-current-badge'],
      ['act-year', 'act-year-current-badge']
    ].forEach(function (pair) {
      const sel = document.getElementById(pair[0]);
      const badge = document.getElementById(pair[1]);
      if (!sel || !badge) return;
      const currentVal = sel.getAttribute('data-current-session') || '';
      const syncBadge = function () {
        badge.hidden = !currentVal || sel.value !== currentVal;
      };
      sel.addEventListener('change', syncBadge);
      syncBadge();
    });

    // Live stepper hooks for syllabus workspace
    const sylForm = document.getElementById('nd-intelligent-syllabus-form');
    if (sylForm) {
      const pdfInput = document.getElementById('syl-pdf-input');
      const extractedPanel = document.getElementById('nd-extracted-panel');
      const reviewObserver = function () {
        if (extractedPanel && !extractedPanel.hidden) {
          setStepperStep(4);
        } else if (pdfInput && pdfInput.files && pdfInput.files.length > 0) {
          setStepperStep(2);
        } else {
          setStepperStep(1);
        }
      };
      if (pdfInput) pdfInput.addEventListener('change', function () {
        if (pdfInput.files && pdfInput.files.length > 0) setStepperStep(2);
      });
      sylForm.addEventListener('submit', function () {
        setStepperStep(5);
      });
      if (extractedPanel && typeof MutationObserver !== 'undefined') {
        const mo = new MutationObserver(reviewObserver);
        mo.observe(extractedPanel, { attributes: true, attributeFilter: ['hidden'] });
      }
    }
  }

  function initStatCounters() {
    const els = Array.from(document.querySelectorAll('[data-counter-target]'));
    if (!els.length) return;
    const reduced = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;
    els.forEach(function (el) {
      const target = parseInt(el.getAttribute('data-counter-target') || '0', 10);
      if (isNaN(target) || target <= 0 || reduced) {
        el.textContent = String(isNaN(target) ? 0 : target);
        return;
      }
      const start = performance.now();
      const duration = 680;
      const tick = function (now) {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = String(Math.round(target * eased));
        if (p < 1) {
          requestAnimationFrame(tick);
        } else {
          el.textContent = String(target);
        }
      };
      requestAnimationFrame(tick);
    });
  }

  function initAutoDismiss() {
    document.querySelectorAll('[data-auto-dismiss]').forEach(function (el) {
      const ms = parseInt(el.getAttribute('data-auto-dismiss') || '5000', 10);
      setTimeout(function () {
        el.style.transition = 'opacity 0.35s ease';
        el.style.opacity = '0';
        setTimeout(function () { el.remove(); }, 360);
      }, ms);
    });
  }

  function initDashboardInteractiveControls() {
    // Notification bell popover
    const notifWrap = document.getElementById('adm-notif-wrap');
    const notifTrigger = document.getElementById('adm-notif-trigger');
    const notifPopover = document.getElementById('adm-notif-popover');
    if (notifWrap && notifTrigger && notifPopover) {
      const setNotifOpen = function (open) {
        notifPopover.hidden = !open;
        notifTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      };
      notifTrigger.addEventListener('click', function (e) {
        e.stopPropagation();
        setNotifOpen(notifPopover.hidden);
      });
      document.addEventListener('click', function (e) {
        if (!notifPopover.hidden && !notifWrap.contains(e.target)) {
          setNotifOpen(false);
        }
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !notifPopover.hidden) {
          setNotifOpen(false);
          notifTrigger.focus();
        }
      });
    }

    // Hero "Upload syllabus" split popover
    const uploadWrap = document.getElementById('adm-hero-upload-wrap');
    const uploadBtn = document.getElementById('adm-hero-upload-btn');
    const uploadMenu = document.getElementById('adm-hero-upload-menu');
    if (uploadWrap && uploadBtn && uploadMenu) {
      const setUpOpen = function (open) {
        uploadMenu.hidden = !open;
        uploadBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      };
      uploadBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        setUpOpen(uploadMenu.hidden);
      });
      document.addEventListener('click', function (e) {
        if (!uploadMenu.hidden && !uploadWrap.contains(e.target)) {
          setUpOpen(false);
        }
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !uploadMenu.hidden) {
          setUpOpen(false);
          uploadBtn.focus();
        }
      });
    }

    // Topbar Academic Year sync on repository / syllabus tables when not on dashboard
    const topbarAy = document.getElementById('adm-topbar-ay');
    const dashDataEl = document.getElementById('nd-dash-data');

    if (topbarAy && !dashDataEl) {
      topbarAy.addEventListener('change', function () {
        const val = (topbarAy.value || '').toLowerCase();
        const tableYearFilter = document.querySelector('[data-filter-table] [data-filter-key="session"], [data-filter-table] [data-filter-key="year"]');
        if (tableYearFilter) {
          const matchingOpt = Array.from(tableYearFilter.options).find(function (o) {
            return (o.value || '').toLowerCase() === val;
          });
          if (matchingOpt) {
            tableYearFilter.value = matchingOpt.value;
            tableYearFilter.dispatchEvent(new Event('change'));
            toast('Filtered records for AY ' + topbarAy.value, 'info');
          }
        }
      });
      return;
    }

    if (!dashDataEl) return;

    let dashData = null;
    try {
      dashData = JSON.parse(dashDataEl.textContent || '{}');
    } catch (e) {
      return;
    }

    const deptBtns = Array.from(document.querySelectorAll('[data-dash-dept]'));
    let activeDept = 'all';
    const currentActiveBtn = deptBtns.find(function (b) { return b.classList.contains('is-active'); });
    if (currentActiveBtn) activeDept = currentActiveBtn.getAttribute('data-dash-dept') || 'all';
    let activeAy = topbarAy ? topbarAy.value : 'all';

    function escHtml(str) {
      return String(str || '').replace(/[&<>"']/g, function (ch) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch] || ch;
      });
    }

    function renderDashboardView() {
      const syllabi = (dashData.syllabi || []).filter(function (r) {
        const dOk = activeDept === 'all' || r.department === activeDept;
        const yOk = activeAy === 'all' || r.academic_year === activeAy;
        return dOk && yOk;
      });
      const activities = (dashData.activities || []).filter(function (a) {
        const dOk = activeDept === 'all' || a.department === activeDept || a.department === 'college-wide';
        const yOk = activeAy === 'all' || a.academic_year === activeAy;
        return dOk && yOk;
      });

      const published = syllabi.filter(function (r) { return r.status === 'published'; }).length;
      const total = syllabi.length;
      const pending = Math.max(0, total - published);
      const bcaCnt = syllabi.filter(function (r) { return r.department === 'bca'; }).length;
      const nursingCnt = syllabi.filter(function (r) { return r.department === 'nursing'; }).length;
      const photos = activities.reduce(function (sum, a) { return sum + (a.photo_count || 0); }, 0);

      const pubEl = document.getElementById('dash-cnt-published');
      const bcaEl = document.getElementById('dash-cnt-bca');
      const nursEl = document.getElementById('dash-cnt-nursing');
      const phoEl = document.getElementById('dash-cnt-photos');
      if (pubEl) pubEl.textContent = String(published);
      if (bcaEl) bcaEl.textContent = String(bcaCnt);
      if (nursEl) nursEl.textContent = String(nursingCnt);
      if (phoEl) phoEl.textContent = String(photos);

      const sumPub = document.getElementById('dash-sum-pub');
      const sumDraft = document.getElementById('dash-sum-draft');
      if (sumPub) sumPub.textContent = published + ' Published';
      if (sumDraft) sumDraft.textContent = pending + ' Draft';

      const docsWrap = document.getElementById('dash-recent-docs-wrap');
      if (docsWrap) {
        const topDocs = syllabi.slice(0, 6);
        if (topDocs.length === 0) {
          docsWrap.innerHTML = '<div class="adm-empty"><p style="margin:0 0 0.85rem;">No syllabus documents uploaded for this filter yet.</p>' +
            '<a href="' + escHtml(activeDept === 'nursing' ? dashData.nursingUrl : dashData.bcaUrl) + '" class="adm-btn adm-btn--navy adm-btn--sm">Upload First Syllabus</a></div>';
        } else {
          docsWrap.innerHTML = '<div class="adm-table-wrap"><table class="adm-table adm-min-table"><thead><tr><th>Document</th><th>Department</th><th>Year</th><th>Status</th><th>Actions</th></tr></thead><tbody>' +
            topDocs.map(function (doc) {
              const badgeCls = doc.status === 'published' ? 'adm-badge--published' : 'adm-badge--draft';
              const statusTxt = doc.status ? (doc.status.charAt(0).toUpperCase() + doc.status.slice(1)) : 'Draft';
              const deptTxt = (doc.department || '').toUpperCase();
              const editBtn = doc.edit_url ? '<a href="' + escHtml(doc.edit_url) + '" class="adm-btn adm-btn--ghost adm-btn--xs">Edit</a>' : '';
              return '<tr><td><strong class="adm-min-doc-title">' + escHtml(doc.title) + '</strong><small class="adm-min-doc-meta">' + escHtml((doc.course || '') + ' \u2022 ' + (doc.period_label || '')) + '</small></td>' +
                '<td><span class="adm-badge adm-badge--dept">' + escHtml(deptTxt) + '</span></td>' +
                '<td><span class="adm-min-muted">' + escHtml(doc.academic_year) + '</span></td>' +
                '<td><span class="adm-badge ' + badgeCls + '">' + escHtml(statusTxt) + '</span></td>' +
                '<td><div class="adm-actions"><button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-preview-pdf="' + escHtml(doc.preview_url) + '" data-download-pdf="' + escHtml(doc.download_url) + '" data-preview-title="' + escHtml(doc.title) + '">Preview</button>' + editBtn + '</div></td></tr>';
            }).join('') +
            '</tbody></table></div>';
        }
      }
    }

    deptBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeDept = btn.getAttribute('data-dash-dept') || 'all';
        deptBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
        renderDashboardView();
      });
    });

    if (topbarAy) {
      topbarAy.addEventListener('change', function () {
        activeAy = topbarAy.value || 'all';
        renderDashboardView();
      });
    }

    // Subtle mouse-follow specular glint on Bento cards for fine pointer devices
    if (global.matchMedia && global.matchMedia('(hover: hover) and (pointer: fine)').matches && !global.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      document.querySelectorAll('.adm-bento-kpi').forEach(function (card) {
        card.addEventListener('mousemove', function (e) {
          const rect = card.getBoundingClientRect();
          if (!rect.width || !rect.height) return;
          const px = Math.round(((e.clientX - rect.left) / rect.width) * 100);
          const py = Math.round(((e.clientY - rect.top) / rect.height) * 100);
          card.style.setProperty('--glint-x', px + '%');
          card.style.setProperty('--glint-y', py + '%');
        });
      });
    }
  }

  function initSaaSShellFeatures() {
    const cfg = global.ND_ADMIN || {};

    // Quick Add popover
    const qaWrap = document.getElementById('adm-quickadd-wrap');
    const qaBtn = document.getElementById('adm-quickadd-trigger');
    const qaMenu = document.getElementById('adm-quickadd-menu');
    if (qaWrap && qaBtn && qaMenu) {
      const setOpen = function (open) {
        qaMenu.hidden = !open;
        qaBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      };
      qaBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        setOpen(qaMenu.hidden);
      });
      document.addEventListener('click', function (e) {
        if (!qaMenu.hidden && !qaWrap.contains(e.target)) setOpen(false);
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !qaMenu.hidden) { setOpen(false); qaBtn.focus(); }
      });
    }

    // Fullscreen toggle
    const fsBtn = document.getElementById('adm-fullscreen-btn');
    if (fsBtn && document.documentElement.requestFullscreen) {
      fsBtn.addEventListener('click', function () {
        if (!document.fullscreenElement) {
          document.documentElement.requestFullscreen().catch(function () {});
        } else {
          document.exitFullscreen().catch(function () {});
        }
      });
    }

    // PWA Help modal trigger
    document.querySelectorAll('[data-open-pwa-help]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const pd = document.getElementById('adm-profile-dropdown');
        if (pd) pd.hidden = true;
        openModal('adm-pwa-help-modal');
      });
    });

    // Global Command Palette (Ctrl+K / Cmd+K)
    const cmdOpenBtn = document.getElementById('adm-cmd-open-btn');
    const cmdModal = document.getElementById('adm-cmd-modal');
    const cmdInput = document.getElementById('adm-cmd-input');
    const cmdResults = document.getElementById('adm-cmd-results');
    if (cmdModal && cmdInput && cmdResults) {
      let cmdTimer = null;
      let activeIdx = -1;
      const escTxt = function (s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
          return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c] || c;
        });
      };
      const renderResults = function (items) {
        activeIdx = -1;
        if (!items || !items.length) {
          cmdResults.innerHTML = '<div class="adm-cmd-empty">No matching pages, courses, syllabus PDFs, or activities found.</div>';
          return;
        }
        const groups = {};
        items.forEach(function (it) {
          const g = it.group || 'Results';
          if (!groups[g]) groups[g] = [];
          groups[g].push(it);
        });
        let html = '';
        Object.keys(groups).forEach(function (gName) {
          html += '<div class="adm-cmd-group-label">' + escTxt(gName) + '</div>';
          groups[gName].forEach(function (it) {
            html += '<a href="' + escTxt(it.url) + '" class="adm-cmd-item" role="option">' +
              '<span class="adm-cmd-item__title">' + escTxt(it.title) + '</span>' +
              '<span class="adm-cmd-item__sub">' + escTxt(it.subtitle) + '</span></a>';
          });
        });
        cmdResults.innerHTML = html;
      };
      const runSearch = function (q) {
        if (!cfg.syncUrl) return;
        const url = cfg.syncUrl + '?action=search&q=' + encodeURIComponent(q || '');
        fetch(url, { credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (data) { if (data && data.ok) renderResults(data.results || []); })
          .catch(function () {
            cmdResults.innerHTML = '<div class="adm-cmd-empty">Unable to reach search API while offline.</div>';
          });
      };
      const openCmd = function () {
        openModal('adm-cmd-modal');
        setTimeout(function () { cmdInput.focus(); cmdInput.select(); }, 30);
        runSearch(cmdInput.value.trim());
      };
      if (cmdOpenBtn) cmdOpenBtn.addEventListener('click', openCmd);
      document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
          e.preventDefault();
          if (cmdModal.hidden) openCmd();
          else closeModal('adm-cmd-modal');
        }
      });
      cmdInput.addEventListener('input', function () {
        clearTimeout(cmdTimer);
        cmdTimer = setTimeout(function () { runSearch(cmdInput.value.trim()); }, 180);
      });
      cmdInput.addEventListener('keydown', function (e) {
        const items = Array.from(cmdResults.querySelectorAll('.adm-cmd-item'));
        if (!items.length) return;
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          activeIdx = (activeIdx + 1) % items.length;
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          activeIdx = (activeIdx - 1 + items.length) % items.length;
        } else if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) {
          e.preventDefault();
          window.location.href = items[activeIdx].href;
          return;
        } else {
          return;
        }
        items.forEach(function (el, idx) { el.classList.toggle('is-active', idx === activeIdx); });
        if (items[activeIdx]) items[activeIdx].scrollIntoView({ block: 'nearest' });
      });
    }

    // Online / Offline Banner & Cross-Device Sync Heartbeat
    const offlineBanner = document.getElementById('adm-offline-banner');
    const syncBanner = document.getElementById('adm-sync-banner');
    const connDot = document.getElementById('adm-conn-dot');
    const connLabel = document.getElementById('adm-conn-label');
    const connBadge = document.getElementById('adm-conn-badge');
    let baselineHash = null;

    const setConnState = function (state, text) {
      if (connDot) {
        connDot.className = 'adm-status-dot ' + (state === 'ok' ? 'adm-status-dot--ok' : (state === 'warn' ? 'adm-status-dot--warn' : 'adm-status-dot--err'));
      }
      if (connLabel) connLabel.textContent = text;
    };

    const updateOnlineUi = function () {
      const online = navigator.onLine;
      if (offlineBanner) offlineBanner.hidden = online;
      if (!online) setConnState('warn', 'Offline');
      else if (connLabel && connLabel.textContent === 'Offline') setConnState('ok', 'Synced');
    };
    updateOnlineUi();
    window.addEventListener('online', function () { updateOnlineUi(); doHeartbeat(); });
    window.addEventListener('offline', updateOnlineUi);

    const doHeartbeat = function () {
      if (!cfg.syncUrl || !navigator.onLine || document.hidden) return;
      fetch(cfg.syncUrl + '?action=heartbeat', { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) {
          if (r.status === 401) {
            setConnState('err', 'Expired');
            return null;
          }
          return r.json();
        })
        .then(function (data) {
          if (!data || !data.ok) return;
          if (baselineHash === null) {
            baselineHash = data.state_hash;
          } else if (data.state_hash && data.state_hash !== baselineHash) {
            if (syncBanner) syncBanner.hidden = false;
            setConnState('warn', 'Updated');
            return;
          }
          setConnState('ok', 'Synced');
        })
        .catch(function () {
          setConnState('warn', 'Retrying');
        });
    };

    if (connBadge) {
      connBadge.addEventListener('click', function () {
        if (syncBanner && !syncBanner.hidden) {
          window.location.reload();
        } else {
          doHeartbeat();
          toast('Checking server sync status...', 'info');
        }
      });
    }

    if (cfg.syncUrl) {
      setTimeout(doHeartbeat, 1200);
      setInterval(doHeartbeat, 45000);
    }

    // Service Worker Registration + Update Toast + PWA Install Prompt
    let deferredInstallPrompt = null;
    const installBtn = document.getElementById('adm-pwa-install-btn');
    window.addEventListener('beforeinstallprompt', function (e) {
      e.preventDefault();
      deferredInstallPrompt = e;
      if (installBtn) installBtn.hidden = false;
    });
    window.addEventListener('appinstalled', function () {
      deferredInstallPrompt = null;
      if (installBtn) installBtn.hidden = true;
      toast('Nakum Admin Pro installed successfully.', 'success');
    });
    if (installBtn) {
      installBtn.addEventListener('click', function () {
        if (!deferredInstallPrompt) {
          openModal('adm-pwa-help-modal');
          return;
        }
        deferredInstallPrompt.prompt();
        deferredInstallPrompt.userChoice.then(function () {
          deferredInstallPrompt = null;
          installBtn.hidden = true;
        }).catch(function () {});
      });
    }

    if ('serviceWorker' in navigator && cfg.swUrl && (window.isSecureContext || window.location.protocol === 'https:')) {
      navigator.serviceWorker.register(cfg.swUrl, { scope: './' }).then(function (reg) {
        if (reg.waiting) {
          toast('App update ready. Refresh to load the latest assets.', 'info');
        }
        reg.addEventListener('updatefound', function () {
          const nw = reg.installing;
          if (!nw) return;
          nw.addEventListener('statechange', function () {
            if (nw.state === 'installed' && navigator.serviceWorker.controller) {
              const stack = document.getElementById('adm-toast-stack');
              if (stack) {
                const t = document.createElement('div');
                t.className = 'adm-toast adm-toast--info';
                t.innerHTML = 'Update available. <button type="button" class="adm-btn adm-btn--gold adm-btn--xs" style="margin-left:0.5rem;">Reload</button>';
                t.querySelector('button').addEventListener('click', function () {
                  nw.postMessage({ type: 'SKIP_WAITING' });
                  window.location.reload();
                });
                stack.appendChild(t);
              }
            }
          });
        });
      }).catch(function () {});
    }

    // Back/forward cache safety: verify session stays fresh
    window.addEventListener('pageshow', function (ev) {
      if (ev.persisted) doHeartbeat();
    });
  }

  function initNeuMotion() {
    if (global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (typeof IntersectionObserver === 'undefined') return;
    const targets = Array.from(document.querySelectorAll('.adm-main-content .adm-card, .adm-main-content .adm-min-panel'));
    if (!targets.length) return;
    const vh = global.innerHeight || document.documentElement.clientHeight || 800;
    const io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-neu-inview');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.06, rootMargin: '0px 0px -24px 0px' });
    targets.forEach(function (el) {
      if (el.closest('.adm-min-dash-grid') || el.closest('.adm-modal')) return;
      const rect = el.getBoundingClientRect();
      if (rect.top > vh - 30) {
        el.classList.add('neu-reveal-ready');
        io.observe(el);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initThemeAndShell();
    initSaaSShellFeatures();
    initDashboardInteractiveControls();
    initNeuMotion();
    initSidebar();
    initModals();
    initIntelligentSyllabusEngine();
    initDuplicateSubmitGuard();
    initMultiImagePreview();
    initPasswordToggles();
    initClientFilters();
    initStatCounters();
    initAutoDismiss();
  });

  global.NDAdminUI = { toast: toast, openModal: openModal, closeModal: closeModal, setStepperStep: setStepperStep };
})(window);
