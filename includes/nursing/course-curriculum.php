<?php
/**
 * Reusable Curriculum, Clinical Training, Practical Labs & Dynamic Official Syllabus PDFs
 * Groups syllabus documents in numerical academic year order, displays Authority/Duration badges,
 * and shows year-level or course-level Under Maintenance empty states cleanly.
 * Expects: $courseId (string), $course (array), $curr (array), $labsOverview (array)
 */
$nursingCourseKey = (string) ($courseId ?? ($course['id'] ?? ''));
$courseMaster = $nursingCourseKey !== '' ? getCourseDetails($nursingCourseKey) : null;
$activePeriods = $courseMaster['periods'] ?? [];
$legacyPeriods = $courseMaster['legacy_periods'] ?? [];

$courseSyllabi = $nursingCourseKey !== '' ? nd_get_published_nursing_syllabus($nursingCourseKey) : [];

// Sort documents cleanly by Academic Session descending, then newest update
usort($courseSyllabi, static function (array $a, array $b): int {
    $sessCmp = strcmp((string) ($b['academic_year'] ?? ''), (string) ($a['academic_year'] ?? ''));
    if ($sessCmp !== 0) {
        return $sessCmp;
    }
    return strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? ''));
});

$periodsWithDocs = [];
foreach ($courseSyllabi as $sDoc) {
    $pKey = (string) ($sDoc['year_semester'] ?? '');
    if ($pKey !== '') {
        $periodsWithDocs[$pKey][] = $sDoc;
    }
}

