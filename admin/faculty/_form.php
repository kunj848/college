<?php
declare(strict_types=1);
/**
 * Clean Single-Page Dynamic Faculty Form (_form.php)
 * Used by admin/faculty/create.php and admin/faculty/edit.php.
 * Keeps 100% compatibility with faculty-validation.php, faculty-store.php & faculty-update.php.
 */
$rec = is_array($facultyRecord ?? null) ? $facultyRecord : [];
$selDept = (string) ($rec['department'] ?? 'BCA');
if ($selDept !== 'BCA' && $selDept !== 'Nursing') {
    $selDept = 'BCA';
}
$designations = nd_faculty_designations();
$curDesig = (string) ($rec['designation'] ?? 'Assistant Professor');
$isCustomDesig = ($curDesig !== '' && !in_array($curDesig, $designations, true));
$empTypes = nd_faculty_employment_types();
$expTypes = nd_faculty_experience_types();
$eduLevels = nd_faculty_qualification_levels();
$bcaCatalog = nd_faculty_bca_skill_catalog();
$nurCatalog = nd_faculty_nursing_catalog();

$eduRows = is_array($rec['education'] ?? null) ? $rec['education'] : [];
$expRows = is_array($rec['experience'] ?? null) ? $rec['experience'] : [];
$bcaSaved = is_array($rec['bca_data'] ?? null) ? $rec['bca_data'] : [];
$nurSaved = is_array($rec['nursing_data'] ?? null) ? $rec['nursing_data'] : [];
$nurReg = is_array($nurSaved['registration'] ?? null) ? $nurSaved['registration'] : [];

$existingPhotoUrl = (is_array($rec['photo'] ?? null) && !empty($rec['photo']['stored_filename']))
    ? nd_faculty_media_url((string) $rec['id'], (string) $rec['photo']['stored_filename'])
    : '';
$previewInitials = nd_faculty_initials((string) ($rec['display_name'] ?? 'ND'));

$bcaSelectedNames = static function (string $key) use ($bcaSaved): array {
    $out = [];
    foreach (($bcaSaved[$key] ?? []) as $item) {
        $n = is_array($item) ? (string) ($item['name'] ?? '') : (string) $item;
        if ($n !== '') {
            $out[$n] = is_array($item) ? (string) ($item['level'] ?? '') : '';
        }
    }
    return $out;
};

// Auto-open optional accordions on Edit when data already exists
$openEduAccordion = $isEdit && !empty($eduRows);
$openExpAccordion = $isEdit && !empty($expRows);
$hasMoreData = $isEdit && (
    trim((string) ($rec['middle_name'] ?? '')) !== ''
    || trim((string) ($rec['joining_date'] ?? '')) !== ''
    || trim((string) ($rec['languages_known'] ?? '')) !== ''
    || trim((string) ($rec['areas_of_interest'] ?? '')) !== ''
    || trim((string) ($rec['biography'] ?? '')) !== ''
    || trim((string) ($rec['teaching_philosophy'] ?? '')) !== ''
    || !empty($rec['is_featured'])
    || !empty($bcaSaved['projects_developed'])
    || !empty($bcaSaved['publications'])
    || !empty($bcaSaved['links']['github'])
    || !empty($bcaSaved['links']['linkedin'])
    || !empty($bcaSaved['links']['portfolio'])
    || !empty($nurSaved['hospital_experience'])
    || !empty($nurReg['registration_number'])
);

$bcaTabShort = [
    'programming_languages' => 'Programming',
    'web_development' => 'Web',
    'database_technologies' => 'Database',
    'mobile_development' => 'Mobile',
    'domain_knowledge' => 'Domain',
    'tools_technologies' => 'Tools',
];
$nurTabShort = [
    'specializations' => 'Specializations',
    'clinical_expertise' => 'Clinical Expertise',
    'course_allocation' => 'Courses Taught',
    'professional_skills' => 'Professional Skills',
];
?>

