<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once dirname(__DIR__) . '/sync/sync-service.php';
$adminAuth = nd_require_admin();
nd_require_permission('view_department', 'BCA', false, 'dashboard.php');

$adminPageId = 'bca-syllabus';
$adminTitle = 'BCA Syllabus Management';
$adminBreadcrumbs = [['label' => 'BCA'], ['label' => 'Syllabus']];
$adminExtraCss = ['assets/css/admin-sync.css'];
$syncSummary = nd_sync_get_status_summary();
$canManageBcaSync = nd_admin_can('manage_syllabus', 'BCA');

$bcaDocs = array_map(static fn(array $r): array => nd_enrich_syllabus_record($r), nd_syllabus_records('BCA', false));
$bcaCourseInfo = function_exists('getCourseDetails') ? (getCourseDetails('bca') ?? []) : [];
$bcaSemesters = function_exists('nd_bca_semesters') ? nd_bca_semesters() : [];

// Compute real per-semester counts & timestamps from stored JSON records
$semStats = [];
foreach ($bcaSemesters as $semKey => $semLabel) {
    $semStats[$semKey] = [
        'label' => $semLabel,
        'total' => 0,
        'published' => 0,
        'latest_ay' => '',
        'updated_at' => '',
    ];
}
foreach ($bcaDocs as $doc) {
    $sk = trim((string) ($doc['semester'] ?? $doc['year_semester'] ?? ''));
    if ($sk !== '' && isset($semStats[$sk])) {
        $semStats[$sk]['total']++;
        if (($doc['status'] ?? '') === 'published') {
            $semStats[$sk]['published']++;
        }
        if ($semStats[$sk]['latest_ay'] === '' && !empty($doc['academic_year'])) {
            $semStats[$sk]['latest_ay'] = (string) $doc['academic_year'];
        }
        $ts = (string) ($doc['updated_at'] ?? $doc['created_at'] ?? '');
        if ($ts !== '' && strcmp($ts, $semStats[$sk]['updated_at']) > 0) {
            $semStats[$sk]['updated_at'] = $ts;
        }
    }
}

$editId = trim((string) ($_GET['edit'] ?? ''));
$editDoc = $editId !== '' ? nd_syllabus_find($editId) : null;
if ($editDoc && ($editDoc['department'] ?? '') !== 'BCA') {
    $editDoc = null;
}

$formModeDefaultDept = 'BCA';
$returnPage = 'bca-syllabus.php';

include __DIR__ . '/includes/header.php';
?>

<!-- Clean Page Header -->
<section class="adm-min-hero">
  <div class="adm-min-hero__info">
    <h2 class="adm-min-hero__title"><?= $editDoc ? 'Edit BCA Syllabus' : 'BCA Syllabus Management' ?></h2>
    <p class="adm-min-hero__sub">Manage academic subjects, semester-wise syllabus, and MKBU university curriculum.</p>
  </div>
  <div class="adm-min-hero__actions">
    <a href="#nd-intelligent-syllabus-form" class="adm-btn adm-btn--gold adm-btn--sm">
      <?= nd_admin_svg_icon('plus') ?><span>Upload Syllabus</span>
    </a>
    <a href="<?= esc(nd_admin_url('bca-repository.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">
      Repository (<?= count($bcaDocs) ?>)
    </a>
    <a href="<?= esc((string) ($syncSummary['public_url'] ?? 'https://ndnakuminstitute.ct.ws')) ?>" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn--ghost adm-btn--sm">
      View Website &nearr;
    </a>
  </div>
</section>

<!-- Compact Live Website Sync Status Strip -->
<section
  class="adm-sync-panel"
  data-sync-panel
  data-sync-endpoint="<?= esc(nd_admin_url('sync-status.php')) ?>"
  data-csrf="<?= esc(nd_admin_csrf_token()) ?>"
  aria-label="Live Website Sync Status"
  style="padding:0.9rem 1.15rem;margin-bottom:1rem;"