// Build ordered year sections: active configured years in exact order + legacy periods ONLY if docs exist
$orderedSections = $activePeriods;
foreach ($legacyPeriods as $lk => $llbl) {
    if (!isset($orderedSections[$lk]) && !empty($periodsWithDocs[$lk])) {
        $orderedSections[$lk] = $llbl;
    }
}
?>
<section class="section" id="course-curriculum" <?= nd_live_section_attrs('nursing') ?>>
  <div class="container">
    <?php render_section_heading(
      'Curriculum & Clinical Training',
      'Major Learning Areas & Practical Immersion',
      $curr['syllabus_note'] ?? ''
    ); ?>

    <!-- Official Dynamic Course Syllabus PDFs -->
    <div class="nd-nursing-syllabus-block" style="margin-bottom:2.75rem;">
      <div class="nd-syl-header-bar">
        <div>
          <div class="eyebrow" style="margin-bottom:0.35rem;">Official Syllabus Documents</div>
          <h3 style="font-size:1.5rem;color:var(--clr-deep-navy);"><?= esc($courseMaster['display_name'] ?? ($course['short_title'] ?? 'Course')) ?> Syllabus Downloads</h3>
        </div>
        <?php if ($courseMaster !== null): ?>
          <div class="nd-syl-course-badges">
            <span class="nd-syl-authority-pill <?= ($courseMaster['authority_type'] === 'Nursing Council') ? 'is-council' : 'is-university' ?>">
              <?= esc($courseMaster['authority_display']) ?>
            </span>
            <span class="nd-syl-duration-pill">
              Duration: <?= esc($courseMaster['duration_label']) ?>
            </span>
          </div>
        <?php endif; ?>
      </div>

      <?php if (empty($courseSyllabi)): ?>
        <?php nd_render_maintenance_state(
          'syllabus',
          ($courseMaster['display_name'] ?? ($course['short_title'] ?? 'Nursing')) . ($courseMaster ? ' • ' . $courseMaster['authority_short'] : '')
        ); ?>
      <?php else: ?>
        <?php if (!empty($orderedSections)): ?>
          <div class="nd-syl-tabs" role="tablist" aria-label="Filter syllabus by academic year">
            <button
              type="button"
              class="nd-syl-tab is-active"
              role="tab"
              aria-selected="true"
              data-nd-syl-tab="nursing-<?= esc($nursingCourseKey) ?>"
              data-nd-syl-target="all"
            >
              <span>All Years</span>
              <span class="nd-syl-tab__count"><?= count($courseSyllabi) ?></span>
            </button>
            <?php foreach ($orderedSections as $pk => $plbl):
              $pDocsCount = count($periodsWithDocs[$pk] ?? []);
            ?>
              <button
                type="button"
                class="nd-syl-tab"
                role="tab"
                aria-selected="false"
                data-nd-syl-tab="nursing-<?= esc($nursingCourseKey) ?>"
                data-nd-syl-target="<?= esc($pk) ?>"
              >
                <span><?= esc($plbl) ?></span>
                <span class="nd-syl-tab__count"><?= $pDocsCount ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="nd-syl-year-groups" data-nd-nursing-grid="<?= esc($nursingCourseKey) ?>">
          <?php $yearIdx = 0; foreach ($orderedSections as $pk => $plbl): $yearIdx++;
            $docsForYear = $periodsWithDocs[$pk] ?? [];
          ?>
            <div class="nd-syl-year-section" data-nd-period-section="<?= esc($pk) ?>">
              <div class="nd-syl-year-section__head">
                <h4>
                  <span class="nd-syl-year-num"><?= str_pad((string) $yearIdx, 2, '0', STR_PAD_LEFT) ?></span>
                  <span><?= esc($plbl) ?></span>
                </h4>
                <span class="nd-syl-year-section__count"><?= count($docsForYear) ?> Document<?= count($docsForYear) === 1 ? '' : 's' ?></span>
              </div>

              <?php if (empty($docsForYear)): ?>
                <?php nd_render_maintenance_state(
                  'syllabus',
                  ($courseMaster['display_name'] ?? 'Nursing') . ' • ' . $plbl
                ); ?>
              <?php else: ?>
                <div class="grid grid-2 nd-syl-grid">
                  <?php foreach ($docsForYear as $doc):
                    $authLabel = (string) ($doc['authority_short'] ?? ($courseMaster['authority_short'] ?? ''));
                    $authFull = (string) ($doc['authority_full'] ?? ($courseMaster['authority_full'] ?? ''));
                  ?>
                    <article class="card card--inner-lined nd-syl-card" data-nd-period-item="<?= esc($doc['year_semester'] ?? '') ?>">
                      <div class="nd-syl-card__top">
                        <div class="nd-syl-card__badges">
                          <span class="placeholder-tag"><?= esc($doc['period_label'] ?? $pk) ?></span>
                          <?php if ($authLabel !== ''): ?>
                            <span class="nd-syl-card__auth" title="<?= esc($authFull) ?>"><?= esc($authLabel) ?></span>
                          <?php endif; ?>
                        </div>
                        <span class="nd-syl-card__year">Session <?= esc($doc['academic_year'] ?? '') ?></span>
                      </div>

                      <div class="nd-syl-card__headline">
                        <span class="nd-syl-pdf-icon" aria-hidden="true">
                          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M9 15h6"/><path d="M9 11h3"/></svg>
                        </span>
                        <h5 class="nd-syl-card__title"><?= esc($doc['syllabus_title'] ?? '') ?></h5>
                      </div>

                      <?php if (!empty($doc['specialization'])): ?>
                        <p class="nd-syl-card__subject">Specialization: <?= esc($doc['specialization']) ?></p>
                      <?php endif; ?>
                      <?php if (!empty($doc['subject_category']) || !empty($doc['delivery_mode'])): ?>
                        <div class="nd-syl-card__badges">
                          <?php if (!empty($doc['subject_category'])): ?>
                            <span class="nd-syl-card__cat"><?= esc($doc['subject_category']) ?></span>
                          <?php endif; ?>
                          <?php if (!empty($doc['delivery_mode'])): ?>
                            <span class="nd-syl-card__mode"><?= esc($doc['delivery_mode']) ?></span>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                      <?php if (!empty($doc['credits']) || !empty($doc['total_marks']) || !empty($doc['teaching_hours'])): ?>
                        <div class="nd-syl-card__specs">
                          <?php if (!empty($doc['credits'])): ?>
                            <span><strong>Credits:</strong> <?= esc($doc['credits']) ?></span>
                          <?php endif; ?>
                          <?php if (!empty($doc['total_marks'])): ?>
                            <span><strong>Marks:</strong> <?= esc($doc['total_marks']) ?></span>
                          <?php endif; ?>
                          <?php if (!empty($doc['teaching_hours'])): ?>
                            <span><strong>Hours:</strong> <?= esc($doc['teaching_hours']) ?></span>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                      <?php $nDesc = !empty($doc['subject_description']) ? (string) $doc['subject_description'] : (string) ($doc['description'] ?? ''); ?>
                      <?php if ($nDesc !== ''): ?>
                        <p class="nd-syl-card__desc"><?= esc($nDesc) ?></p>
                      <?php endif; ?>
                      <?php if (!empty($doc['units']) && is_array($doc['units'])): ?>
                        <details class="nd-syl-units-accordion">
                          <summary>View Unit-Wise Syllabus (<?= count($doc['units']) ?> Units)</summary>
                          <ul class="nd-syl-units-list">
                            <?php foreach ($doc['units'] as $u): ?>
                              <li>
                                <strong>Unit <?= esc((string) ($u['unit_number'] ?? '')) ?>: <?= esc($u['unit_title'] ?? '') ?></strong>
                                <?php if (!empty($u['topics'])): ?><p><?= esc($u['topics']) ?></p><?php endif; ?>
                              </li>
                            <?php endforeach; ?>
                          </ul>
                        </details>
                      <?php endif; ?>
                      <div class="nd-syl-card__meta">
                        <span><?= esc($doc['original_filename'] ?? 'syllabus.pdf') ?></span>
                        <span>&bull; <?= esc($doc['file_size_label'] ?? '') ?></span>
                        <?php if (!empty($doc['duration'])): ?>
                          <span>&bull; <?= esc($doc['duration']) ?></span>
                        <?php endif; ?>
                      </div>
                      <div class="nd-syl-card__actions">
                        <a href="<?= esc(nd_syllabus_media_url((string) $doc['id'], 'preview')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--navy btn--sm" data-no-barba>
                          <span>View PDF</span>
                        </a>
                        <a href="<?= esc(nd_syllabus_media_url((string) $doc['id'], 'download')) ?>" class="btn btn--outline-gold btn--sm" style="color:var(--clr-deep-navy);border-color:rgba(16,29,53,0.28);" data-no-barba>
                          <span>Download PDF</span>
                        </a>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="grid grid-2" data-animate="stagger" style="margin-bottom:2rem;">
      <?php foreach (($curr['learning_areas'] ?? []) as $block): ?>
        <article class="card card--inner-lined">
          <div class="eyebrow" style="margin-bottom:0.5rem;">Curriculum Domain</div>
          <h3 style="font-size:1.28rem;margin-bottom:0.75rem;"><?= esc($block['area']) ?></h3>
          <ul class="dept-card__list" style="margin:0;">
            <?php foreach (($block['topics'] ?? []) as $topic): ?>
              <li><?= esc($topic) ?></li>
            <?php endforeach; ?>
          </ul>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="grid grid-2" data-animate="stagger">
      <article class="card card--navy card--inner-lined">
        <div class="eyebrow" style="margin-bottom:0.5rem;">Clinical Practice Focus</div>
        <h3 style="font-size:1.32rem;margin-bottom:0.85rem;">Supervised Clinical Learning Areas</h3>
        <ul class="dept-card__list" style="margin-bottom:1rem;">
          <?php foreach (($curr['clinical_focus'] ?? []) as $cf): ?>
            <li style="color:rgba(255,255,255,0.86);"><?= esc($cf) ?></li>
          <?php endforeach; ?>
        </ul>
        <p style="font-size:0.86rem;color:rgba(255,255,255,0.72);">
          <strong>Hospital Tie-Ups:</strong> <?= esc($course['institution_status']['hospital_affiliations'] ?? 'PENDING_VERIFICATION — Please contact the college admission office for confirmed information.') ?>
        </p>
      </article>

      <article class="card card--inner-lined">
        <div class="eyebrow" style="margin-bottom:0.5rem;">Practical Skills Setup</div>
        <h3 style="font-size:1.32rem;margin-bottom:0.85rem;">Applicable Nursing Laboratories</h3>
        <ul class="dept-card__list" style="margin-bottom:1rem;">
          <?php foreach (array_slice($labsOverview ?? [], 0, 5) as $lab): ?>
            <li><strong><?= esc($lab['name']) ?>:</strong> <?= esc($lab['desc']) ?></li>
          <?php endforeach; ?>
        </ul>
        <p style="font-size:0.84rem;color:var(--text-muted);">
          College-specific laboratory verification status: <strong>PENDING_VERIFICATION</strong> until official inspection/prospectus confirmation.
        </p>
      </article>
    </div>
  </div>
</section>
