<?php
/**
 * B.C.A. Dynamic Six-Semester Syllabus Section (#curriculum)
 * Renders only published BCA syllabus PDFs stored in storage/syllabus.json,
 * grouped cleanly across Semesters 1-6 with Under Maintenance fallback.
 */
$semMap = nd_bca_semesters();
$allPublishedBca = nd_get_published_bca_syllabus(null);
$groupedBca = [];
foreach ($semMap as $sk => $slbl) {
    $groupedBca[$sk] = [];
}
foreach ($allPublishedBca as $doc) {
    $sKey = (string) ($doc['semester'] ?? '');
    if (isset($groupedBca[$sKey])) {
        $groupedBca[$sKey][] = $doc;
    }
}

$requestedSem = trim((string) ($_GET['sem'] ?? ''));
if (!array_key_exists($requestedSem, $semMap)) {
    $requestedSem = 'sem-1';
    foreach ($semMap as $sk => $slbl) {
        if (!empty($groupedBca[$sk])) {
            $requestedSem = $sk;
            break;
        }
    }
}
?>
<section class="section section--subtle bca-cur-section" id="curriculum">
  <div class="container">
    <?php render_section_heading(
      'Academic Curriculum & Syllabus',
      'B.C.A. Semester-Wise Syllabus Documents',
      'Select any semester (Semester 1 to Semester 6) to view or download published syllabus PDFs updated by the college academic office.',
      true
    ); ?>

    <div class="nd-syl-tabs" role="tablist" aria-label="Filter BCA syllabus by semester">
      <?php foreach ($semMap as $sk => $slbl):
        $isActive = ($sk === $requestedSem);
        $cnt = count($groupedBca[$sk]);
      ?>
        <button
          type="button"
          class="nd-syl-tab <?= $isActive ? 'is-active' : '' ?>"
          role="tab"
          aria-selected="<?= $isActive ? 'true' : 'false' ?>"
          data-nd-syl-tab="bca"
          data-nd-syl-target="bca-panel-<?= esc($sk) ?>"
        >
          <span><?= esc($slbl) ?></span>
          <span class="nd-syl-tab__count"><?= $cnt ?></span>
        </button>
      <?php endforeach; ?>
    </div>

    <?php foreach ($semMap as $sk => $slbl):
      $isActive = ($sk === $requestedSem);
      $docs = $groupedBca[$sk];
    ?>
      <div
        id="bca-panel-<?= esc($sk) ?>"
        class="nd-syl-panel"
        data-nd-syl-panel="bca"
        role="tabpanel"
        <?= $isActive ? '' : 'hidden' ?>
      >
        <?php if (empty($docs)): ?>
          <?php nd_render_maintenance_state('syllabus', 'B.C.A. • ' . $slbl); ?>
        <?php else: ?>
          <div class="grid grid-2 nd-syl-grid">
            <?php foreach ($docs as $doc):
              $subDesc = !empty($doc['subject_description']) ? (string) $doc['subject_description'] : (string) ($doc['description'] ?? '');
              $unitsList = is_array($doc['units'] ?? null) ? $doc['units'] : [];
              $outcomesList = is_array($doc['learning_outcomes'] ?? null) ? $doc['learning_outcomes'] : [];
            ?>
              <article class="card card--inner-lined nd-syl-card">
                <div class="nd-syl-card__top">
                  <div class="nd-syl-card__badges">
                    <span class="placeholder-tag"><?= esc($doc['period_label'] ?? $slbl) ?></span>
                    <span class="nd-syl-card__auth"><?= esc($doc['authority_short'] ?? 'MKBU') ?></span>
                    <?php if (!empty($doc['subject_category'])): ?>
                      <span class="nd-syl-card__cat"><?= esc($doc['subject_category']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($doc['delivery_mode'])): ?>
                      <span class="nd-syl-card__mode"><?= esc($doc['delivery_mode']) ?></span>
                    <?php endif; ?>
                  </div>
                  <span class="nd-syl-card__year">Session <?= esc($doc['academic_year'] ?? '') ?></span>
                </div>

                <div class="nd-syl-card__headline">
                  <span class="nd-syl-pdf-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M9 15h6"/><path d="M9 11h3"/></svg>
                  </span>
                  <h3 class="nd-syl-card__title"><?= esc($doc['syllabus_title'] ?? '') ?></h3>
                </div>

                <?php if (!empty($doc['subject_name']) || !empty($doc['subject_code'])): ?>
                  <p class="nd-syl-card__subject">
                    <?= esc(trim(($doc['subject_code'] ?? '') . (!empty($doc['subject_code']) && !empty($doc['subject_name']) ? ' — ' : '') . ($doc['subject_name'] ?? ''))) ?>
                  </p>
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

                <?php if ($subDesc !== ''): ?>
                  <p class="nd-syl-card__desc"><?= esc($subDesc) ?></p>
                <?php endif; ?>

                <?php if (!empty($unitsList)): ?>
                  <details class="nd-syl-units-accordion">
                    <summary>View Unit-Wise Syllabus (<?= count($unitsList) ?> Units)</summary>
                    <ul class="nd-syl-units-list">
                      <?php foreach ($unitsList as $u): ?>
                        <li>
                          <strong>Unit <?= esc((string) ($u['unit_number'] ?? '')) ?>: <?= esc($u['unit_title'] ?? '') ?></strong>
                          <?php if (!empty($u['teaching_hours']) || !empty($u['weightage'])): ?>
                            <small>(<?= esc(trim(($u['teaching_hours'] ?? '') . ' ' . ($u['weightage'] ?? ''))) ?>)</small>
                          <?php endif; ?>
                          <?php if (!empty($u['topics'])): ?>
                            <p><?= esc($u['topics']) ?></p>
                          <?php endif; ?>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  </details>
                <?php endif; ?>

                <?php if (!empty($outcomesList)): ?>
                  <details class="nd-syl-units-accordion">
                    <summary>Learning Outcomes (<?= count($outcomesList) ?>)</summary>
                    <ul class="nd-syl-units-list">
                      <?php foreach ($outcomesList as $lo): ?>
                        <li><?= esc($lo) ?></li>
                      <?php endforeach; ?>
                    </ul>
                  </details>
                <?php endif; ?>

                <div class="nd-syl-card__meta">
                  <span><?= esc($doc['original_filename'] ?? 'syllabus.pdf') ?></span>
                  <span>&bull; <?= esc($doc['file_size_label'] ?? '') ?></span>
                  <?php if (!empty($doc['page_start'])): ?>
                    <span>&bull; Page <?= (int) $doc['page_start'] ?><?= (!empty($doc['page_end']) && $doc['page_end'] !== $doc['page_start']) ? '–' . (int) $doc['page_end'] : '' ?></span>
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
</section>
