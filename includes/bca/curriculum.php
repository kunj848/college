<?php
/**
 * B.C.A. Dynamic Six-Semester Syllabus Section (#curriculum)
 * Reads the latest atomically published snapshot from data/bca/manifest.json
 * (falling back cleanly to storage/syllabus.json when absent) and supports
 * lightweight automatic live refresh without full-page reloads.
 */
require_once dirname(__DIR__) . '/repository-reader.php';
require_once dirname(__DIR__) . '/repository-renderer.php';

$repoData = nd_bca_repo_read_published();
$requestedSem = trim((string) ($_GET['sem'] ?? ''));
?>
<section class="section section--subtle bca-cur-section" id="curriculum" <?= nd_live_section_attrs('bca') ?>>
  <div class="container">
    <?php render_section_heading(
      'Academic Curriculum & Syllabus',
      'B.C.A. Semester-Wise Syllabus Documents',
      'Select any semester (Semester 1 to Semester 6) to view or download published syllabus PDFs updated by the college academic office.',
      true
    ); ?>

    <div
      data-bca-repo-root
      data-manifest-url="<?= esc(page_url('data/bca/manifest.json')) ?>"
      data-repo-base-url="<?= esc(page_url('data/bca/')) ?>"
      data-media-base-url="<?= esc(page_url('api/media.php')) ?>"
      data-current-version="<?= (int) ($repoData['version'] ?? 0) ?>"
      data-poll-interval="<?= (int) (($repoData['poll_interval'] ?? 30) * 1000) ?>"
    >
      <?php nd_render_bca_repository_inner($repoData, $requestedSem); ?>
    </div>
  </div>
</section>
