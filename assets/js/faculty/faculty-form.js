/**
 * Nakum Admin Pro — Clean Single-Page Dynamic Faculty Form Controller
 * Handles live department adaptation (BCA / Nursing), category skill tabs with
 * live selection counts, auto-synced Display Name, repeatable education &
 * overlap-safe experience rows, custom tags, draft/publish & dirty guard.
 */
(function () {
  'use strict';

  const form = document.getElementById('fac-wizard-form');
  if (!form) return;

  let dirty = false;
  let initialDept = form.getAttribute('data-initial-dept') || '';
  const isEdit = form.getAttribute('data-is-edit') === '1';

  const deptRadios = Array.from(form.querySelectorAll('input[name="department"]'));
  const deptCards = Array.from(form.querySelectorAll('.fac-dept-choice'));
  const bcaPanel = document.getElementById('fac-panel-bca');
  const nurPanel = document.getElementById('fac-panel-nursing');
  const bcaExtra = document.getElementById('fac-extra-bca');
  const nurExtra = document.getElementById('fac-extra-nursing');
  const qualList = document.getElementById('fac-edu-suggestions');
  const publishBtn = document.getElementById('fac-btn-publish');
  const draftBtn = document.getElementById('fac-btn-draft');
  const modeInput = document.getElementById('fac-submit-mode');

  function getSelectedDept() {
    const r = deptRadios.find(function (el) { return el.checked; });
    return r ? r.value : 'BCA';
  }

  function applyDepartmentUI(dept, confirmSwitch) {
    if (confirmSwitch && initialDept && initialDept !== dept && isEdit) {
      const ok = window.confirm(
        'Switching department from ' + initialDept + ' to ' + dept +
        ' will archive the previous department-specific fields safely and activate ' + dept + ' fields. Continue?'
      );
      if (!ok) {
        deptRadios.forEach(function (r) { r.checked = (r.value === initialDept); });
        return;
      }
      initialDept = dept;
    }

    deptCards.forEach(function (card) {
      const input = card.querySelector('input[type="radio"]');
      card.classList.toggle('is-selected', !!(input && input.checked));
    });

    if (bcaPanel) bcaPanel.style.display = dept === 'BCA' ? 'block' : 'none';
    if (nurPanel) nurPanel.style.display = dept === 'Nursing' ? 'block' : 'none';
    if (bcaExtra) bcaExtra.style.display = dept === 'BCA' ? 'block' : 'none';
    if (nurExtra) nurExtra.style.display = dept === 'Nursing' ? 'block' : 'none';

    if (qualList && window.FAC_DEPT_SUGGESTIONS) {
      const list = window.FAC_DEPT_SUGGESTIONS[dept] || [];
      qualList.innerHTML = list.map(function (item) {
        return '<option value="' + item.replace(/"/g, '&quot;') + '"></option>';
      }).join('');
    }
  }

  deptRadios.forEach(function (r) {
    r.addEventListener('change', function () {
      dirty = true;
      applyDepartmentUI(r.value, true);
    });
  });

  // Category Tab Switching (for clean BCA & Nursing skill pickers)
  form.querySelectorAll('[data-cat-group]').forEach(function (group) {
    const tabs = Array.from(group.querySelectorAll('[data-cat-tab]'));
    const scope = group.parentElement || form;
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        const key = tab.getAttribute('data-cat-tab');
        tabs.forEach(function (t) {
          const active = t === tab;
          t.classList.toggle('is-active', active);
          t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        scope.querySelectorAll('[data-cat-pane]').forEach(function (pane) {
          pane.classList.toggle('is-active', pane.getAttribute('data-cat-pane') === key);
        });
      });
    });
  });

  // Designation "Other" custom input toggle
  const desigSel = document.getElementById('fac-designation');
  const desigCustomWrap = document.getElementById('fac-desig-custom-wrap');
  if (desigSel && desigCustomWrap) {
    desigSel.addEventListener('change', function () {
      desigCustomWrap.style.display = desigSel.value === 'Other' ? 'block' : 'none';
    });
  }

  // Auto-sync Display Name from First Name + Last Name (until manually edited)
  const fName = form.querySelector('input[name="first_name"]');
  const mName = form.querySelector('input[name="middle_name"]');
  const lName = form.querySelector('input[name="last_name"]');
  const dispName = form.querySelector('input[name="display_name"]');
  let dispManual = !!(dispName && dispName.value.trim());

  if (dispName) {
    dispName.addEventListener('input', function () {
      dispManual = dispName.value.trim() !== '';
    });
  }
  [fName, mName, lName].forEach(function (el) {
    if (!el || !dispName) return;
    el.addEventListener('input', function () {
      if (!dispManual) {
        dispName.value = [fName ? fName.value : '', mName ? mName.value : '', lName ? lName.value : '']
          .map(function (s) { return (s || '').trim(); })
          .filter(Boolean).join(' ');
      }
    });
  });

  // Repeatable Education Rows
  const eduList = document.getElementById('fac-edu-list');
  const eduAddBtn = document.getElementById('fac-add-edu');
  const eduTpl = document.getElementById('fac-edu-template');
  if (eduAddBtn && eduList && eduTpl) {
    eduAddBtn.addEventListener('click', function () {
      const div = document.createElement('div');
      div.innerHTML = eduTpl.innerHTML.trim();
      eduList.appendChild(div.firstElementChild);
      dirty = true;
    });
    eduList.addEventListener('click', function (e) {
      const card = e.target.closest('.fac-repeat-card');
      if (!card) return;
      if (e.target.closest('[data-remove-row]')) {
        card.remove();
        dirty = true;
      } else if (e.target.closest('[data-move-up]') && card.previousElementSibling) {
        eduList.insertBefore(card, card.previousElementSibling);
      } else if (e.target.closest('[data-move-down]') && card.nextElementSibling) {
        eduList.insertBefore(card.nextElementSibling, card);
      }
    });
  }

  // Repeatable Experience Rows + Live Overlap-Safe Interval Merge Calculator
  const expList = document.getElementById('fac-exp-list');
  const expAddBtn = document.getElementById('fac-add-exp');
  const expTpl = document.getElementById('fac-exp-template');
  const expSummaryEl = document.getElementById('fac-exp-live-summary');

  function dateToMonthIdx(val) {
    const m = /^(\d{4})-(\d{2})/.exec((val || '').trim());
    if (!m) return null;
    return (parseInt(m[1], 10) * 12) + (parseInt(m[2], 10) - 1);
  }

  function mergeMonths(intervals) {
    if (!intervals.length) return 0;
    intervals.sort(function (a, b) { return a[0] - b[0]; });
    const merged = [intervals[0].slice()];
    for (let i = 1; i < intervals.length; i++) {
      const cur = intervals[i];
      const last = merged[merged.length - 1];
      if (cur[0] <= last[1]) {
        if (cur[1] > last[1]) last[1] = cur[1];
      } else {
        merged.push(cur.slice());
      }
    }
    return merged.reduce(function (acc, iv) { return acc + Math.max(0, iv[1] - iv[0]); }, 0);
  }

  function fmtMonths(m) {
    if (m <= 0) return '0 Months';
    const y = Math.floor(m / 12);
    const mo = m % 12;
    const parts = [];
    if (y > 0) parts.push(y + (y === 1 ? ' Year' : ' Years'));
    if (mo > 0) parts.push(mo + (mo === 1 ? ' Month' : ' Months'));
    return parts.join(' ');
  }

  function recalcExperience() {
    if (!expList || !expSummaryEl) return;
    const now = new Date();
    const nowIdx = (now.getFullYear() * 12) + now.getMonth();
    const all = [];
    const byType = { Teaching: [], Industry: [], Clinical: [], Research: [] };

    expList.querySelectorAll('.fac-repeat-card').forEach(function (card) {
      const sEl = card.querySelector('[name="exp_start[]"]');
      const eEl = card.querySelector('[name="exp_end[]"]');
      const cEl = card.querySelector('.fac-exp-current');
      const tEl = card.querySelector('[name="exp_type[]"]');
      if (cEl && eEl) eEl.disabled = cEl.checked;
      const sm = sEl ? dateToMonthIdx(sEl.value) : null;
      const em = (cEl && cEl.checked) ? nowIdx : (eEl ? dateToMonthIdx(eEl.value) : null);
      if (sm === null || em === null || em < sm) return;
      all.push([sm, em]);
      const tVal = tEl ? tEl.value : '';
      if (tVal.includes('Teaching')) byType.Teaching.push([sm, em]);
      else if (tVal.includes('Industry')) byType.Industry.push([sm, em]);
      else if (tVal.includes('Clinical')) byType.Clinical.push([sm, em]);
      else if (tVal.includes('Research')) byType.Research.push([sm, em]);
    });

    const total = mergeMonths(all);
    const pills = ['<span class="fac-exp-pill"><strong>Total:</strong> ' + fmtMonths(total) + '</span>'];
    Object.keys(byType).forEach(function (k) {
      const m = mergeMonths(byType[k]);
      if (m > 0) pills.push('<span class="fac-exp-pill"><strong>' + k + ':</strong> ' + fmtMonths(m) + '</span>');
    });
    expSummaryEl.innerHTML = pills.join('');
  }

  if (expAddBtn && expList && expTpl) {
    let expIdx = expList.querySelectorAll('.fac-repeat-card').length;
    expAddBtn.addEventListener('click', function () {
      const div = document.createElement('div');
      div.innerHTML = expTpl.innerHTML.replace(/__IDX__/g, String(expIdx++)).trim();
      expList.appendChild(div.firstElementChild);
      dirty = true;
    });
    expList.addEventListener('click', function (e) {
      const card = e.target.closest('.fac-repeat-card');
      if (card && e.target.closest('[data-remove-row]')) {
        card.remove();
        dirty = true;
        recalcExperience();
      }
    });
    expList.addEventListener('change', recalcExperience);
    recalcExperience();
  }

  // Searchable Tag Pickers + Custom Tag Adder + Live Tab Count Badges + Optional Levels
  document.querySelectorAll('.fac-tag-box').forEach(function (box) {
    const search = box.querySelector('.fac-tag-search');
    const grid = box.querySelector('.fac-tag-grid');
    const customInput = box.querySelector('.fac-tag-custom');
    const customBtn = box.querySelector('.fac-tag-add-btn');
    const inputName = box.getAttribute('data-input-name');
    const countKey = box.getAttribute('data-count-key');
    const hasLevels = box.getAttribute('data-has-levels') === '1';
    const levelsWrap = box.querySelector('.fac-skill-levels');

    function updateTabCount() {
      if (!countKey || !grid) return;
      const countEl = form.querySelector('[data-cat-count="' + countKey + '"]');
      if (countEl) {
        countEl.textContent = String(grid.querySelectorAll('input[type="checkbox"]:checked').length);
      }
    }

    function syncLevelRow(tag, checked) {
      if (!hasLevels || !levelsWrap) return;
      const safeKey = tag.replace(/"/g, '&quot;');
      const existing = levelsWrap.querySelector('[data-skill-key="' + safeKey + '"]');
      if (checked && !existing) {
        const row = document.createElement('div');
        row.className = 'fac-skill-lvl-row';
        row.setAttribute('data-skill-key', tag);
        const span = document.createElement('span');
        span.textContent = tag;
        const sel = document.createElement('select');
        sel.name = 'bca_skill_levels[' + tag + ']';
        ['', 'Beginner', 'Intermediate', 'Advanced', 'Expert'].forEach(function (optVal) {
          const opt = document.createElement('option');
          opt.value = optVal;
          opt.textContent = optVal === '' ? 'Optional Level' : optVal;
          sel.appendChild(opt);
        });
        row.appendChild(span);
        row.appendChild(sel);
        levelsWrap.appendChild(row);
      } else if (!checked && existing) {
        existing.remove();
      }
    }

    if (grid) {
      grid.addEventListener('change', function (e) {
        const chk = e.target.closest('input[type="checkbox"]');
        if (!chk) return;
        const lbl = chk.closest('.fac-tag-opt');
        if (lbl) lbl.classList.toggle('is-checked', chk.checked);
        syncLevelRow(chk.value, chk.checked);
        updateTabCount();
        dirty = true;
      });
    }

    if (search && grid) {
      search.addEventListener('input', function () {
        const q = search.value.trim().toLowerCase();
        grid.querySelectorAll('.fac-tag-opt').forEach(function (lbl) {
          lbl.style.display = !q || lbl.textContent.toLowerCase().includes(q) ? 'inline-flex' : 'none';
        });
      });
    }

    if (customBtn && customInput && grid && inputName) {
      function addCustom() {
        const val = customInput.value.trim();
        if (!val) return;
        const lbl = document.createElement('label');
        lbl.className = 'fac-tag-opt is-checked';
        const chk = document.createElement('input');
        chk.type = 'checkbox';
        chk.name = inputName;
        chk.value = val;
        chk.checked = true;
        lbl.appendChild(chk);
        lbl.appendChild(document.createTextNode(' ' + val));
        grid.appendChild(lbl);
        syncLevelRow(val, true);
        updateTabCount();
        customInput.value = '';
        dirty = true;
      }
      customBtn.addEventListener('click', addCustom);
      customInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); addCustom(); }
      });
    }

    updateTabCount();
  });

  // Minimal client-side validation on Publish (server validates strictly)
  function hasRequiredName() {
    const fn = fName ? fName.value.trim() : '';
    const dn = dispName ? dispName.value.trim() : '';
    if (!fn && !dn) {
      window.alert('Please enter First Name or Display Name.');
      if (fName) fName.focus();
      return false;
    }
    return true;
  }

  if (draftBtn && modeInput) {
    draftBtn.addEventListener('click', function () {
      if (!hasRequiredName()) return;
      modeInput.value = 'draft';
      dirty = false;
      form.submit();
    });
  }
  if (publishBtn && modeInput) {
    publishBtn.addEventListener('click', function (e) {
      if (!hasRequiredName()) {
        e.preventDefault();
        return;
      }
      modeInput.value = 'publish';
      dirty = false;
    });
  }

  form.addEventListener('input', function () { dirty = true; });
  window.addEventListener('beforeunload', function (e) {
    if (dirty) {
      e.preventDefault();
      e.returnValue = '';
    }
  });

  applyDepartmentUI(getSelectedDept(), false);
})();
