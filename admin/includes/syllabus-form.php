<?php
declare(strict_types=1);

/**
 * Shared Intelligent Course & PDF Auto-Extraction Syllabus Form
 * Integrates deterministic MKBU/GNC course detection with client PDF.js + Tesseract.js OCR,
 * two-column canvas preview + auto-fill verification workspace & multi-subject table.
 */

$formModeDefaultDept = $formModeDefaultDept ?? '';
$returnPage = $returnPage ?? 'nursing-syllabus.php';
$editDoc = $editDoc ?? null;

$isEdit = is_array($editDoc) && !empty($editDoc['id']);
$clientCourseConfig = nd_course_config_client_payload();
$subjectCategories = nd_subject_categories();
$deliveryModes = nd_delivery_modes();
$aiConfigured = nd_env_bool('SYLLABUS_AI_ENABLED', false) && nd_env('SYLLABUS_AI_API_KEY', '') !== '';

$initDept = $isEdit ? (string) ($editDoc['department'] ?? '') : $formModeDefaultDept;
$initCourseRaw = $isEdit
    ? (($initDept === 'BCA') ? 'bca' : (string) ($editDoc['course'] ?? ''))
    : ($initDept === 'BCA' ? 'bca' : '');
$initCourse = $initCourseRaw !== '' ? (nd_resolve_course_id($initCourseRaw) ?? '') : '';
$initCourseInfo = $initCourse !== '' ? getCourseDetails($initCourse) : null;

$initPeriod = $isEdit
    ? (($initDept === 'BCA') ? (string) ($editDoc['semester'] ?? '') : (string) ($editDoc['year_semester'] ?? ''))
    : '';
$initSpec = $isEdit ? (string) ($editDoc['specialization'] ?? '') : '';
$currentActiveSession = nd_current_academic_session();
$initSession = $isEdit ? (string) ($editDoc['academic_year'] ?? $currentActiveSession) : $currentActiveSession;
if ($initSession === '') {
    $initSession = $currentActiveSession;
}
$initTitle = $isEdit ? (string) ($editDoc['syllabus_title'] ?? '') : '';
$initStatus = $isEdit ? (string) ($editDoc['status'] ?? 'published') : 'published';
$initDesc = $isEdit ? (string) ($editDoc['description'] ?? '') : '';
$initSubjName = $isEdit ? (string) ($editDoc['subject_name'] ?? '') : '';
$initSubjCode = $isEdit ? (string) ($editDoc['subject_code'] ?? '') : '';

$sessionOptions = nd_academic_sessions($initSession);

$legacyPeriodWarning = false;
$availPeriods = [];
if ($initCourseInfo !== null) {
    $availPeriods = $initCourseInfo['periods'] ?? [];
    if ($isEdit && $initPeriod !== '' && !isset($availPeriods[$initPeriod])) {
        $legacyPeriodWarning = true;
    }
}

$periodLabelText = ($initCourseInfo !== null)
    ? ($initCourseInfo['period_field_label'] ?? 'Academic Year / Semester')
    : (($initDept === 'BCA') ? 'Semester' : (($initDept === 'Nursing') ? 'Academic Year' : 'Academic Year / Semester'));

$deptCourses = ($initDept !== '' && isset(nd_course_departments()[$initDept]))
    ? getDepartmentCourses($initDept)
    : [];