<section class="adm-card fac-simple-card">
  <div class="adm-card__head">
    <div>
      <h2><?= $isEdit ? 'Edit Faculty' : 'Add Faculty' ?></h2>
      <p style="margin:0.2rem 0 0;font-size:0.84rem;color:var(--adm-text-muted);">
        <?php if ($isEdit): ?>
          Faculty ID: <strong><?= esc($rec['faculty_code'] ?? '') ?></strong>
        <?php else: ?>
          Fill the essential details below and click <strong>Publish Faculty</strong>. Faculty ID generates automatically.
        <?php endif; ?>
      </p>
    </div>
    <a href="<?= esc(nd_admin_url('faculty/list.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">View Faculty</a>
  </div>

  <form id="fac-wizard-form" method="post" action="<?= esc($formAction) ?>" enctype="multipart/form-data" data-initial-dept="<?= esc($selDept) ?>" data-is-edit="<?= $isEdit ? '1' : '0' ?>">
    <?= nd_admin_csrf_field() ?>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= esc($rec['id'] ?? '') ?>">
    <?php endif; ?>
    <input type="hidden" name="submit_mode" id="fac-submit-mode" value="publish">
    <datalist id="fac-edu-suggestions"></datalist>

    <!-- SECTION 1: DEPARTMENT -->
    <div class="fac-form-section">
      <div class="fac-form-section__head">
        <span class="fac-sec-num">1</span>
        <div>
          <h3>Select Department</h3>
          <p>Fields and skill pickers below adapt automatically for B.C.A. or Nursing.</p>
        </div>
      </div>
      <div class="fac-dept-cards fac-dept-cards--compact">
        <label class="fac-dept-choice fac-dept-choice--bca <?= $selDept === 'BCA' ? 'is-selected' : '' ?>">
          <input type="radio" name="department" value="BCA" <?= $selDept === 'BCA' ? 'checked' : '' ?>>
          <span class="fac-dept-choice__icon"><?= nd_admin_svg_icon('code') ?></span>
          <span>
            <strong>B.C.A. Department</strong>
            <small>Programming, Web, Database, AI/ML &amp; Labs</small>
          </span>
        </label>

        <label class="fac-dept-choice fac-dept-choice--nursing <?= $selDept === 'Nursing' ? 'is-selected' : '' ?>">
          <input type="radio" name="department" value="Nursing" <?= $selDept === 'Nursing' ? 'checked' : '' ?>>
          <span class="fac-dept-choice__icon"><?= nd_admin_svg_icon('heart') ?></span>
          <span>
            <strong>Nursing Department</strong>
            <small>Specializations, Clinical Expertise &amp; Courses</small>
          </span>
        </label>
      </div>
    </div>

    <!-- SECTION 2: BASIC INFO & PORTRAIT PHOTO -->
    <div class="fac-form-section">
      <div class="fac-form-section__head">
        <span class="fac-sec-num">2</span>
        <div>
          <h3>Basic Information &amp; Photo</h3>
          <p>Enter name, role, qualification, and an optional portrait photograph.</p>
        </div>
      </div>

      <div class="fac-basic-layout">
        <div class="adm-form-grid">
          <div class="adm-field">
            <label>First Name <span class="adm-req">*</span></label>
            <div class="adm-input-box"><input type="text" name="first_name" maxlength="80" value="<?= esc($rec['first_name'] ?? '') ?>" placeholder="e.g. Stuti"></div>
          </div>
          <div class="adm-field">
            <label>Last Name</label>
            <div class="adm-input-box"><input type="text" name="last_name" maxlength="80" value="<?= esc($rec['last_name'] ?? '') ?>" placeholder="e.g. Pathak"></div>
          </div>

          <div class="adm-field">
            <label>Display Name <span class="adm-req">*</span></label>
            <div class="adm-input-box"><input type="text" name="display_name" maxlength="180" value="<?= esc($rec['display_name'] ?? '') ?>" placeholder="Auto-filled from name (e.g. Prof. Stuti Pathak)"></div>
          </div>
          <div class="adm-field">
            <label for="fac-designation">Designation <span class="adm-req">*</span></label>
            <div class="adm-input-box">
              <select id="fac-designation" name="designation">
                <?php foreach ($designations as $d): ?>
                  <option value="<?= esc($d) ?>" <?= ((!$isCustomDesig && $curDesig === $d) || ($isCustomDesig && $d === 'Other')) ? 'selected' : '' ?>><?= esc($d) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="adm-field adm-field--full" id="fac-desig-custom-wrap" style="display:<?= $isCustomDesig ? 'block' : 'none' ?>;">
            <label>Custom Designation</label>
            <div class="adm-input-box"><input type="text" name="designation_custom" maxlength="120" value="<?= $isCustomDesig ? esc($curDesig) : '' ?>" placeholder="Enter custom title"></div>
          </div>

          <div class="adm-field">
            <label>Highest Qualification</label>
            <div class="adm-input-box"><input type="text" name="qualification_summary" list="fac-edu-suggestions" maxlength="255" value="<?= esc($rec['qualification_summary'] ?? '') ?>" placeholder="e.g. MCA / M.Sc. Nursing / Ph.D."></div>
          </div>
          <div class="adm-field">
            <label>Experience</label>
            <div class="adm-input-box"><input type="text" name="manual_experience_summary" maxlength="160" value="<?= esc($rec['manual_experience_summary'] ?? '') ?>" placeholder="e.g. 5 Years"></div>
          </div>

          <div class="adm-field">
            <label>Official Email</label>
            <div class="adm-input-box"><input type="email" name="official_email" maxlength="160" value="<?= esc($rec['official_email'] ?? '') ?>" placeholder="name@college.edu"></div>
          </div>
          <div class="adm-field">
            <label>Mobile Number <span class="fac-private-badge">Admin Only</span></label>
            <div class="adm-input-box"><input type="text" name="mobile_number" maxlength="40" value="<?= esc($rec['mobile_number'] ?? '') ?>" placeholder="Private — never public"></div>
          </div>

          <div class="adm-field adm-field--full">
            <label>Publication Status</label>
            <div class="adm-input-box">
              <select name="publication_status">
                <option value="published" <?= (($rec['publication_status'] ?? 'published') === 'published') ? 'selected' : '' ?>>Published (Live on Website)</option>
                <option value="draft" <?= (($rec['publication_status'] ?? '') === 'draft') ? 'selected' : '' ?>>Draft (Hidden from Website)</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Compact 4:5 Portrait Uploader (keeps exact IDs for faculty-upload.js) -->
        <aside class="fac-photo-aside">
          <div class="fac-crop-frame fac-crop-frame--compact">
            <?php if ($existingPhotoUrl !== ''): ?>
              <img id="fac-crop-img" src="<?= esc($existingPhotoUrl) ?>" alt="Portrait preview">
              <span id="fac-crop-initials" class="fac-crop-initials" style="display:none;"><?= esc($previewInitials) ?></span>
            <?php else: ?>
              <img id="fac-crop-img" src="" alt="Portrait preview" style="display:none;">
              <span id="fac-crop-initials" class="fac-crop-initials"><?= esc($previewInitials) ?></span>
            <?php endif; ?>
          </div>
          <div class="fac-dropzone fac-dropzone--compact" id="fac-dropzone">
            <strong>Upload Photo</strong>
            <span>JPG, PNG, WebP &middot; Max 5 MB</span>
            <input type="file" id="fac-photo-input" name="faculty_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" hidden>
          </div>
          <div style="display:flex;gap:0.4rem;align-items:center;margin-top:0.5rem;">
            <label style="font-size:0.72rem;flex:1;color:var(--adm-text-muted);">Zoom <input type="range" id="fac-photo-zoom" name="photo_zoom" min="1" max="2.5" step="0.05" value="1" style="width:100%;"></label>
            <button type="button" id="fac-photo-rotate-btn" class="adm-btn adm-btn--ghost adm-btn--xs" title="Rotate 90 degrees">90&deg;</button>
            <button type="button" id="fac-photo-remove-btn" class="adm-btn adm-btn--danger adm-btn--xs" title="Remove photo">&times;</button>
          </div>
          <input type="hidden" id="fac-photo-rotate" name="photo_rotate" value="0">
          <input type="hidden" id="fac-remove-photo" name="remove_photo" value="0">
          <input type="hidden" id="fac-uploaded-photo-json" name="uploaded_photo_json" value="">
          <p id="fac-upload-status" style="font-size:0.74rem;color:var(--adm-text-muted);margin:0.4rem 0 0;text-align:center;"></p>
        </aside>
      </div>
    </div>

    <!-- SECTION 3: DEPARTMENT EXPERTISE -->
    <div class="fac-form-section">
      <div class="fac-form-section__head">
        <span class="fac-sec-num">3</span>
        <div>
          <h3>Department Expertise</h3>
          <p>Switch tabs to pick skills quickly without scrolling through long lists.</p>
        </div>
      </div>

      <!-- B.C.A. EXPERTISE PANEL -->
      <div id="fac-panel-bca" style="display:<?= $selDept === 'BCA' ? 'block' : 'none' ?>;">
        <div class="adm-form-grid" style="margin-bottom:1rem;">
          <div class="adm-field">
            <label>Subjects Teaching (comma-separated)</label>
            <div class="adm-input-box"><input type="text" name="bca_subjects_teaching" value="<?= esc(implode(', ', $bcaSaved['subjects_teaching'] ?? [])) ?>" placeholder="e.g. C Programming, DBMS, Web Tech"></div>
          </div>
          <div class="adm-field">
            <label>Semester Allocation</label>
            <div class="adm-input-box"><input type="text" name="bca_semester_allocation" value="<?= esc(implode(', ', $bcaSaved['semester_allocation'] ?? [])) ?>" placeholder="e.g. Sem 1, Sem 3, Sem 5"></div>
          </div>
        </div>

        <div class="fac-cat-tabs" data-cat-group="bca" role="tablist" aria-label="B.C.A. skill categories">
          <?php $bIdx = 0; foreach ($bcaCatalog as $catKey => $catDef): ?>
            <?php $selCnt = count($bcaSelectedNames($catKey)); ?>
            <button type="button" class="fac-cat-tab <?= $bIdx === 0 ? 'is-active' : '' ?>" data-cat-tab="bca-<?= esc($catKey) ?>" role="tab" aria-selected="<?= $bIdx === 0 ? 'true' : 'false' ?>">
              <span><?= esc($bcaTabShort[$catKey] ?? $catDef['label']) ?></span>
              <span class="fac-cat-tab__count" data-cat-count="bca-<?= esc($catKey) ?>"><?= $selCnt ?></span>
            </button>
          <?php $bIdx++; endforeach; ?>
        </div>

        <?php $bIdx = 0; foreach ($bcaCatalog as $catKey => $catDef): ?>
          <?php $selectedMap = $bcaSelectedNames($catKey); ?>
          <div class="fac-tag-box fac-cat-pane <?= $bIdx === 0 ? 'is-active' : '' ?>" data-cat-pane="bca-<?= esc($catKey) ?>" data-input-name="bca_<?= esc($catKey) ?>[]" data-has-levels="1" data-count-key="bca-<?= esc($catKey) ?>">
            <div class="fac-tag-box__head">
              <strong><?= esc($catDef['label']) ?></strong>
              <input type="search" class="fac-tag-search" placeholder="Filter skills..." style="padding:0.28rem 0.7rem;border-radius:999px;border:1px solid var(--adm-border);font-size:0.78rem;">
            </div>
            <div class="fac-tag-grid">
              <?php
                $mergedItems = $catDef['items'];
                foreach (array_keys($selectedMap) as $sn) {
                    if (!in_array($sn, $mergedItems, true)) {
                        $mergedItems[] = $sn;
                    }
                }
              ?>
              <?php foreach ($mergedItems as $item): ?>
                <?php $chk = array_key_exists($item, $selectedMap); ?>
                <label class="fac-tag-opt <?= $chk ? 'is-checked' : '' ?>">
                  <input type="checkbox" name="bca_<?= esc($catKey) ?>[]" value="<?= esc($item) ?>" <?= $chk ? 'checked' : '' ?>>
                  <?= esc($item) ?>
                </label>
              <?php endforeach; ?>
            </div>
            <div style="display:flex;gap:0.45rem;margin-top:0.6rem;">
              <input type="text" class="fac-tag-custom" placeholder="Add custom skill..." style="flex:1;padding:0.35rem 0.7rem;border-radius:8px;border:1px solid var(--adm-border);font-size:0.8rem;">
              <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs fac-tag-add-btn">+ Add</button>
            </div>
            <div class="fac-skill-levels">
              <?php foreach ($selectedMap as $sn => $lvl): ?>
                <div class="fac-skill-lvl-row" data-skill-key="<?= esc($sn) ?>">
                  <span><?= esc($sn) ?></span>
                  <select name="bca_skill_levels[<?= esc($sn) ?>]">
                    <?php foreach (nd_faculty_proficiency_levels() as $opt): ?>
                      <option value="<?= esc($opt) ?>" <?= $lvl === $opt ? 'selected' : '' ?>><?= $opt === '' ? 'Optional Level' : esc($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php $bIdx++; endforeach; ?>
      </div>

      <!-- NURSING EXPERTISE PANEL -->
      <div id="fac-panel-nursing" style="display:<?= $selDept === 'Nursing' ? 'block' : 'none' ?>;">
        <div class="adm-form-grid" style="margin-bottom:1rem;">
          <div class="adm-field">
            <label>Total Clinical Experience</label>
            <div class="adm-input-box"><input type="text" name="nur_total_clinical_experience" value="<?= esc($nurSaved['total_clinical_experience'] ?? '') ?>" placeholder="e.g. 4 Years Hospital &amp; Clinical"></div>
          </div>
          <div class="adm-field">
            <label>Hospital Name</label>
            <div class="adm-input-box"><input type="text" name="nur_hospital_name" value="<?= esc($nurSaved['hospital_name'] ?? '') ?>" placeholder="Primary affiliated or prior hospital"></div>
          </div>
        </div>

        <div class="fac-cat-tabs" data-cat-group="nur" role="tablist" aria-label="Nursing expertise categories">
          <?php $nIdx = 0; foreach ($nurCatalog as $catKey => $catDef): ?>
            <?php $selList = is_array($nurSaved[$catKey] ?? null) ? $nurSaved[$catKey] : []; ?>
            <button type="button" class="fac-cat-tab <?= $nIdx === 0 ? 'is-active' : '' ?>" data-cat-tab="nur-<?= esc($catKey) ?>" role="tab" aria-selected="<?= $nIdx === 0 ? 'true' : 'false' ?>">
              <span><?= esc($nurTabShort[$catKey] ?? $catDef['label']) ?></span>
              <span class="fac-cat-tab__count" data-cat-count="nur-<?= esc($catKey) ?>"><?= count($selList) ?></span>
            </button>
          <?php $nIdx++; endforeach; ?>
        </div>

        <?php $nIdx = 0; foreach ($nurCatalog as $catKey => $catDef): ?>
          <?php $selList = is_array($nurSaved[$catKey] ?? null) ? $nurSaved[$catKey] : []; ?>
          <div class="fac-tag-box fac-cat-pane <?= $nIdx === 0 ? 'is-active' : '' ?>" data-cat-pane="nur-<?= esc($catKey) ?>" data-input-name="nur_<?= esc($catKey) ?>[]" data-count-key="nur-<?= esc($catKey) ?>">
            <div class="fac-tag-box__head">
              <strong><?= esc($catDef['label']) ?></strong>
              <input type="search" class="fac-tag-search" placeholder="Filter..." style="padding:0.28rem 0.7rem;border-radius:999px;border:1px solid var(--adm-border);font-size:0.78rem;">
            </div>
            <div class="fac-tag-grid">
              <?php
                $merged = $catDef['items'];
                foreach ($selList as $sv) {
                    if (!in_array($sv, $merged, true)) {
                        $merged[] = $sv;
                    }
                }
              ?>
              <?php foreach ($merged as $item): ?>
                <?php $chk = in_array($item, $selList, true); ?>
                <label class="fac-tag-opt <?= $chk ? 'is-checked' : '' ?>">
                  <input type="checkbox" name="nur_<?= esc($catKey) ?>[]" value="<?= esc($item) ?>" <?= $chk ? 'checked' : '' ?>>
                  <?= esc($item) ?>
                </label>
              <?php endforeach; ?>
            </div>
            <div style="display:flex;gap:0.45rem;margin-top:0.6rem;">
              <input type="text" class="fac-tag-custom" placeholder="Add custom item..." style="flex:1;padding:0.35rem 0.7rem;border-radius:8px;border:1px solid var(--adm-border);font-size:0.8rem;">
              <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs fac-tag-add-btn">+ Add</button>
            </div>
          </div>
        <?php $nIdx++; endforeach; ?>
      </div>
    </div>

    <!-- SECTION 4: SHORT INTRODUCTION -->
    <div class="fac-form-section">
      <div class="fac-form-section__head">
        <span class="fac-sec-num">4</span>
        <div>
          <h3>Short Introduction</h3>
          <p>A brief 2–3 line summary displayed on public faculty cards and profile headers.</p>
        </div>
      </div>
      <textarea name="short_intro" class="adm-textarea" rows="3" maxlength="1000" placeholder="Write a concise introduction highlighting teaching focus and academic background..."><?= esc($rec['short_intro'] ?? '') ?></textarea>
    </div>

    <!-- SECTION 5: OPTIONAL ACCORDIONS -->
    <div class="fac-accordions">
      <!-- Accordion 1: Detailed Qualifications Timeline -->
      <details class="fac-accordion" <?= $openEduAccordion ? 'open' : '' ?>>
        <summary class="fac-accordion__head">
          <span>Detailed Qualifications Timeline <small>(Optional)</small></span>
          <span class="fac-accordion__chev" aria-hidden="true">&#9662;</span>
        </summary>
        <div class="fac-accordion__body">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.85rem;">
            <span style="font-size:0.82rem;color:var(--adm-text-muted);">Order highest qualification first. Grade and Percentage / CGPA remain private to admins.</span>
            <button type="button" id="fac-add-edu" class="adm-btn adm-btn--primary adm-btn--sm">+ Add Qualification</button>
          </div>
          <div class="fac-repeat-list" id="fac-edu-list">
            <?php foreach ($eduRows as $eIdx => $ed): ?>
              <div class="fac-repeat-card">
                <div class="fac-repeat-card__head">
                  <strong>Qualification #<?= $eIdx + 1 ?></strong>
                  <div style="display:flex;gap:0.3rem;">
                    <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-move-up>&uarr;</button>
                    <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-move-down>&darr;</button>
                    <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" data-remove-row>Remove</button>
                  </div>
                </div>
                <div class="adm-form-grid">
                  <div class="adm-field">
                    <label>Qualification Level</label>
                    <div class="adm-input-box">
                      <select name="edu_level[]">
                        <?php foreach ($eduLevels as $lvl): ?>
                          <option value="<?= esc($lvl) ?>" <?= (($ed['qualification_level'] ?? '') === $lvl) ? 'selected' : '' ?>><?= esc($lvl) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                  <div class="adm-field"><label>Degree Name <span class="adm-req">*</span></label><div class="adm-input-box"><input type="text" name="edu_degree[]" list="fac-edu-suggestions" value="<?= esc($ed['degree_name'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>Specialization</label><div class="adm-input-box"><input type="text" name="edu_spec[]" value="<?= esc($ed['specialization'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>University Name</label><div class="adm-input-box"><input type="text" name="edu_univ[]" value="<?= esc($ed['university_name'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>College Name</label><div class="adm-input-box"><input type="text" name="edu_college[]" value="<?= esc($ed['college_name'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>Passing Year</label><div class="adm-input-box"><input type="text" name="edu_year[]" maxlength="12" value="<?= esc($ed['passing_year'] ?? '') ?>" placeholder="e.g. 2022"></div></div>
                  <div class="adm-field"><label>Grade / Class <span class="fac-private-badge">Private</span></label><div class="adm-input-box"><input type="text" name="edu_grade[]" value="<?= esc($ed['grade_or_class'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>Percentage / CGPA <span class="fac-private-badge">Private</span></label><div class="adm-input-box"><input type="text" name="edu_score[]" value="<?= esc($ed['percentage_cgpa'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>Additional Qualification</label><div class="adm-input-box"><input type="text" name="edu_additional[]" value="<?= esc($ed['additional_qualification'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>Certification Name</label><div class="adm-input-box"><input type="text" name="edu_cert[]" value="<?= esc($ed['certification_name'] ?? '') ?>"></div></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <template id="fac-edu-template">
            <div class="fac-repeat-card">
              <div class="fac-repeat-card__head">
                <strong>Qualification Entry</strong>
                <div style="display:flex;gap:0.3rem;">
                  <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-move-up>&uarr;</button>
                  <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-move-down>&darr;</button>
                  <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" data-remove-row>Remove</button>
                </div>
              </div>
              <div class="adm-form-grid">
                <div class="adm-field">
                  <label>Qualification Level</label>
                  <div class="adm-input-box">
                    <select name="edu_level[]">
                      <?php foreach ($eduLevels as $lvl): ?>
                        <option value="<?= esc($lvl) ?>"><?= esc($lvl) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="adm-field"><label>Degree Name <span class="adm-req">*</span></label><div class="adm-input-box"><input type="text" name="edu_degree[]" list="fac-edu-suggestions" placeholder="e.g. MCA / M.Sc. Nursing"></div></div>
                <div class="adm-field"><label>Specialization</label><div class="adm-input-box"><input type="text" name="edu_spec[]"></div></div>
                <div class="adm-field"><label>University Name</label><div class="adm-input-box"><input type="text" name="edu_univ[]"></div></div>
                <div class="adm-field"><label>College Name</label><div class="adm-input-box"><input type="text" name="edu_college[]"></div></div>
                <div class="adm-field"><label>Passing Year</label><div class="adm-input-box"><input type="text" name="edu_year[]" maxlength="12" placeholder="e.g. 2022"></div></div>
                <div class="adm-field"><label>Grade / Class <span class="fac-private-badge">Private</span></label><div class="adm-input-box"><input type="text" name="edu_grade[]"></div></div>
                <div class="adm-field"><label>Percentage / CGPA <span class="fac-private-badge">Private</span></label><div class="adm-input-box"><input type="text" name="edu_score[]"></div></div>
                <div class="adm-field"><label>Additional Qualification</label><div class="adm-input-box"><input type="text" name="edu_additional[]"></div></div>
                <div class="adm-field"><label>Certification Name</label><div class="adm-input-box"><input type="text" name="edu_cert[]"></div></div>
              </div>
            </div>
          </template>
        </div>
      </details>

      <!-- Accordion 2: Detailed Experience History -->
      <details class="fac-accordion" <?= $openExpAccordion ? 'open' : '' ?>>
        <summary class="fac-accordion__head">
          <span>Detailed Experience History <small>(Optional &middot; auto-calculates total)</small></span>
          <span class="fac-accordion__chev" aria-hidden="true">&#9662;</span>
        </summary>
        <div class="fac-accordion__body">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.8rem;">
            <span style="font-size:0.82rem;color:var(--adm-text-muted);">Overlapping dates are automatically merged so total experience is never double-counted.</span>
            <button type="button" id="fac-add-exp" class="adm-btn adm-btn--primary adm-btn--sm">+ Add Experience</button>
          </div>
          <div class="fac-exp-summary" id="fac-exp-live-summary">
            <span class="fac-exp-pill"><strong>Total:</strong> 0 Months</span>
          </div>
          <div class="fac-repeat-list" id="fac-exp-list">
            <?php foreach ($expRows as $xIdx => $ex): ?>
              <div class="fac-repeat-card">
                <div class="fac-repeat-card__head">
                  <strong>Experience #<?= $xIdx + 1 ?></strong>
                  <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" data-remove-row>Remove</button>
                </div>
                <div class="adm-form-grid">
                  <div class="adm-field"><label>Organization Name</label><div class="adm-input-box"><input type="text" name="exp_org[]" value="<?= esc($ex['organization_name'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>Institution Name</label><div class="adm-input-box"><input type="text" name="exp_inst[]" value="<?= esc($ex['institution_name'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>Previous Designation</label><div class="adm-input-box"><input type="text" name="exp_desig[]" value="<?= esc($ex['previous_designation'] ?? '') ?>"></div></div>
                  <div class="adm-field">
                    <label>Experience Type</label>
                    <div class="adm-input-box">
                      <select name="exp_type[]">
                        <?php foreach ($expTypes as $xt): ?>
                          <option value="<?= esc($xt) ?>" <?= (($ex['experience_type'] ?? '') === $xt) ? 'selected' : '' ?>><?= esc($xt) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                  <div class="adm-field"><label>Department</label><div class="adm-input-box"><input type="text" name="exp_dept[]" value="<?= esc($ex['department'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>Start Date</label><div class="adm-input-box"><input type="date" name="exp_start[]" value="<?= esc($ex['start_date'] ?? '') ?>"></div></div>
                  <div class="adm-field"><label>End Date</label><div class="adm-input-box"><input type="date" name="exp_end[]" value="<?= esc($ex['end_date'] ?? '') ?>" <?= !empty($ex['currently_working']) ? 'disabled' : '' ?>></div></div>
                  <div class="adm-field" style="justify-content:center;">
                    <label style="display:inline-flex;align-items:center;gap:0.45rem;cursor:pointer;">
                      <input type="checkbox" class="fac-exp-current" name="exp_current[<?= $xIdx ?>]" value="1" <?= !empty($ex['currently_working']) ? 'checked' : '' ?>> Currently Working
                    </label>
                  </div>
                  <div class="adm-field adm-field--full"><label>Roles &amp; Responsibilities</label><textarea name="exp_roles[]" class="adm-textarea" rows="2"><?= esc($ex['roles_responsibilities'] ?? '') ?></textarea></div>
                  <div class="adm-field adm-field--full"><label>Experience Description</label><textarea name="exp_desc[]" class="adm-textarea" rows="2"><?= esc($ex['experience_description'] ?? '') ?></textarea></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <template id="fac-exp-template">
            <div class="fac-repeat-card">
              <div class="fac-repeat-card__head">
                <strong>Experience Entry</strong>
                <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" data-remove-row>Remove</button>
              </div>
              <div class="adm-form-grid">
                <div class="adm-field"><label>Organization Name</label><div class="adm-input-box"><input type="text" name="exp_org[]"></div></div>
                <div class="adm-field"><label>Institution Name</label><div class="adm-input-box"><input type="text" name="exp_inst[]"></div></div>
                <div class="adm-field"><label>Previous Designation</label><div class="adm-input-box"><input type="text" name="exp_desig[]"></div></div>
                <div class="adm-field">
                  <label>Experience Type</label>
                  <div class="adm-input-box">
                    <select name="exp_type[]">
                      <?php foreach ($expTypes as $xt): ?>
                        <option value="<?= esc($xt) ?>"><?= esc($xt) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="adm-field"><label>Department</label><div class="adm-input-box"><input type="text" name="exp_dept[]"></div></div>
                <div class="adm-field"><label>Start Date</label><div class="adm-input-box"><input type="date" name="exp_start[]"></div></div>
                <div class="adm-field"><label>End Date</label><div class="adm-input-box"><input type="date" name="exp_end[]"></div></div>
                <div class="adm-field" style="justify-content:center;">
                  <label style="display:inline-flex;align-items:center;gap:0.45rem;cursor:pointer;">
                    <input type="checkbox" class="fac-exp-current" name="exp_current[__IDX__]" value="1"> Currently Working
                  </label>
                </div>
                <div class="adm-field adm-field--full"><label>Roles &amp; Responsibilities</label><textarea name="exp_roles[]" class="adm-textarea" rows="2"></textarea></div>
                <div class="adm-field adm-field--full"><label>Experience Description</label><textarea name="exp_desc[]" class="adm-textarea" rows="2"></textarea></div>
              </div>
            </div>
          </template>
        </div>
      </details>

      <!-- Accordion 3: More Profile, Academic & Admin Settings -->
      <details class="fac-accordion" <?= $hasMoreData ? 'open' : '' ?>>
        <summary class="fac-accordion__head">
          <span>More Profile, Academic &amp; Admin Settings <small>(Optional)</small></span>
          <span class="fac-accordion__chev" aria-hidden="true">&#9662;</span>
        </summary>
        <div class="fac-accordion__body">
          <div class="adm-form-grid" style="margin-bottom:1.1rem;">
            <div class="adm-field"><label>Middle Name</label><div class="adm-input-box"><input type="text" name="middle_name" maxlength="80" value="<?= esc($rec['middle_name'] ?? '') ?>"></div></div>
            <div class="adm-field">
              <label>Employment Type</label>
              <div class="adm-input-box">
                <select name="employment_type">
                  <?php foreach ($empTypes as $et): ?>
                    <option value="<?= esc($et) ?>" <?= (($rec['employment_type'] ?? 'Full Time') === $et) ? 'selected' : '' ?>><?= esc($et) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="adm-field"><label>Joining Date</label><div class="adm-input-box"><input type="date" name="joining_date" value="<?= esc($rec['joining_date'] ?? '') ?>"></div></div>
            <div class="adm-field"><label>Languages Known</label><div class="adm-input-box"><input type="text" name="languages_known" maxlength="260" value="<?= esc($rec['languages_known'] ?? '') ?>" placeholder="e.g. English, Gujarati, Hindi"></div></div>
            <div class="adm-field"><label>Areas of Interest</label><div class="adm-input-box"><input type="text" name="areas_of_interest" maxlength="600" value="<?= esc($rec['areas_of_interest'] ?? '') ?>" placeholder="Comma-separated"></div></div>
            <div class="adm-field"><label>Display Order</label><div class="adm-input-box"><input type="number" name="display_order" min="0" max="9999" value="<?= esc((string) ($rec['display_order'] ?? 100)) ?>"></div></div>
            <div class="adm-field">
              <label>Active Status</label>
              <div class="adm-input-box">
                <select name="is_active">
                  <option value="1" <?= (!array_key_exists('is_active', $rec) || !empty($rec['is_active'])) ? 'selected' : '' ?>>Active</option>
                  <option value="0" <?= (array_key_exists('is_active', $rec) && empty($rec['is_active'])) ? 'selected' : '' ?>>Inactive (Hidden)</option>
                </select>
              </div>
            </div>
            <div class="adm-field" style="justify-content:center;">
              <label style="display:inline-flex;align-items:center;gap:0.5rem;cursor:pointer;">
                <input type="checkbox" name="is_featured" value="1" <?= !empty($rec['is_featured']) ? 'checked' : '' ?>>
                <span>Mark as <strong>Featured Faculty</strong></span>
              </label>
            </div>
            <div class="adm-field adm-field--full"><label>Detailed Biography</label><textarea name="biography" class="adm-textarea" rows="4" maxlength="8000"><?= esc($rec['biography'] ?? '') ?></textarea></div>
            <div class="adm-field adm-field--full"><label>Teaching Philosophy</label><textarea name="teaching_philosophy" class="adm-textarea" rows="2" maxlength="2500"><?= esc($rec['teaching_philosophy'] ?? '') ?></textarea></div>
          </div>

          <!-- Extra BCA Fields -->
          <div id="fac-extra-bca" style="display:<?= $selDept === 'BCA' ? 'block' : 'none' ?>;">
            <h4 style="margin:0.5rem 0 0.7rem;">Additional B.C.A. Details</h4>
            <div class="adm-form-grid">
              <div class="adm-field"><label>Practical Subjects</label><div class="adm-input-box"><input type="text" name="bca_practical_subjects" value="<?= esc(implode(', ', $bcaSaved['practical_subjects'] ?? [])) ?>"></div></div>
              <div class="adm-field"><label>Technical Certifications</label><div class="adm-input-box"><input type="text" name="bca_certifications" value="<?= esc(implode(', ', $bcaSaved['certifications'] ?? [])) ?>"></div></div>
              <div class="adm-field"><label>Industry Experience Summary</label><div class="adm-input-box"><input type="text" name="bca_industry_experience" value="<?= esc($bcaSaved['industry_experience'] ?? '') ?>"></div></div>
              <div class="adm-field"><label>Research Areas</label><div class="adm-input-box"><input type="text" name="bca_research_areas" value="<?= esc(implode(', ', $bcaSaved['research_areas'] ?? [])) ?>"></div></div>
              <div class="adm-field adm-field--full"><label>Projects Developed</label><textarea name="bca_projects_developed" class="adm-textarea" rows="2"><?= esc($bcaSaved['projects_developed'] ?? '') ?></textarea></div>
              <div class="adm-field adm-field--full"><label>Student Project Guidance</label><textarea name="bca_student_project_guidance" class="adm-textarea" rows="2"><?= esc($bcaSaved['student_project_guidance'] ?? '') ?></textarea></div>
              <div class="adm-field adm-field--full"><label>Workshop Experience</label><textarea name="bca_workshops" class="adm-textarea" rows="2"><?= esc($bcaSaved['workshops'] ?? '') ?></textarea></div>
              <div class="adm-field adm-field--full"><label>Technical Achievements</label><textarea name="bca_achievements" class="adm-textarea" rows="2"><?= esc($bcaSaved['achievements'] ?? '') ?></textarea></div>
              <div class="adm-field adm-field--full"><label>Publications</label><textarea name="bca_publications" class="adm-textarea" rows="2"><?= esc($bcaSaved['publications'] ?? '') ?></textarea></div>
              <div class="adm-field"><label>GitHub URL</label><div class="adm-input-box"><input type="url" name="bca_github_url" value="<?= esc($bcaSaved['links']['github'] ?? '') ?>" placeholder="https://github.com/..."></div></div>
              <div class="adm-field"><label>LinkedIn URL</label><div class="adm-input-box"><input type="url" name="bca_linkedin_url" value="<?= esc($bcaSaved['links']['linkedin'] ?? '') ?>" placeholder="https://linkedin.com/in/..."></div></div>
              <div class="adm-field adm-field--full"><label>Portfolio Website</label><div class="adm-input-box"><input type="url" name="bca_portfolio_url" value="<?= esc($bcaSaved['links']['portfolio'] ?? '') ?>" placeholder="https://..."></div></div>
            </div>
          </div>

          <!-- Extra Nursing Fields -->
          <div id="fac-extra-nursing" style="display:<?= $selDept === 'Nursing' ? 'block' : 'none' ?>;">
            <h4 style="margin:0.5rem 0 0.7rem;">Additional Nursing &amp; Registration Details</h4>
            <div class="adm-form-grid" style="margin-bottom:1rem;">
              <div class="adm-field"><label>Hospital Experience</label><div class="adm-input-box"><input type="text" name="nur_hospital_experience" value="<?= esc($nurSaved['hospital_experience'] ?? '') ?>"></div></div>
              <div class="adm-field"><label>Clinical Instructor Experience</label><div class="adm-input-box"><input type="text" name="nur_clinical_instructor_experience" value="<?= esc($nurSaved['clinical_instructor_experience'] ?? '') ?>"></div></div>
              <div class="adm-field"><label>Practical Training Experience</label><div class="adm-input-box"><input type="text" name="nur_practical_training_experience" value="<?= esc($nurSaved['practical_training_experience'] ?? '') ?>"></div></div>
              <div class="adm-field"><label>Clinical Rotation Supervision</label><div class="adm-input-box"><input type="text" name="nur_clinical_rotation_supervision" value="<?= esc($nurSaved['clinical_rotation_supervision'] ?? '') ?>"></div></div>
              <div class="adm-field"><label>Research Areas</label><div class="adm-input-box"><input type="text" name="nur_research_areas" value="<?= esc(implode(', ', $nurSaved['research_areas'] ?? [])) ?>"></div></div>
              <div class="adm-field"><label>Professional Certifications</label><div class="adm-input-box"><input type="text" name="nur_certifications" value="<?= esc(implode(', ', $nurSaved['certifications'] ?? [])) ?>"></div></div>
              <div class="adm-field adm-field--full"><label>Workshops Attended</label><textarea name="nur_workshops" class="adm-textarea" rows="2"><?= esc($nurSaved['workshops'] ?? '') ?></textarea></div>
              <div class="adm-field adm-field--full"><label>Nursing Publications</label><textarea name="nur_publications" class="adm-textarea" rows="2"><?= esc($nurSaved['publications'] ?? '') ?></textarea></div>
              <div class="adm-field adm-field--full"><label>Academic Achievements</label><textarea name="nur_achievements" class="adm-textarea" rows="2"><?= esc($nurSaved['achievements'] ?? '') ?></textarea></div>
            </div>

            <div style="padding:1rem;border-radius:14px;border:1px solid rgba(220,38,38,0.3);background:rgba(220,38,38,0.04);">
              <h4 style="margin:0 0 0.7rem;">Professional Registration <span class="fac-private-badge">Confidential &middot; Admin Only</span></h4>
              <div class="adm-form-grid">
                <div class="adm-field"><label>Nursing Council Name</label><div class="adm-input-box"><input type="text" name="nur_reg_council" value="<?= esc($nurReg['council_name'] ?? '') ?>" placeholder="e.g. Gujarat Nursing Council"></div></div>
                <div class="adm-field"><label>Registration Number</label><div class="adm-input-box"><input type="text" name="nur_reg_number" value="<?= esc($nurReg['registration_number'] ?? '') ?>"></div></div>
                <div class="adm-field"><label>Registration Date</label><div class="adm-input-box"><input type="date" name="nur_reg_date" value="<?= esc($nurReg['registration_date'] ?? '') ?>"></div></div>
                <div class="adm-field"><label>Registration Validity</label><div class="adm-input-box"><input type="date" name="nur_reg_validity" value="<?= esc($nurReg['registration_validity'] ?? '') ?>"></div></div>
                <div class="adm-field"><label>Registration State</label><div class="adm-input-box"><input type="text" name="nur_reg_state" value="<?= esc($nurReg['registration_state'] ?? '') ?>" placeholder="Gujarat"></div></div>
                <div class="adm-field">
                  <label>Verification Status</label>
                  <div class="adm-input-box">
                    <select name="nur_reg_status">
                      <?php foreach (['Pending', 'Under Review', 'Verified', 'Expired'] as $vs): ?>
                        <option value="<?= esc($vs) ?>" <?= (($nurReg['verification_status'] ?? 'Pending') === $vs) ? 'selected' : '' ?>><?= esc($vs) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </details>
    </div>

    <!-- CLEAN BOTTOM ACTION BAR (Always visible) -->
    <div class="fac-submit-bar">
      <a href="<?= esc(nd_admin_url('faculty/list.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Cancel</a>
      <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
        <button type="button" id="fac-btn-draft" class="adm-btn adm-btn--ghost adm-btn--sm">Save as Draft</button>
        <button type="submit" id="fac-btn-publish" class="adm-btn adm-btn--primary"><?= $isEdit ? 'Update Faculty' : 'Publish Faculty' ?></button>
      </div>
    </div>
  </form>
</section>

<script>
window.FAC_DEPT_SUGGESTIONS = {
  BCA: <?= json_encode(nd_faculty_qualification_suggestions('BCA')) ?>,
  Nursing: <?= json_encode(nd_faculty_qualification_suggestions('Nursing')) ?>
};
</script>
<script src="<?= esc(asset('assets/js/faculty/faculty-upload.js')) ?>" defer></script>
<script src="<?= esc(asset('assets/js/faculty/faculty-form.js')) ?>" defer></script>
