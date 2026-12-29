<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();
nd_require_permission('view_department', 'BCA', false, 'dashboard.php');

$adminPageId = 'bca-repository';
$adminTitle = 'BCA Syllabus Repository';
$adminBreadcrumbs = [
    ['label' => 'BCA', 'href' => nd_admin_url('bca-syllabus.php')],
    ['label' => 'Repository'],
];

$semMap = nd_bca_semesters();
$bcaDocs = array_map(static fn(array $r): array => nd_enrich_syllabus_record($r), nd_syllabus_records('BCA', false));
$bcaSessionsFilter = nd_all_filter_academic_years();

include __DIR__ . '/includes/header.php';
?>

<section class="adm-min-hero">
  <div class="adm-min-hero__info">
    <h2 class="adm-min-hero__title">BCA Syllabus Repository (<?= count($bcaDocs) ?>)</h2>
    <p class="adm-min-hero__sub">Semester 1–6 MKBU curriculum documents</p>
  </div>
  <div class="adm-min-hero__actions">
    <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-btn adm-btn--gold adm-btn--sm">
      <?= nd_admin_svg_icon('plus') ?><span>Upload BCA Syllabus</span>
    </a>
  </div>
</section>

<section class="adm-card adm-min-panel">
  <div class="adm-toolbar" data-filter-table="#bca-syl-table">
    <div class="adm-input-box">
      <input type="search" placeholder="Search title, subject, code, session..." data-filter-key="q" aria-label="Search BCA syllabi">
    </div>
    <div class="adm-input-box" style="max-width:190px;">
      <select data-filter-key="sem" aria-label="Filter by semester">
        <option value="all">All Semesters</option>
        <?php foreach ($semMap as $k => $lbl): ?>
          <option value="<?= esc($k) ?>"><?= esc($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:175px;">
      <select data-filter-key="session" aria-label="Filter by Academic Year">
        <option value="all">All Academic Years</option>
        <?php foreach ($bcaSessionsFilter as $sess): ?>
          <option value="<?= esc(strtolower($sess)) ?>"><?= esc($sess) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:165px;">
      <select data-filter-key="status" aria-label="Filter by status">
        <option value="all">All Status</option>
        <option value="published">Published</option>
        <option value="draft">Draft</option>
      </select>
    </div>
  </div>

  <?php if (empty($bcaDocs)): ?>
    <div class="adm-empty">
      <p style="margin:0 0 0.85rem;">No BCA syllabus documents uploaded yet.</p>
      <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-btn adm-btn--gold adm-btn--sm">Upload First BCA Syllabus</a>
    </div>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table adm-min-table" id="bca-syl-table" data-paginate="10" data-sortable>
        <thead>
          <tr>
            <th>#</th>
            <th>Semester</th>
            <th>Academic Year</th>
            <th>Syllabus Title &amp; Subject</th>
            <th>PDF File</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $sn = 0; foreach ($bcaDocs as $doc): $sn++; ?>
            <tr
              data-row
              data-sem="<?= esc($doc['semester'] ?? '') ?>"
              data-session="<?= esc(strtolower((string) ($doc['academic_year'] ?? ''))) ?>"
              data-status="<?= esc($doc['status'] ?? 'draft') ?>"
              data-search="<?= esc(strtolower(($doc['syllabus_title'] ?? '') . ' ' . ($doc['subject_name'] ?? '') . ' ' . ($doc['subject_code'] ?? '') . ' ' . ($doc['academic_year'] ?? '') . ' ' . ($doc['original_filename'] ?? ''))) ?>"
            >
              <td><strong><?= $sn ?></strong></td>
              <td><span class="adm-badge adm-badge--gold" style="white-space:nowrap;"><?= esc($doc['period_label'] ?? $doc['semester'] ?? '') ?></span></td>
              <td><span class="adm-min-muted"><?= esc($doc['academic_year'] ?? '') ?></span></td>
              <td>
                <strong class="adm-min-doc-title"><?= esc($doc['syllabus_title'] ?? '') ?></strong>
                <?php if (!empty($doc['subject_name']) || !empty($doc['subject_code'])): ?>
                  <small class="adm-min-doc-meta"><?= esc(trim(($doc['subject_code'] ?? '') . ' ' . ($doc['subject_name'] ?? ''))) ?></small>
                <?php endif; ?>
                <?php if (!empty($doc['description'])): ?>
                  <small class="adm-min-doc-meta"><?= esc($doc['description']) ?></small>
                <?php endif; ?>
              </td>
              <td>
                <small><?= esc($doc['original_filename'] ?? '') ?></small><br>
                <small class="adm-min-muted"><?= esc($doc['file_size_label'] ?? '') ?></small>
              </td>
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
                    data-preview-pdf="<?= esc(nd_syllabus_media_url((string) $doc['id'], 'preview')) ?>"
                    data-download-pdf="<?= esc(nd_syllabus_media_url((string) $doc['id'], 'download')) ?>"
                    data-preview-title="<?= esc($doc['syllabus_title'] ?? '') ?>"
                  >View</button>
                  <a href="<?= esc(nd_syllabus_media_url((string) $doc['id'], 'download')) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Download</a>
                  <a href="<?= esc(nd_admin_url('bca-syllabus.php?edit=' . rawurlencode((string) $doc['id']))) ?>" class="adm-btn adm-btn--navy adm-btn--xs">Edit</a>
                  <form method="post" action="<?= esc(nd_admin_url('actions/syllabus-actions.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_publish">
                    <input type="hidden" name="return_to" value="bca-repository.php">
                    <input type="hidden" name="id" value="<?= esc($doc['id']) ?>">
                    <button type="submit" class="adm-btn adm-btn--xs <?= ($doc['status'] ?? '') === 'published' ? 'adm-btn--ghost' : 'adm-btn--success' ?>">
                      <?= ($doc['status'] ?? '') === 'published' ? 'Unpublish' : 'Publish' ?>
                    </button>
                  </form>
                  <form id="del-bca-<?= esc($doc['id']) ?>" method="post" action="<?= esc(nd_admin_url('actions/syllabus-actions.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="return_to" value="bca-repository.php">
                    <input type="hidden" name="id" value="<?= esc($doc['id']) ?>">
                    <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" data-confirm-submit="del-bca-<?= esc($doc['id']) ?>" data-confirm-text="Delete syllabus '<?= esc($doc['syllabus_title'] ?? '') ?>' and its PDF permanently?">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p id="bca-syl-table-empty" class="adm-empty" hidden>No matching BCA syllabus documents found.</p>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