$initialEditSubjectPayload = [];
if ($isEdit) {
    $initialEditSubjectPayload = [[
        'selected' => true,
        'subject_name' => $editDoc['subject_name'] ?? $editDoc['syllabus_title'] ?? '',
        'subject_code' => $editDoc['subject_code'] ?? '',
        'subject_category' => $editDoc['subject_category'] ?? '',
        'category_note' => '',
        'delivery_mode' => $editDoc['delivery_mode'] ?? '',
        'scheme' => $editDoc['scheme'] ?? '',
        'prerequisites' => $editDoc['prerequisites'] ?? '',
        'credits' => $editDoc['credits'] ?? ($editDoc['total_credits'] ?? ''),
        'theory_credits' => $editDoc['theory_credits'] ?? '',
        'practical_credits' => $editDoc['practical_credits'] ?? '',
        'internal_marks' => $editDoc['internal_marks'] ?? '',
        'external_marks' => $editDoc['external_marks'] ?? '',
        'practical_marks' => $editDoc['practical_marks'] ?? '',
        'total_marks' => $editDoc['total_marks'] ?? '',
        'exam_duration' => $editDoc['exam_duration'] ?? '',
        'teaching_hours' => $editDoc['teaching_hours'] ?? '',
        'subject_description' => $editDoc['subject_description'] ?? $editDoc['description'] ?? '',
        'description_is_generated_summary' => !empty($editDoc['description_is_generated_summary']),
        'learning_outcomes' => $editDoc['learning_outcomes'] ?? [],
        'units' => $editDoc['units'] ?? [],
        'reference_books' => $editDoc['reference_books'] ?? [],
        'page_start' => $editDoc['page_start'] ?? 1,
        'page_end' => $editDoc['page_end'] ?? 1,
        'field_evidence' => $editDoc['extraction_meta']['field_evidence'] ?? [],
        'review_required' => false,
    ]];
}
?>