>
  <div class="adm-sync-panel__head" style="margin-bottom:0;align-items:center;">
    <div>
      <div class="adm-sync-panel__title-wrap">
        <strong style="font-size:0.92rem;">Live Website Sync</strong>
        <span class="adm-sync-pill adm-sync-pill--<?= esc((string) $syncSummary['color']) ?>" data-sync-pill>
          <span class="adm-sync-pill__dot" aria-hidden="true"></span>
          <span data-sync-pill-label><?= esc((string) $syncSummary['label']) ?></span>
        </span>
        <span style="font-size:0.78rem;color:var(--text-secondary);">
          Local <strong data-sync-field="local_version">v<?= (int) $syncSummary['local_version'] ?></strong>
          &middot; Live <strong data-sync-field="published_version">v<?= (int) $syncSummary['published_version'] ?></strong>
          &middot; Pending <strong data-sync-field="pending_changes"><?= (int) ($syncSummary['pending_changes'] + $syncSummary['retrying_changes']) ?></strong>
        </span>
      </div>
      <p class="adm-sync-panel__sub" data-sync-field="publishing_status"><?= esc((string) $syncSummary['publishing_status']) ?></p>
      <?php if (empty($syncSummary['credentials_configured'])): ?>
        <p class="adm-sync-panel__sub" style="margin-top:0.25rem;font-size:0.78rem;">
          Setup required to auto-upload to <strong>ndnakuminstitute.ct.ws</strong>: run <code>scripts\configure-sync-secrets.ps1</code> in PowerShell.
          <span style="display:inline-block;">(લાઈવ પર આપમેળે મોકલવા માટે એકવાર <code>configure-sync-secrets.ps1</code> ચલાવો.)</span>
        </p>
      <?php endif; ?>
    </div>
    <div class="adm-sync-actions">
      <?php if ($canManageBcaSync): ?>
        <button type="button" class="adm-btn adm-btn--primary adm-btn--xs" data-sync-action="sync_now">Sync Now</button>
        <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-sync-action="test_connection">Test Connection</button>
      <?php endif; ?>
      <a href="<?= esc(nd_admin_url('sync-dashboard.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Sync Dashboard</a>
      <a href="<?= esc((string) $syncSummary['public_bca_url']) ?>" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn--gold adm-btn--xs">Open Live BCA &nearr;</a>
    </div>
  </div>
  <div class="adm-sync-progress" data-sync-progress hidden aria-hidden="true" style="margin:0.65rem 0 0;">
    <div class="adm-sync-progress__bar"></div>
  </div>
  <p class="adm-sync-error" data-sync-error-box style="margin:0.65rem 0 0;" <?= $syncSummary['last_error'] !== '' ? '' : 'hidden' ?>>
    <?php if ($syncSummary['last_error'] !== ''): ?>
      Last Error: <?= esc((string) $syncSummary['last_error']) ?>
    <?php endif; ?>
  </p>
</section>

