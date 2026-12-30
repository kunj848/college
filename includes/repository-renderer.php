<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Production-Safe BCA Repository HTML Renderer
 * Renders exact existing .nd-syl-tabs and .nd-syl-panel markup with strict escaping.
 * Supports UTF-8 Gujarati & English text and cache-busted PDF links (?v=<file_hash>).
 */

function nd_bca_media_link(string $id, string $mode = 'preview', string $fileHash = ''): string
{
    $cleanMode = ($mode === 'download') ? 'download' : 'preview';
    $url = 'api/media.php?type=syllabus&id=' . rawurlencode($id) . '&mode=' . $cleanMode;
    if ($fileHash !== '' && preg_match('/^[a-f0-9]{8}$/i', $fileHash)) {
        $url .= '&v=' . rawurlencode(strtolower($fileHash));
    }
    return page_url($url);
}

function nd_render_bca_repository_inner(array $repoData, string $requestedSem = ''): void
{
    $semesters = is_array($repoData['semesters'] ?? null) ? $repoData['semesters'] : [];
    if (empty($semesters)) {
        nd_render_maintenance_state('syllabus', 'B.C.A. Department');
        return;
    }

    $validKeys = array_column($semesters, 'key');
    if ($requestedSem === '' || !in_array($requestedSem, $validKeys, true)) {
        $requestedSem = (string) $validKeys[0];
        foreach ($semesters as $sem) {
            if (!empty($sem['documents'])) {
                $requestedSem = (string) $sem['key'];
                break;
            }
        }
    }
    ?>
    <div class="nd-syl-tabs" role="tablist" aria-label="Filter BCA syllabus by semester">
      <?php foreach ($semesters as $sem):
        $sk = (string) ($sem['key'] ?? '');
        $slbl = (string) ($sem['name'] ?? $sk);
        $docs = is_array($sem['documents'] ?? null) ? $sem['documents'] : [];
        $isActive = ($sk === $requestedSem);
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
          <span class="nd-syl-tab__count"><?= count($docs) ?></span>
        </button>
      <?php endforeach; ?>
    </div>

    <?php foreach ($semesters as $sem):
      $sk = (string) ($sem['key'] ?? '');
      $slbl = (string) ($sem['name'] ?? $sk);
      $docs = is_array($sem['documents'] ?? null) ? $sem['documents'] : [];
      $isActive = ($sk === $requestedSem);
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
              $docId = (string) ($doc['id'] ?? '');
              $fileHash = (string) ($doc['file_hash'] ?? '');
              $subDesc = (string) ($doc['description'] ?? '');
              $unitsList = is_array($doc['units'] ?? null) ? $doc['units'] : [];
              $outcomesList = is_array($doc['learning_outcomes'] ?? null) ? $doc['learning_outcomes'] : [];
              $previewUrl = nd_bca_media_link($docId, 'preview', $fileHash);
              $downloadUrl = nd_bca_media_link($docId, 'download', $fileHash);
            ?>
              <article class="card card--inner-lined nd-syl-card" data-doc-id="<?= esc($docId) ?>">
                <div class="nd-syl-card__top">
                  <div class="nd-syl-card__badges">
                    <span class="placeholder-tag"><?= esc((string) ($doc['period_label'] ?? $slbl)) ?></span>
                    <span class="nd-syl-card__auth"><?= esc((string) ($doc['authority_short'] ?? 'MKBU')) ?></span>
                    <?php if (!empty($doc['subject_category'])): ?>
                      <span class="nd-syl-card__cat"><?= esc((string) $doc['subject_category']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($doc['delivery_mode'])): ?>
                      <span class="nd-syl-card__mode"><?= esc((string) $doc['delivery_mode']) ?></span>
                    <?php endif; ?>
                  </div>
                  <span class="nd-syl-card__year">Session <?= esc((string) ($doc['academic_year'] ?? '')) ?></span>
                </div>

                <div class="nd-syl-card__headline">
                  <span class="nd-syl-pdf-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M9 15h6"/><path d="M9 11h3"/></svg>
                  </span>
                  <h3 class="nd-syl-card__title"><?= esc((string) ($doc['syllabus_title'] ?? '')) ?></h3>
                </div>

                <?php if (!empty($doc['subject_name']) || !empty($doc['subject_code'])): ?>
                  <p class="nd-syl-card__subject">
                    <?= esc(trim((string) ($doc['subject_code'] ?? '') . (!empty($doc['subject_code']) && !empty($doc['subject_name']) ? ' — ' : '') . (string) ($doc['subject_name'] ?? ''))) ?>
                  </p>
                <?php endif; ?>

                <?php if (!empty($doc['credits']) || !empty($doc['total_marks']) || !empty($doc['teaching_hours'])): ?>
                  <div class="nd-syl-card__specs">
                    <?php if (!empty($doc['credits'])): ?>
                      <span><strong>Credits:</strong> <?= esc((string) $doc['credits']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($doc['total_marks'])): ?>
                      <span><strong>Marks:</strong> <?= esc((string) $doc['total_marks']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($doc['teaching_hours'])): ?>
                      <span><strong>Hours:</strong> <?= esc((string) $doc['teaching_hours']) ?></span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>

                <?php if ($subDesc !== ''): ?>
                  <p class="nd-syl-card__desc"><?= esc($subDesc) ?></p>
                <?php endif; ?>

                <?php if (!empty($unitsList)): ?>
                  <details class="nd-syl-units-accordion" data-acc-key="<?= esc($docId . ':units') ?>">
                    <summary>View Unit-Wise Syllabus (<?= count($unitsList) ?> Units)</summary>
                    <ul class="nd-syl-units-list">
                      <?php foreach ($unitsList as $u): ?>
                        <li>
                          <strong>Unit <?= esc((string) ($u['unit_number'] ?? '')) ?>: <?= esc((string) ($u['unit_title'] ?? '')) ?></strong>
                          <?php if (!empty($u['teaching_hours']) || !empty($u['weightage'])): ?>
                            <small>(<?= esc(trim((string) ($u['teaching_hours'] ?? '') . ' ' . (string) ($u['weightage'] ?? ''))) ?>)</small>
                          <?php endif; ?>
                          <?php if (!empty($u['topics'])): ?>
                            <p><?= esc((string) $u['topics']) ?></p>
                          <?php endif; ?>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  </details>
                <?php endif; ?>

                <?php if (!empty($outcomesList)): ?>
                  <details class="nd-syl-units-accordion" data-acc-key="<?= esc($docId . ':outcomes') ?>">
                    <summary>Learning Outcomes (<?= count($outcomesList) ?>)</summary>
                    <ul class="nd-syl-units-list">
                      <?php foreach ($outcomesList as $lo): ?>
                        <li><?= esc((string) $lo) ?></li>
                      <?php endforeach; ?>
                    </ul>
                  </details>
                <?php endif; ?>

                <div class="nd-syl-card__meta">
                  <span><?= esc((string) ($doc['original_filename'] ?? 'syllabus.pdf')) ?></span>
                  <span>&bull; <?= esc((string) ($doc['file_size_label'] ?? '')) ?></span>
                  <?php if (!empty($doc['page_start'])): ?>
                    <span>&bull; Page <?= (int) $doc['page_start'] ?><?= (!empty($doc['page_end']) && $doc['page_end'] !== $doc['page_start']) ? '–' . (int) $doc['page_end'] : '' ?></span>
                  <?php endif; ?>
                </div>
                <div class="nd-syl-card__actions">
                  <a href="<?= esc($previewUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--navy btn--sm" data-no-barba>
                    <span>View PDF</span>
                  </a>
                  <a href="<?= esc($downloadUrl) ?>" class="btn btn--outline-gold btn--sm" style="color:var(--clr-deep-navy);border-color:rgba(16,29,53,0.28);" data-no-barba>
                    <span>Download PDF</span>
                  </a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach;
}