<section class="adm-card nd-syl-module glass-card">
  <div class="adm-card__head">
    <div>
      <span class="nd-syl-eyebrow">Deterministic Course &amp; PDF Auto-Extraction Engine</span>
      <h2><?= $isEdit ? 'Edit Syllabus &amp; Extracted Details' : 'Add, Scan &amp; Publish Syllabus PDF' ?></h2>
    </div>
    <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
      <?php if ($isEdit): ?>
        <a href="<?= esc(nd_admin_url($returnPage)) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Cancel Edit</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- 5-Step Syllabus Workflow Stepper -->
  <ol class="nd-stepper" id="nd-syl-stepper" aria-label="Syllabus submission steps">
    <li class="nd-stepper__item is-active" data-step="1"><span class="nd-stepper__num">1</span><span>Academic Info</span></li>
    <li class="nd-stepper__item" data-step="2"><span class="nd-stepper__num">2</span><span>Upload PDF</span></li>
    <li class="nd-stepper__item" data-step="3"><span class="nd-stepper__num">3</span><span>Extract Subjects</span></li>
    <li class="nd-stepper__item" data-step="4"><span class="nd-stepper__num">4</span><span>Review &amp; Edit</span></li>
    <li class="nd-stepper__item" data-step="5"><span class="nd-stepper__num">5</span><span>Save &amp; Publish</span></li>
  </ol>

  <?php if ($isEdit && $legacyPeriodWarning): ?>
    <div class="adm-alert adm-alert--warning" role="alert" style="margin-bottom:1.15rem;">
      <strong>Legacy Period Detected:</strong> The saved record uses <code><?= esc($initPeriod) ?></code>, which is outside the active period list for <?= esc($initCourseInfo['display_name'] ?? $initCourse) ?>. Please select a valid Academic Year / Semester before saving.
    </div>
  <?php endif; ?>

  <div class="nd-syl-layout">
    <form
      id="nd-intelligent-syllabus-form"
      class="nd-syl-form"
      method="post"
      action="<?= esc(nd_admin_url('actions/syllabus-actions.php')) ?>"
      enctype="multipart/form-data"
      data-admin-lock
      data-mode="<?= $isEdit ? 'edit' : 'add' ?>"
      data-default-dept="<?= esc($formModeDefaultDept) ?>"
      data-initial-dept="<?= esc($initDept) ?>"
      data-initial-course="<?= esc($initCourse) ?>"
      data-initial-period="<?= esc($initPeriod) ?>"
      data-initial-spec="<?= esc($initSpec) ?>"
      data-extract-url="<?= esc(page_url('api/syllabus-extract.php')) ?>"
      data-existing-pdf-url="<?= $isEdit ? esc(nd_syllabus_media_url((string) $editDoc['id'], 'preview')) : '' ?>"
      novalidate
    >
      <?= nd_admin_csrf_field() ?>
      <input type="hidden" name="action" value="save_syllabus">
      <input type="hidden" name="return_to" value="<?= esc($returnPage) ?>">
      <input type="hidden" id="syl-subjects-payload" name="subjects_json" value="">
      <input type="hidden" id="syl-batch-meta-payload" name="batch_meta_json" value="">
      <input type="hidden" id="syl-duplicate-mode" name="duplicate_mode" value="ask">
      <input type="hidden" id="syl-extraction-meta-payload" name="extraction_meta_json" value="">
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= esc($editDoc['id']) ?>">
        <input type="hidden" name="expected_updated_at" value="<?= esc((string) ($editDoc['updated_at'] ?? '')) ?>">
      <?php endif; ?>

      <div id="syl-inline-alert" class="adm-alert adm-alert--error" role="alert" hidden></div>

      <div class="adm-form-grid">
        <div class="adm-form-section-head adm-field--full">
          <span class="adm-step-chip">Step 1</span>
          <h3>Academic &amp; Course Setup</h3>
        </div>
        <!-- FIELD 01: Select Department -->
        <div class="adm-field">
          <label for="syl-department">Select Department <span class="adm-req">*</span></label>
          <div class="adm-input-box">
            <select id="syl-department" name="department" required>
              <option value="">Select Department</option>
              <?php foreach (nd_course_departments() as $deptKey => $deptLabel): ?>
                <option value="<?= esc($deptKey) ?>" <?= ($initDept === $deptKey) ? 'selected' : '' ?>><?= esc($deptLabel) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- FIELD 02: Select Course -->
        <div class="adm-field">
          <label for="syl-course">Select Course <span class="adm-req">*</span></label>
          <div class="adm-input-box <?= empty($deptCourses) ? 'is-disabled-box' : '' ?>" id="syl-course-box">
            <select id="syl-course" name="course" required <?= empty($deptCourses) ? 'disabled' : '' ?>>
              <option value=""><?= empty($deptCourses) ? 'Select Department First' : 'Select Course' ?></option>
              <?php foreach ($deptCourses as $cid => $cMeta): ?>
                <option value="<?= esc($cid) ?>" <?= ($initCourse === $cid) ? 'selected' : '' ?>><?= esc($cMeta['display_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- FIELD 03: Course Full Name (Read-only, Auto-filled) -->
        <div class="adm-field adm-field--full">
          <label for="syl-full-name" class="nd-autofill-label">
            <span>Course Full Name</span>
            <span class="nd-lock-tag" title="Automatically determined by course configuration">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              Auto-filled
            </span>
          </label>
          <div class="adm-input-box nd-readonly-box">
            <input id="syl-full-name" type="text" readonly tabindex="-1" value="<?= esc($initCourseInfo['course_name'] ?? '') ?>" placeholder="Automatically populated when course is selected">
          </div>
        </div>

        <!-- FIELD 04: University / Council (Read-only, Auto-filled, Full Width to prevent truncation) -->
        <div class="adm-field adm-field--full">
          <label for="syl-authority" class="nd-autofill-label">
            <span>University / Governing Council</span>
            <span class="nd-lock-tag" title="Automatically mapped authority">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              Auto-filled
            </span>
          </label>
          <div class="adm-input-box nd-readonly-box">
            <input id="syl-authority" type="text" readonly tabindex="-1" value="<?= esc($initCourseInfo['authority_display'] ?? '') ?>" placeholder="Auto-detected University / Council">
          </div>
        </div>

        <!-- FIELD 05: Course Duration (Read-only, Auto-filled) -->
        <div class="adm-field">
          <label for="syl-duration" class="nd-autofill-label">
            <span>Course Duration</span>
            <span class="nd-lock-tag" title="Derived from course master">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              Auto-filled
            </span>
          </label>
          <div class="adm-input-box nd-readonly-box">
            <input id="syl-duration" type="text" readonly tabindex="-1" value="<?= esc($initCourseInfo['duration_label'] ?? '') ?>" placeholder="Auto-detected Duration">
          </div>
        </div>

        <!-- FIELD 06: Dynamic Academic Year / Semester -->
        <div class="adm-field">
          <label for="syl-period">
            <span id="syl-period-label"><?= esc($periodLabelText) ?></span> <span class="adm-req">*</span>
          </label>
          <div class="adm-input-box <?= ($initCourseInfo === null) ? 'is-disabled-box' : '' ?>" id="syl-period-box">
            <select id="syl-period" name="year_semester" required <?= ($initCourseInfo === null) ? 'disabled' : '' ?>>
              <option value=""><?= ($initCourseInfo === null) ? 'Select Course First' : 'Select ' . $periodLabelText ?></option>
              <?php foreach ($availPeriods as $pk => $pv): ?>
                <option value="<?= esc($pk) ?>" <?= ($initPeriod === $pk) ? 'selected' : '' ?>><?= esc($pv) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- FIELD 06B: Multi-Semester Batch Picker (BCA Add Mode) -->
        <div class="adm-field adm-field--full" id="nd-multi-sem-wrap" <?= ($isEdit || $initDept !== 'BCA') ? 'hidden' : '' ?>>
          <div class="nd-autofill-label">
            <span>Select Multiple Semesters at Once (Optional Batch Upload)</span>
            <span class="adm-actions">
              <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" id="nd-multi-sem-all">Select All</button>
              <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" id="nd-multi-sem-clear">Clear</button>
            </span>
          </div>
          <div class="nd-sem-pill-grid" id="nd-multi-sem-grid">
            <?php foreach (nd_bca_semesters() as $semK => $semLbl): ?>
              <label class="nd-sem-pill">
                <input type="checkbox" name="semesters[]" value="<?= esc($semK) ?>" <?= ($isEdit || $initDept !== 'BCA') ? 'disabled' : '' ?>>
                <span><?= esc($semLbl) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <small class="nd-title-hint" style="margin-top:0.2rem;">Check multiple semesters to upload the selected PDF(s) to all of them together, or assign each PDF to its own semester below when uploading multiple PDFs.</small>
        </div>

        <!-- FIELD 07: Dynamic 3-Year Academic Year Selector -->
        <div class="adm-field">
          <label for="syl-session" class="nd-autofill-label">
            <span>Academic Year <span class="adm-req">*</span></span>
            <span class="adm-current-badge" id="syl-session-current-badge"<?= ($initSession !== $currentActiveSession) ? ' hidden' : '' ?>>Current</span>
          </label>
          <div class="adm-input-box">
            <select id="syl-session" name="academic_year" required data-current-session="<?= esc($currentActiveSession) ?>">
              <?php foreach ($sessionOptions as $sk => $sl): ?>
                <option value="<?= esc($sk) ?>" <?= ($initSession === $sk) ? 'selected' : '' ?>><?= esc($sl) ?><?= ($sk === $currentActiveSession) ? ' (Current)' : '' ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Contextual M.Sc. Nursing Specialization -->
        <div class="adm-field adm-field--full" id="syl-spec-wrap" <?= empty($initCourseInfo['specializations']) ? 'hidden' : '' ?>>
          <label for="syl-spec">Specialization (M.Sc. Nursing)</label>
          <div class="adm-input-box">
            <select id="syl-spec" name="specialization" <?= empty($initCourseInfo['specializations']) ? 'disabled' : '' ?>>
              <?php foreach (($initCourseInfo['specializations'] ?? []) as $spKey => $spLbl): ?>
                <option value="<?= esc($spKey) ?>" <?= ($initSpec === $spKey) ? 'selected' : '' ?>><?= esc($spLbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Contextual Quick BCA Subject Metadata -->
        <div class="adm-field" id="syl-subj-name-wrap" <?= empty($initCourseInfo['supports_subject_fields']) ? 'hidden' : '' ?>>
          <label for="syl-subj-name">Primary Subject Name (Auto-filled from PDF or Optional)</label>
          <div class="adm-input-box">
            <input id="syl-subj-name" name="subject_name" type="text" maxlength="140" value="<?= esc($initSubjName) ?>" placeholder="e.g. Office Automation" <?= empty($initCourseInfo['supports_subject_fields']) ? 'disabled' : '' ?>>
          </div>
        </div>

        <div class="adm-field" id="syl-subj-code-wrap" <?= empty($initCourseInfo['supports_subject_fields']) ? 'hidden' : '' ?>>
          <label for="syl-subj-code">Primary Subject Code (Auto-filled from PDF or Optional)</label>
          <div class="adm-input-box">
            <input id="syl-subj-code" name="subject_code" type="text" maxlength="40" value="<?= esc($initSubjCode) ?>" placeholder="e.g. 105 or BCA-105" <?= empty($initCourseInfo['supports_subject_fields']) ? 'disabled' : '' ?>>
          </div>
        </div>

        <!-- FIELD 08: Syllabus Title -->
        <div class="adm-field adm-field--full">
          <label for="syl-title" class="nd-autofill-label">
            <span>Syllabus Title <span class="adm-req">*</span></span>
            <span class="nd-title-hint" id="syl-title-hint">Auto-suggested from course, period, or extracted subject (editable)</span>
          </label>
          <div class="adm-input-box">
            <input
              id="syl-title"
              name="syllabus_title"
              type="text"
              maxlength="160"
              value="<?= esc($initTitle) ?>"
              data-user-edited="<?= ($isEdit && $initTitle !== '') ? '1' : '0' ?>"
              placeholder="<?= $initDept === 'BCA' ? 'e.g. BCA - Semester 1 (Office Automation)' : 'e.g. Course Name - Academic Period Syllabus' ?>"
              required
            >
          </div>
        </div>

        <div class="adm-form-section-head adm-field--full">
          <span class="adm-step-chip">Step 2</span>
          <h3>Upload Syllabus PDF</h3>
        </div>
        <!-- FIELD 09: Intelligent PDF Upload + OCR Language + Stage Tracker -->
        <div class="adm-field adm-field--full">
          <div class="nd-autofill-label" style="margin-bottom:0.25rem;">
            <label for="syl-pdf-input">
              <?= $isEdit ? 'Replace Syllabus PDF (Optional — Leave Empty to Keep Current)' : 'Upload Syllabus PDF (Text or Scanned — Max 20 MB)' ?>
              <?= $isEdit ? '' : '<span class="adm-req">*</span>' ?>
            </label>
            <div style="display:flex;align-items:center;gap:0.55rem;flex-wrap:wrap;">
              <label for="syl-ocr-lang" style="font-size:0.74rem;color:var(--adm-muted);font-weight:600;">OCR Language:</label>
              <select id="syl-ocr-lang" class="nd-mini-select" aria-label="OCR language model">
                <option value="eng">English (Default)</option>
                <option value="eng+guj">English + Gujarati</option>
                <option value="guj">Gujarati Only</option>
              </select>
              <?php if ($aiConfigured): ?>
                <label style="display:inline-flex;align-items:center;gap:0.3rem;font-size:0.74rem;color:var(--adm-royal);font-weight:700;cursor:pointer;">
                  <input type="checkbox" id="syl-use-ai" value="1"> Optional AI Assist
                </label>
              <?php endif; ?>
            </div>
          </div>

          <div class="nd-dropzone" id="syl-dropzone" tabindex="0" role="group" aria-label="PDF file upload dropzone">
            <input id="syl-pdf-input" name="<?= $isEdit ? 'pdf_file' : 'pdf_files[]' ?>" type="file" accept=".pdf,application/pdf" data-max-mb="20" class="nd-dropzone__input" <?= $isEdit ? '' : 'multiple required' ?>>
            <div class="nd-dropzone__prompt" id="syl-dropzone-prompt">
              <div class="nd-dropzone__icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-6"/><path d="M9 15l3-3 3 3"/></svg>
              </div>
              <div>
                <strong><?= $isEdit ? 'Drag & drop a Syllabus PDF to replace' : 'Drag & drop one or multiple Syllabus PDFs' ?></strong>
                <span id="nd-pdf-drop-hint"><?= $initDept === 'BCA' ? 'Select 1 or multiple PDFs — text or scanned MKBU PDFs (OCR) supported' : ($initDept === 'Nursing' ? 'Select 1 or multiple PDFs — text or scanned GNC/MKBU PDFs (OCR) supported' : 'Select 1 or multiple Syllabus PDFs (Max 20 MB each)') ?></span>
              </div>
              <button type="button" class="adm-btn adm-btn--navy adm-btn--sm" id="syl-choose-file-btn"><?= $isEdit ? 'Browse PDF' : 'Browse PDF(s)' ?></button>
            </div>

            <div class="nd-file-pill" id="syl-selected-file-bar" hidden>
              <div class="nd-file-pill__info">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <div>
                  <strong id="syl-file-name"></strong>
                  <span id="syl-file-size"></span> &bull; <span id="syl-file-pages">Detecting pages...</span>
                </div>
              </div>
              <div class="nd-file-pill__actions">
                <?php if (!$isEdit): ?>
                  <button type="button" class="adm-btn adm-btn--gold adm-btn--xs" id="syl-add-more-btn">+ Add More PDFs</button>
                <?php endif; ?>
                <button type="button" class="adm-btn adm-btn--navy adm-btn--xs" id="syl-reanalyze-btn">Re-analyse PDF</button>
                <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" id="syl-file-preview-btn">Modal Preview</button>
                <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" id="syl-file-clear-btn">Clear</button>
              </div>
            </div>
          </div>

          <!-- Multi-PDF Batch Upload Queue (auto-populated when 2+ PDFs are selected) -->
          <div id="nd-batch-queue" class="nd-batch-queue" hidden>
            <div class="nd-batch-queue__head">
              <div>
                <strong>Multi-Syllabus Batch Queue (<span id="nd-batch-count">0</span> PDFs)</strong>
                <small style="display:block;color:var(--adm-muted);">Each PDF automatically predicts semester &amp; subject from its filename. Customize semester or title per PDF below before saving all at once.</small>
              </div>
            </div>
            <div id="nd-batch-list" class="nd-batch-list"></div>
          </div>

          <!-- Real Processing Progress & Status Panel -->
          <div id="syl-extraction-banner" class="nd-extract-status" hidden>
            <div class="nd-extract-status__top">
              <span class="nd-extract-spinner" id="syl-stage-spinner" aria-hidden="true"></span>
              <strong id="syl-stage-text">Ready</strong>
              <span class="nd-extract-meta" id="syl-stage-pages"></span>
            </div>
            <div class="nd-extract-progress-track">
              <div class="nd-extract-progress-fill" id="syl-stage-progress" style="width:0%"></div>
            </div>
            <div id="syl-extraction-warnings" class="nd-extract-warnings" hidden></div>
          </div>

          <?php if ($isEdit && !empty($editDoc['original_filename'])): ?>
            <div class="nd-existing-pdf-bar">
              <div>
                <small style="color:var(--adm-muted);display:block;">Current Stored PDF:</small>
                <strong><?= esc($editDoc['original_filename']) ?></strong>
                <small style="color:var(--adm-muted);">(<?= esc($editDoc['file_size_label'] ?? '') ?>)</small>
              </div>
              <div class="adm-actions">
                <button type="button" class="adm-btn adm-btn--navy adm-btn--xs" id="syl-analyze-existing-btn">Open &amp; Inspect PDF</button>
                <button
                  type="button"
                  class="adm-btn adm-btn--ghost adm-btn--xs"
                  data-preview-pdf="<?= esc(nd_syllabus_media_url((string) $editDoc['id'], 'preview')) ?>"
                  data-download-pdf="<?= esc(nd_syllabus_media_url((string) $editDoc['id'], 'download')) ?>"
                  data-preview-title="<?= esc($editDoc['syllabus_title'] ?? 'Current PDF Preview') ?>"
                >Modal Preview</button>
                <a href="<?= esc(nd_syllabus_media_url((string) $editDoc['id'], 'download')) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Download</a>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <div class="adm-form-section-head adm-field--full">
          <span class="adm-step-chip">Step 4</span>
          <h3>Publish &amp; Save</h3>
        </div>
        <!-- FIELD 10: Publication Status -->
        <div class="adm-field">
          <label for="syl-status">Publication Status</label>
          <div class="adm-input-box">
            <select id="syl-status" name="status">
              <option value="published" <?= ($initStatus === 'published') ? 'selected' : '' ?>>Published (Visible on Course Page)</option>
              <option value="draft" <?= ($initStatus === 'draft') ? 'selected' : '' ?>>Draft (Hidden from Public View)</option>
            </select>
          </div>
        </div>

        <!-- Optional Notes -->
        <div class="adm-field adm-field--full">
          <label for="syl-desc">Course Notes / Summary Description (Optional)</label>
          <textarea id="syl-desc" name="description" class="adm-textarea" maxlength="600" placeholder="<?= esc($initDept === 'BCA' ? 'Optional BCA teaching notes, practical lab notes, or MKBU circular reference...' : 'Optional teaching notes, clinical hours note, or GNC/MKBU circular reference...') ?>"><?= esc($initDesc) ?></textarea>
        </div>
      </div>

      <!-- TWO-COLUMN SMART PDF PREVIEW & EXTRACTED DATA INSPECTOR -->
      <div id="nd-smart-workspace" class="nd-smart-workspace" hidden>
        <div class="nd-smart-workspace__bar">
          <div>
            <span class="nd-syl-eyebrow">PDF Verification &amp; Auto-Fill Workspace</span>
            <h3>Verify &amp; Refine Extracted Academic Details</h3>
          </div>
          <div class="nd-legend-pills">
            <span class="nd-vbadge nd-vbadge--blue">Auto Config</span>
            <span class="nd-vbadge nd-vbadge--green">Verified</span>
            <span class="nd-vbadge nd-vbadge--yellow">Review</span>
            <span class="nd-vbadge nd-vbadge--red">Missing</span>
          </div>
        </div>

        <div class="nd-workspace-grid">
          <!-- LEFT COLUMN: PDF Document Preview -->
          <div class="nd-pdf-pane" id="nd-pdf-viewer-panel">
            <div class="nd-pdf-pane__toolbar">
              <div class="nd-pdf-pane__nav">
                <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" id="pdf-prev-page" title="Previous Page">&larr;</button>
                <span class="nd-pdf-page-ind">
                  Page <input type="number" id="pdf-page-input" min="1" value="1" aria-label="Current page number"> / <span id="pdf-page-total">1</span>
                </span>
                <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" id="pdf-next-page" title="Next Page">&rarr;</button>
              </div>
              <div class="nd-pdf-pane__zoom">
                <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" id="pdf-zoom-out" title="Zoom Out">&minus;</button>
                <span id="pdf-zoom-label">100%</span>
                <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" id="pdf-zoom-in" title="Zoom In">+</button>
                <button type="button" class="adm-btn adm-btn--navy adm-btn--xs" id="pdf-ocr-current-btn" title="Run OCR on current page">OCR Page</button>
                <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" id="pdf-fullscreen-btn" title="Toggle Fullscreen Preview">&#x26F6;</button>
              </div>
            </div>

            <div class="nd-pdf-evidence-strip" id="pdf-evidence-strip" hidden>
              <strong id="pdf-evidence-title">Source Evidence</strong>
              <span id="pdf-evidence-snippet"></span>
            </div>

            <div class="nd-pdf-canvas-wrap" id="pdf-canvas-wrap">
              <canvas id="pdf-preview-canvas"></canvas>
              <iframe id="pdf-fallback-iframe" title="Fallback PDF Viewer" hidden></iframe>
            </div>
          </div>
        </div>

        <!-- Detected Subjects Multi-Select Editable Table (shown when a single PDF contains multiple subjects) -->
        <div class="nd-subjects-table-card" id="nd-subjects-table-card" hidden>
          <div class="nd-subjects-table-head">
            <div>
              <strong>Detected Subjects in PDF</strong>
              <small style="color:var(--adm-muted);display:block;">Review or select multiple subjects detected inside this PDF before saving.</small>
            </div>
            <div class="adm-actions">
              <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" id="ext-select-all-btn">Select All</button>
              <button type="button" class="adm-btn adm-btn--navy adm-btn--xs" id="ext-add-subject-btn">+ Add Subject</button>
            </div>
          </div>
          <div class="adm-table-wrap">
            <table class="adm-table" id="nd-subjects-table">
              <thead>
                <tr>
                  <th>Select</th>
                  <th>Subject Code</th>
                  <th>Subject Name</th>
                  <th>Category</th>
                  <th>Credits</th>
                  <th>Total Marks</th>
                  <th>PDF Pages</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="nd-subjects-tbody"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- FIELD 11: Action Buttons -->
      <div class="nd-form-actions">
        <button type="button" id="syl-open-manual-workspace" class="adm-btn adm-btn--navy adm-btn--sm">Toggle PDF Preview</button>
        <button type="button" id="syl-save-draft-btn" class="adm-btn adm-btn--ghost">
          <span>Save as Draft</span>
        </button>
        <button type="submit" id="syl-submit-btn" class="adm-btn adm-btn--gold">
          <span data-btn-label><?= $isEdit ? 'Update Syllabus' : 'Save &amp; Publish Syllabus' ?></span>
        </button>
        <button type="button" id="syl-form-reset" class="adm-btn adm-btn--ghost">Reset</button>
        <a href="<?= esc(nd_admin_url($returnPage)) ?>" class="adm-btn adm-btn--ghost">Cancel</a>
      </div>
    </form>

    <!-- LIVE COURSE INFORMATION PREVIEW CARD -->
    <aside
      id="syl-course-preview"
      class="nd-course-preview <?= $initCourseInfo ? 'is-visible' : '' ?>"
      aria-live="polite"
      <?= $initCourseInfo ? '' : 'hidden' ?>
    >
      <div class="nd-course-preview__head">
        <div>
          <span class="nd-course-preview__kicker">COURSE INFORMATION</span>
          <h3 id="prev-course-display"><?= esc($initCourseInfo['display_name'] ?? '') ?></h3>
        </div>
        <span class="nd-autofill-pill">Auto-filled</span>
      </div>

      <p class="nd-course-preview__full" id="prev-course-full"><?= esc($initCourseInfo['course_name'] ?? '') ?></p>

      <div class="nd-course-preview__badges">
        <span class="nd-auth-type-badge <?= (($initCourseInfo['authority_type'] ?? '') === 'Nursing Council') ? 'is-council' : 'is-university' ?>" id="prev-authority-type">
          <?= esc($initCourseInfo['authority_type'] ?? '') ?>
        </span>
        <span class="nd-code-badge" id="prev-authority-short"><?= esc($initCourseInfo['authority_short'] ?? '') ?></span>
      </div>

      <dl class="nd-course-preview__dl">
        <div>
          <dt>Department</dt>
          <dd id="prev-department"><?= esc($initCourseInfo['department'] ?? '') ?></dd>
        </div>
        <div>
          <dt>Governing Authority</dt>
          <dd id="prev-authority-full"><?= esc($initCourseInfo['authority_full'] ?? '') ?></dd>
        </div>
        <div>
          <dt>Course Duration</dt>
          <dd id="prev-duration"><?= esc($initCourseInfo['duration_label'] ?? '') ?></dd>
        </div>
        <div>
          <dt>Academic Structure</dt>
          <dd id="prev-structure"><?= esc($initCourseInfo['academic_structure'] ?? '') ?></dd>
        </div>
      </dl>

      <div class="nd-course-preview__years-block">
        <span class="nd-course-preview__years-label" id="prev-periods-heading">
          <?= (($initCourseInfo['department'] ?? '') === 'BCA') ? 'Available Semesters' : 'Available Academic Years' ?>
        </span>
        <div class="nd-year-pills" id="prev-year-pills">
          <?php if ($initCourseInfo !== null):
            $idx = 0;
            foreach (($initCourseInfo['periods'] ?? []) as $pk => $pv):
              $idx++;
              $numStr = str_pad((string) $idx, 2, '0', STR_PAD_LEFT);
              $isCurr = ($initPeriod === $pk);
          ?>
            <span class="nd-year-pill <?= $isCurr ? 'is-active' : '' ?>" data-preview-period="<?= esc($pk) ?>">
              <b><?= esc($numStr) ?></b> <?= esc($pv) ?>
            </span>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <div class="nd-course-preview__route">
        <span>Target Course Page:</span>
        <code id="prev-route"><?= esc($initCourseInfo['frontend_route'] ?? '') ?></code>
      </div>
    </aside>
  </div>
</section>

<script id="nd-course-master-json" type="application/json"><?= json_encode($clientCourseConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php if (!empty($initialEditSubjectPayload)): ?>
<script id="nd-edit-subjects-json" type="application/json"><?= json_encode($initialEditSubjectPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?>