<!-- Section 1: 4 Compact Academic Information Bento Cards -->
<section class="adm-acad-cards" aria-label="BCA Academic Information">
  <div class="adm-acad-card">
    <span class="adm-acad-card__icon" aria-hidden="true"><?= nd_admin_svg_icon('code') ?></span>
    <div class="adm-acad-card__body">
      <span class="adm-acad-card__kicker">Department</span>
      <strong class="adm-acad-card__val">B.C.A.</strong>
      <span class="adm-acad-card__sub">Computer Applications</span>
    </div>
  </div>
  <div class="adm-acad-card">
    <span class="adm-acad-card__icon is-gold" aria-hidden="true"><?= nd_admin_svg_icon('building') ?></span>
    <div class="adm-acad-card__body">
      <span class="adm-acad-card__kicker">University</span>
      <strong class="adm-acad-card__val"><?= esc((string) ($bcaCourseInfo['authority_short'] ?? 'MKBU')) ?></strong>
      <span class="adm-acad-card__sub"><?= esc((string) ($bcaCourseInfo['authority_full'] ?? 'Maharaja Krishnakumarsinhji Bhavnagar University')) ?></span>
    </div>
  </div>
  <div class="adm-acad-card">
    <span class="adm-acad-card__icon is-teal" aria-hidden="true"><?= nd_admin_svg_icon('calendar') ?></span>
    <div class="adm-acad-card__body">
      <span class="adm-acad-card__kicker">Course Duration</span>
      <strong class="adm-acad-card__val"><?= esc((string) ($bcaCourseInfo['duration_label'] ?? '3 Years')) ?></strong>
      <span class="adm-acad-card__sub">Dynamic course master</span>
    </div>
  </div>
  <div class="adm-acad-card">
    <span class="adm-acad-card__icon is-purple" aria-hidden="true"><?= nd_admin_svg_icon('layers') ?></span>
    <div class="adm-acad-card__body">
      <span class="adm-acad-card__kicker">Structure</span>
      <strong class="adm-acad-card__val"><?= esc((string) ($bcaCourseInfo['academic_structure'] ?? 'Semester-wise')) ?></strong>
      <span class="adm-acad-card__sub"><?= count($bcaSemesters) ?> Active Semesters</span>
    </div>
  </div>
</section>

<!-- Section 2: 6 Responsive Semester Management Cards (Real Data) -->
<?php if (!empty($semStats)): ?>
<section class="adm-card" aria-label="Semester Management">
  <div class="adm-card__head">
    <div>
      <h2>Semester Management</h2>
      <p class="adm-min-sub">Live syllabus count and quick upload controls for each semester</p>
    </div>
    <a href="<?= esc(nd_admin_url('bca-repository.php')) ?>" class="adm-head-link">Open Full Repository &rarr;</a>
  </div>
  <div class="adm-sem-grid">
    <?php $sIdx = 0; foreach ($semStats as $sKey => $st): $sIdx++;
      $numPad = str_pad((string) $sIdx, 2, '0', STR_PAD_LEFT);
      $hasDocs = $st['total'] > 0;
      $statusBadge = $st['published'] > 0 ? ['label' => 'Published', 'cls' => 'adm-badge--published'] : ($hasDocs ? ['label' => 'Draft', 'cls' => 'adm-badge--draft'] : ['label' => 'Empty', 'cls' => '']);
      $updLabel = $st['updated_at'] !== '' ? date('d M Y', strtotime($st['updated_at']) ?: time()) : '—';
    ?>
      <article class="adm-sem-card">
        <div class="adm-sem-card__head">
          <span class="adm-sem-num"><b><?= esc($numPad) ?></b><?= esc($st['label']) ?></span>
          <span class="adm-badge <?= esc($statusBadge['cls']) ?>"><?= esc($statusBadge['label']) ?></span>
        </div>
        <div class="adm-sem-card__meta">
          <div><span>Uploaded PDFs</span><strong><?= (int) $st['total'] ?></strong></div>
          <div><span>Published</span><strong><?= (int) $st['published'] ?></strong></div>
          <div><span>Academic Year</span><strong><?= esc($st['latest_ay'] !== '' ? $st['latest_ay'] : '—') ?></strong></div>
          <div><span>Last Updated</span><strong><?= esc($updLabel) ?></strong></div>
        </div>
        <div class="adm-sem-card__foot">
          <a href="<?= esc(nd_admin_url('bca-repository.php?sem=' . rawurlencode((string) $sKey))) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">View</a>
          <button type="button" class="adm-btn adm-btn--primary adm-btn--xs" data-select-bca-sem="<?= esc((string) $sKey) ?>">+ Upload</button>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Section 3: Intelligent Syllabus Upload & Auto-Extraction Form (Preserved Hooks) -->
<?php
include __DIR__ . '/includes/syllabus-form.php';
?>
<script src="<?= esc(nd_admin_url('assets/js/bca-sync-panel.js?v=' . @filemtime(__DIR__ . '/assets/js/bca-sync-panel.js'))) ?>" defer></script>
<?php
include __DIR__ . '/includes/footer.php';
?>
