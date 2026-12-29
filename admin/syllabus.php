<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'syllabus';
$adminTitle = 'All Syllabus Documents';
$adminBreadcrumbs = [['label' => 'All Syllabus']];

$q = trim((string) ($_GET['q'] ?? ''));
$deptFilter = strtoupper(trim((string) ($_GET['dept'] ?? 'ALL')));
$ayFilter = trim((string) ($_GET['ay'] ?? 'ALL'));
$statusFilter = strtolower(trim((string) ($_GET['status'] ?? 'all')));

$allSyllabi = array_map(static fn(array $r): array => nd_enrich_syllabus_record($r), nd_syllabus_records());
$yearsSet = array_keys(nd_dynamic_academic_years());
foreach ($allSyllabi as $r) {
    $yr = trim((string) ($r['academic_year'] ?? ''));
    if ($yr !== '' && !in_array($yr, $yearsSet, true)) {
        $yearsSet[] = $yr;
    }
}
rsort($yearsSet);

$filtered = array_values(array_filter($allSyllabi, static function (array $r) use ($q, $deptFilter, $ayFilter, $statusFilter): bool {
    if ($deptFilter !== 'ALL' && strtoupper((string) ($r['department'] ?? '')) !== $deptFilter) {
        return false;
    }
    if ($ayFilter !== 'ALL' && trim((string) ($r['academic_year'] ?? '')) !== $ayFilter) {
        return false;
    }
    if ($statusFilter !== 'all' && strtolower((string) ($r['status'] ?? 'draft')) !== $statusFilter) {
        return false;
    }
    if ($q !== '') {
        $hay = strtolower(implode(' ', [
            (string) ($r['syllabus_title'] ?? ''),
            (string) ($r['course'] ?? ''),
            (string) ($r['subject_code'] ?? ''),
            (string) ($r['subject_name'] ?? ''),
            (string) ($r['original_filename'] ?? ''),
        ]));
        return strpos($hay, strtolower($q)) !== false;
    }
    return true;
}));

include __DIR__ . '/includes/header.php';
?>

<section class="adm-card glass-card">
  <div class="adm-card__head">
    <div>
      <h2>Unified Syllabus Repository (<?= count($filtered) ?>)</h2>
      <p class="adm-chart-sub">View, publish, preview, and manage all BCA &amp; Nursing syllabus PDFs in one place</p>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
      <?php if (nd_admin_can('manage_syllabus', 'BCA')): ?>
        <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-btn adm-btn--gold adm-btn--xs">+ Upload BCA</a>
      <?php endif; ?>
      <?php if (nd_admin_can('manage_syllabus', 'Nursing')): ?>
        <a href="<?= esc(nd_admin_url('nursing-syllabus.php')) ?>" class="adm-btn adm-btn--navy adm-btn--xs">+ Upload Nursing</a>
      <?php endif; ?>
    </div>
  </div>

  <form method="get" action="<?= esc(nd_admin_url('syllabus.php')) ?>" style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:1rem;">
    <input type="search" name="q" value="<?= esc($q) ?>" class="nd-mini-select" placeholder="Search title, code, filename...">
    <select name="dept" class="nd-mini-select">
      <option value="ALL" <?= $deptFilter === 'ALL' ? 'selected' : '' ?>>All Departments</option>
      <option value="BCA" <?= $deptFilter === 'BCA' ? 'selected' : '' ?>>BCA</option>
      <option value="NURSING" <?= $deptFilter === 'NURSING' ? 'selected' : '' ?>>Nursing</option>
    </select>
    <select name="ay" class="nd-mini-select">
      <option value="ALL" <?= $ayFilter === 'ALL' ? 'selected' : '' ?>>All Years</option>
      <?php foreach ($yearsSet as $yr): ?>
        <option value="<?= esc($yr) ?>" <?= $ayFilter === $yr ? 'selected' : '' ?>><?= esc($yr) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" class="nd-mini-select">
      <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Status</option>
      <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Published</option>
      <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
    </select>
    <button type="submit" class="adm-btn adm-btn--gold adm-btn--xs">Apply</button>
    <a href="<?= esc(nd_admin_url('syllabus.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Clear Filters</a>
  </form>

  <?php if (empty($filtered)): ?>
    <div class="adm-empty">
      <p style="margin:0;">No syllabus records match your active filters.</p>
    </div>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Title / File</th>
            <th>Department &amp; Period</th>
            <th>Session</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($filtered as $doc):
            $docId = (string) ($doc['id'] ?? '');
            $docDept = (string) ($doc['department'] ?? '');
            $canEditDoc = nd_admin_can('manage_syllabus', $docDept);
            $editUrl = nd_admin_url(($docDept === 'BCA' ? 'bca-syllabus.php' : 'nursing-syllabus.php') . '?edit=' . rawurlencode($docId));
          ?>
            <tr>
              <td>
                <strong><?= esc($doc['syllabus_title'] ?? '') ?></strong><br>
                <small style="color:var(--text-secondary);"><?= esc(($doc['original_filename'] ?? '') . ' • ' . ($doc['file_size_label'] ?? '')) ?></small>
              </td>
              <td>
                <span class="adm-badge adm-badge--gold"><?= esc($docDept) ?></span>
                <small style="margin-left:0.35rem;"><?= esc(($doc['course'] ?? '') . ' • ' . ($doc['period_label'] ?? '')) ?></small>
              </td>
              <td><?= esc($doc['academic_year'] ?? '') ?></td>
              <td>
                <span class="adm-badge <?= ($doc['status'] ?? '') === 'published' ? 'adm-badge--published' : 'adm-badge--draft' ?>">
                  <?= esc(ucfirst((string) ($doc['status'] ?? 'draft'))) ?>
                </span>
              </td>
              <td>
                <div class="adm-actions">
                  <button
                    type="button"
                    class="adm-btn adm-btn--ghost adm-btn--xs"
                    data-preview-pdf="<?= esc(nd_syllabus_media_url($docId, 'preview')) ?>"
                    data-download-pdf="<?= esc(nd_syllabus_media_url($docId, 'download')) ?>"
                    data-preview-title="<?= esc($doc['syllabus_title'] ?? 'Syllabus PDF') ?>"
                  >Preview</button>
                  <a href="<?= esc(nd_syllabus_media_url($docId, 'download')) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Download</a>
                  <?php if ($canEditDoc): ?>
                    <a href="<?= esc($editUrl) ?>" class="adm-btn adm-btn--navy adm-btn--xs">Edit</a>
                    <form method="post" action="<?= esc(nd_admin_url('actions/syllabus-actions.php')) ?>" style="display:inline;">
                      <?= nd_admin_csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_publish">
                      <input type="hidden" name="id" value="<?= esc($docId) ?>">
                      <input type="hidden" name="return_to" value="syllabus.php">
                      <button type="submit" class="adm-btn adm-btn--gold adm-btn--xs"><?= ($doc['status'] ?? '') === 'published' ? 'Unpublish' : 'Publish' ?></button>
                    </form>
                    <form id="del-syl-<?= esc($docId) ?>" method="post" action="<?= esc(nd_admin_url('actions/syllabus-actions.php')) ?>" style="display:inline;">
                      <?= nd_admin_csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= esc($docId) ?>">
                      <input type="hidden" name="return_to" value="syllabus.php">
                      <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" data-confirm-submit="del-syl-<?= esc($docId) ?>" data-confirm-text="Delete this syllabus record permanently?">Delete</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
