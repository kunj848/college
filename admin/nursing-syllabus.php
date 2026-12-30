<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();
nd_require_permission('view_department', 'Nursing', false, 'dashboard.php');

$adminPageId = 'nursing-syllabus';
$adminTitle = 'Nursing Syllabus';
$adminBreadcrumbs = [['label' => 'Nursing']];

$catalog = nd_nursing_course_catalog();
$nursingDocs = array_map(static fn(array $r): array => nd_enrich_syllabus_record($r), nd_syllabus_records('Nursing', false));

$editId = trim((string) ($_GET['edit'] ?? ''));
$editDoc = $editId !== '' ? nd_syllabus_find($editId) : null;
if ($editDoc && ($editDoc['department'] ?? '') !== 'Nursing') {
    $editDoc = null;
}

$formModeDefaultDept = '';
$returnPage = 'nursing-syllabus.php';

$allPeriodsFilter = [];
foreach ($catalog as $cMeta) {
    foreach (($cMeta['periods'] ?? []) as $pk => $pv) {
        $allPeriodsFilter[$pk] = $pv;
    }
}
foreach ($nursingDocs as $d) {
    $yr = trim((string) ($d['year_semester'] ?? ''));
    if ($yr !== '' && !isset($allPeriodsFilter[$yr])) {
        $allPeriodsFilter[$yr] = $yr;
    }
}
$allSessionsFilter = nd_all_filter_academic_years();

include __DIR__ . '/includes/header.php';
?>

<!-- Clean Nursing Header -->
<section class="adm-min-hero">
  <div class="adm-min-hero__info">
    <h2 class="adm-min-hero__title"><?= $editDoc ? 'Edit Nursing Syllabus' : 'Nursing Syllabus Management' ?></h2>
    <p class="adm-min-hero__sub">Manage ANM, GNM, P.B.B.Sc., B.Sc., and M.Sc. Nursing curriculum documents (GNC &amp; MKBU).</p>
  </div>
  <div class="adm-min-hero__actions">
    <a href="#nd-intelligent-syllabus-form" class="adm-btn adm-btn--primary adm-btn--sm">
      <?= nd_admin_svg_icon('plus') ?><span>Upload Syllabus</span>
    </a>
    <a href="<?= esc(page_url('nursing.php')) ?>" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn--ghost adm-btn--sm">
      View Website &nearr;
    </a>
  </div>
</section>

<!-- 5 Medical-Teal Programme Bento Cards (Dynamic Counts) -->
<section class="adm-nursing-prog-grid" aria-label="Nursing Programmes">
  <?php foreach ($catalog as $cSlug => $cMeta):
    $cCount = count(array_filter($nursingDocs, static fn(array $d): bool => strtolower((string) ($d['course_id'] ?? $d['course'] ?? '')) === strtolower((string) $cSlug)));
  ?>
    <article class="adm-nursing-prog-card">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
        <span class="adm-badge <?= (($cMeta['authority_type'] ?? '') === 'Nursing Council') ? 'adm-badge--council' : 'adm-badge--university' ?>">
          <?= esc((string) ($cMeta['authority_short'] ?? 'GNC')) ?>
        </span>
        <span class="adm-badge"><?= $cCount ?> PDF<?= $cCount === 1 ? '' : 's' ?></span>
      </div>
      <h3><?= esc((string) ($cMeta['label'] ?? $cSlug)) ?></h3>
      <p><?= esc((string) ($cMeta['duration_label'] ?? ($cMeta['duration'] ?? ''))) ?> &middot; <?= esc((string) ($cMeta['academic_structure'] ?? 'Year-wise')) ?></p>
      <div style="margin-top:auto;padding-top:6px;">
        <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-select-nursing-course="<?= esc((string) $cSlug) ?>" style="width:100%;">Select &amp; Upload</button>
      </div>
    </article>
  <?php endforeach; ?>
</section>

<?php
include __DIR__ . '/includes/syllabus-form.php';
?>

