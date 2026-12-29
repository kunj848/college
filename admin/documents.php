<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'documents';
$adminTitle = 'Uploaded Documents';
$adminBreadcrumbs = [['label' => 'Uploaded Documents']];

$allDocs = array_map(static fn(array $r): array => nd_enrich_syllabus_record($r), nd_syllabus_records(null, false));
$masterCourses = getDepartmentCourses(null);
$semMap = nd_bca_semesters();

$periodOptions = [];
foreach ($masterCourses as $cid => $cMeta) {
    foreach (($cMeta['periods'] ?? []) as $pk => $pv) {
        $periodOptions[$pk] = $pv;
    }
}
$sessionOptions = nd_all_filter_academic_years();
$initialDocQuery = trim((string) ($_GET['q'] ?? ''));

include __DIR__ . '/includes/header.php';
?>

<section class="adm-card glass-card">
  <div class="adm-card__head">
    <h2>All Uploaded Syllabus PDFs (<?= count($allDocs) ?>)</h2>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
      <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-btn adm-btn--gold adm-btn--sm">+ Upload BCA PDF</a>
      <a href="<?= esc(nd_admin_url('nursing-syllabus.php')) ?>" class="adm-btn adm-btn--navy adm-btn--sm">+ Upload Nursing PDF</a>
    </div>
  </div>

  <div class="adm-toolbar" data-filter-table="#all-docs-table">
    <div class="adm-input-box">
      <input type="search" value="<?= esc($initialDocQuery) ?>" placeholder="Search title, course, filename, session..." data-filter-key="q" aria-label="Search all documents">
    </div>
    <div class="adm-input-box" style="max-width:165px;">
      <select data-filter-key="dept" aria-label="Filter by department">
        <option value="all">All Departments</option>
        <option value="bca">BCA</option>
        <option value="nursing">Nursing</option>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:185px;">
      <select data-filter-key="course" aria-label="Filter by course">
        <option value="all">All Courses</option>
        <?php foreach ($masterCourses as $cid => $cMeta): ?>
          <option value="<?= esc(strtolower($cid)) ?>"><?= esc($cMeta['display_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:165px;">
      <select data-filter-key="authority" aria-label="Filter by authority">
        <option value="all">All Authorities</option>
        <option value="gnc">GNC</option>
        <option value="mkbu">MKBU</option>
        <option value="university">University</option>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:165px;">
      <select data-filter-key="period" aria-label="Filter by Academic Year or Semester">
        <option value="all">All Years / Sem</option>
        <?php foreach ($periodOptions as $pk => $pv): ?>
          <option value="<?= esc(strtolower((string) $pk)) ?>"><?= esc($pv) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:165px;">
      <select data-filter-key="session" aria-label="Filter by Academic Year">
        <option value="all">All Academic Years</option>
        <?php foreach ($sessionOptions as $sess): ?>
          <option value="<?= esc(strtolower($sess)) ?>"><?= esc($sess) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:145px;">
      <select data-filter-key="status" aria-label="Filter by status">
        <option value="all">All Status</option>
        <option value="published">Published</option>
        <option value="draft">Draft</option>
      </select>
    </div>
  </div>

  <?php if (empty($allDocs)): ?>
    <div class="adm-empty">No syllabus PDFs have been uploaded yet.</div>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table" id="all-docs-table" data-paginate="10" data-sortable>
        <thead>
          <tr>
            <th>#</th>
            <th>Department</th>
            <th>Course</th>
            <th>University / Council</th>
            <th>Duration</th>
            <th>Year / Semester</th>
            <th>Session</th>
            <th>Syllabus Title &amp; PDF</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $sn = 0; foreach ($allDocs as $doc): $sn++;
            $isBca = ($doc['department'] ?? '') === 'BCA';
            $courseId = $isBca ? 'bca' : (string) ($doc['course_id'] ?? $doc['course'] ?? '');
            $courseDisplay = (string) ($doc['course_display'] ?? $courseId);
            $periodKey = $isBca ? (string) ($doc['semester'] ?? '') : (string) ($doc['year_semester'] ?? '');
            $periodLabel = (string) ($doc['period_label'] ?? $periodKey);
            $authShort = (string) ($doc['authority_short'] ?? 'N/A');
            $authFull = (string) ($doc['authority_full'] ?? '');
            $isCouncil = ($doc['authority_type'] ?? '') === 'Nursing Council';
            $editUrl = $isBca
              ? nd_admin_url('bca-syllabus.php?edit=' . rawurlencode((string) $doc['id']))
              : nd_admin_url('nursing-syllabus.php?edit=' . rawurlencode((string) $doc['id']));
          ?>
            <tr
              data-row
              data-dept="<?= esc(strtolower((string) ($doc['department'] ?? ''))) ?>"
              data-course="<?= esc(strtolower($courseId)) ?>"
              data-authority="<?= esc(strtolower($authShort)) ?>"
              data-period="<?= esc(strtolower($periodKey)) ?>"
              data-session="<?= esc(strtolower((string) ($doc['academic_year'] ?? ''))) ?>"
              data-status="<?= esc(strtolower((string) ($doc['status'] ?? 'draft'))) ?>"
              data-search="<?= esc(strtolower(($doc['syllabus_title'] ?? '') . ' ' . ($doc['original_filename'] ?? '') . ' ' . ($doc['subject_name'] ?? '') . ' ' . ($doc['academic_year'] ?? '') . ' ' . $courseDisplay . ' ' . $authShort . ' ' . $authFull)) ?>"
            >
              <td><strong><?= $sn ?></strong></td>
              <td><span class="adm-badge adm-badge--gold"><?= esc($doc['department'] ?? '') ?></span></td>
              <td><strong><?= esc($courseDisplay) ?></strong></td>
              <td>
                <span class="adm-badge <?= $isCouncil ? 'adm-badge--council' : 'adm-badge--university' ?>" title="<?= esc($authFull) ?>">
                  <?= esc($authShort) ?>
                </span>
              </td>
              <td><?= esc($doc['duration'] ?? '—') ?></td>
              <td><?= esc($periodLabel) ?></td>
              <td><?= esc($doc['academic_year'] ?? '') ?></td>
              <td>
                <strong><?= esc($doc['syllabus_title'] ?? '') ?></strong><br>
                <small style="color:var(--adm-muted);"><?= esc($doc['original_filename'] ?? '') ?> (<?= esc($doc['file_size_label'] ?? '') ?>)</small>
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
                  <a href="<?= esc($editUrl) ?>" class="adm-btn adm-btn--navy adm-btn--xs">Edit</a>
                  <form method="post" action="<?= esc(nd_admin_url('actions/syllabus-actions.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_publish">
                    <input type="hidden" name="return_to" value="documents.php">
                    <input type="hidden" name="id" value="<?= esc($doc['id']) ?>">
                    <button type="submit" class="adm-btn adm-btn--xs <?= ($doc['status'] ?? '') === 'published' ? 'adm-btn--ghost' : 'adm-btn--success' ?>">
                      <?= ($doc['status'] ?? '') === 'published' ? 'Unpublish' : 'Publish' ?>
                    </button>
                  </form>
                  <form id="del-all-<?= esc($doc['id']) ?>" method="post" action="<?= esc(nd_admin_url('actions/syllabus-actions.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="return_to" value="documents.php">
                    <input type="hidden" name="id" value="<?= esc($doc['id']) ?>">
                    <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" data-confirm-submit="del-all-<?= esc($doc['id']) ?>" data-confirm-text="Delete syllabus '<?= esc($doc['syllabus_title'] ?? '') ?>' permanently?">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p id="all-docs-table-empty" class="adm-empty" hidden>No documents match your filter criteria.</p>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