<section class="adm-card adm-min-panel">
  <div class="adm-card__head">
    <div>
      <h2>Nursing Syllabus Repository (<?= count($nursingDocs) ?>)</h2>
      <p class="adm-min-sub">ANM, GNM, P.B.B.Sc., B.Sc., and M.Sc. Nursing documents</p>
    </div>
  </div>

  <div class="adm-toolbar" data-filter-table="#nursing-syl-table">
    <div class="adm-input-box">
      <input type="search" placeholder="Search title, course, session..." data-filter-key="q" aria-label="Search nursing syllabi">
    </div>
    <div class="adm-input-box" style="max-width:190px;">
      <select data-filter-key="course" aria-label="Filter by Nursing course">
        <option value="all">All Courses</option>
        <?php foreach ($catalog as $slug => $meta): ?>
          <option value="<?= esc($slug) ?>"><?= esc($meta['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:185px;">
      <select data-filter-key="authority" aria-label="Filter by University or Council">
        <option value="all">All Authorities</option>
        <option value="gnc">GNC (Council)</option>
        <option value="mkbu">MKBU (University)</option>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:170px;">
      <select data-filter-key="period" aria-label="Filter by Academic Year">
        <option value="all">All Academic Years</option>
        <?php foreach ($allPeriodsFilter as $pk => $pv): ?>
          <option value="<?= esc(strtolower((string) $pk)) ?>"><?= esc($pv) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:175px;">
      <select data-filter-key="session" aria-label="Filter by Academic Year">
        <option value="all">All Academic Years</option>
        <?php foreach ($allSessionsFilter as $sess): ?>
          <option value="<?= esc(strtolower($sess)) ?>"><?= esc($sess) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:155px;">
      <select data-filter-key="status" aria-label="Filter by status">
        <option value="all">All Status</option>
        <option value="published">Published</option>
        <option value="draft">Draft</option>
      </select>
    </div>
  </div>

  <?php if (empty($nursingDocs)): ?>
    <div class="adm-empty">No Nursing syllabus documents uploaded yet. Select Department &amp; Course above to upload a syllabus PDF for ANM, GNM, P.B.B.Sc., B.Sc., or M.Sc. Nursing.</div>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table" id="nursing-syl-table" data-paginate="10" data-sortable>
        <thead>
          <tr>
            <th>#</th>
            <th>Course &amp; Dept</th>
            <th>University / Council</th>
            <th>Duration</th>
            <th>Academic Year</th>
            <th>Session</th>
            <th>Syllabus Title &amp; PDF</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $sn = 0; foreach ($nursingDocs as $doc): $sn++;
            $cId = (string) ($doc['course_id'] ?? $doc['course'] ?? '');
            $cLabel = (string) ($doc['course_display'] ?? $catalog[$cId]['label'] ?? $cId);
            $authShort = (string) ($doc['authority_short'] ?? 'N/A');
            $authFull = (string) ($doc['authority_full'] ?? '');
            $isCouncil = ($doc['authority_type'] ?? '') === 'Nursing Council';
          ?>
            <tr
              data-row
              data-course="<?= esc(strtolower($cId)) ?>"
              data-authority="<?= esc(strtolower($authShort)) ?>"
              data-period="<?= esc(strtolower((string) ($doc['year_semester'] ?? ''))) ?>"
              data-session="<?= esc(strtolower((string) ($doc['academic_year'] ?? ''))) ?>"
              data-status="<?= esc(strtolower((string) ($doc['status'] ?? 'draft'))) ?>"
              data-search="<?= esc(strtolower(($doc['syllabus_title'] ?? '') . ' ' . $cLabel . ' ' . $authShort . ' ' . $authFull . ' ' . ($doc['year_semester'] ?? '') . ' ' . ($doc['specialization'] ?? '') . ' ' . ($doc['academic_year'] ?? '') . ' ' . ($doc['original_filename'] ?? ''))) ?>"
            >
              <td><strong><?= $sn ?></strong></td>
              <td>
                <span class="adm-badge adm-badge--gold"><?= esc($cLabel) ?></span><br>
                <small style="color:var(--adm-muted);"><?= esc($doc['department'] ?? 'Nursing') ?></small>
              </td>
              <td>
                <span class="adm-badge <?= $isCouncil ? 'adm-badge--council' : 'adm-badge--university' ?>" title="<?= esc($authFull) ?>">
                  <?= esc($authShort) ?>
                </span>
                <?php if ($authFull !== ''): ?>
                  <br><small style="color:var(--adm-muted);"><?= esc($authFull) ?></small>
                <?php endif; ?>
              </td>
              <td><?= esc($doc['duration'] ?? '—') ?></td>
              <td>
                <strong><?= esc($doc['period_label'] ?? $doc['year_semester'] ?? '') ?></strong>
                <?php if (!empty($doc['specialization'])): ?>
                  <br><small style="color:var(--adm-royal);"><?= esc($doc['specialization']) ?></small>
                <?php endif; ?>
              </td>
              <td><?= esc($doc['academic_year'] ?? '') ?></td>
              <td>
                <strong><?= esc($doc['syllabus_title'] ?? '') ?></strong>
                <?php if (!empty($doc['description'])): ?>
                  <br><small style="color:var(--adm-muted);"><?= esc($doc['description']) ?></small>
                <?php endif; ?>
                <br><small style="color:var(--adm-muted);"><?= esc($doc['original_filename'] ?? '') ?> (<?= esc($doc['file_size_label'] ?? '') ?>)</small>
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
                  <a href="<?= esc(nd_admin_url('nursing-syllabus.php?edit=' . rawurlencode((string) $doc['id']))) ?>" class="adm-btn adm-btn--navy adm-btn--xs">Edit</a>
                  <form method="post" action="<?= esc(nd_admin_url('actions/syllabus-actions.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_publish">
                    <input type="hidden" name="return_to" value="nursing-syllabus.php">
                    <input type="hidden" name="id" value="<?= esc($doc['id']) ?>">
                    <button type="submit" class="adm-btn adm-btn--xs <?= ($doc['status'] ?? '') === 'published' ? 'adm-btn--ghost' : 'adm-btn--success' ?>">
                      <?= ($doc['status'] ?? '') === 'published' ? 'Unpublish' : 'Publish' ?>
                    </button>
                  </form>
                  <form id="del-nurs-<?= esc($doc['id']) ?>" method="post" action="<?= esc(nd_admin_url('actions/syllabus-actions.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="return_to" value="nursing-syllabus.php">
                    <input type="hidden" name="id" value="<?= esc($doc['id']) ?>">
                    <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" data-confirm-submit="del-nurs-<?= esc($doc['id']) ?>" data-confirm-text="Delete syllabus '<?= esc($doc['syllabus_title'] ?? '') ?>' permanently?">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p id="nursing-syl-table-empty" class="adm-empty" hidden>No matching Nursing syllabus documents found.</p>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
