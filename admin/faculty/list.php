<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$adminAuth = nd_require_admin();

$deptFilter = trim((string) ($_GET['dept'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$desigFilter = trim((string) ($_GET['designation'] ?? ''));
$activeRaw = (string) ($_GET['active'] ?? '');
$activeFilter = $activeRaw === '1' ? true : ($activeRaw === '0' ? false : null);
$searchQ = trim((string) ($_GET['q'] ?? ''));
$sortKey = trim((string) ($_GET['sort'] ?? 'order_asc'));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$adminPageId = 'faculty-list';
if (strcasecmp($deptFilter, 'BCA') === 0) {
    $adminPageId = 'faculty-bca';
} elseif (strcasecmp($deptFilter, 'Nursing') === 0) {
    $adminPageId = 'faculty-nursing';
} elseif ($activeRaw === '0') {
    $adminPageId = 'faculty-inactive';
}

$adminTitle = $deptFilter !== '' ? ($deptFilter . ' Faculty') : ($activeRaw === '0' ? 'Inactive Faculty' : 'View Faculty');
$adminBreadcrumbs = [
    ['label' => 'Faculty', 'href' => nd_admin_url('faculty/list.php')],
    ['label' => $adminTitle],
];
$facStats = function_exists('nd_faculty_stats') ? nd_faculty_stats() : ['total' => 0, 'bca' => 0, 'nursing' => 0, 'draft' => 0, 'trashed' => 0];

$allRows = nd_faculty_all([
    'dept' => $deptFilter,
    'status' => $statusFilter,
    'designation' => $desigFilter,
    'active' => $activeFilter,
    'search' => $searchQ,
    'sort' => $sortKey,
    'deleted' => 'exclude',
]);
$total = count($allRows);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$rows = array_slice($allRows, ($page - 1) * $perPage, $perPage);

$selfUrl = nd_admin_url('faculty/list.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
$csvUrl = nd_admin_url('actions/faculty-status.php?export=csv&dept=' . rawurlencode($deptFilter) . '&status=' . rawurlencode($statusFilter) . '&q=' . rawurlencode($searchQ));

include dirname(__DIR__) . '/includes/header.php';
?>

<section class="adm-card">
  <div class="adm-card__head">
    <div>
      <h2><?= esc($adminTitle) ?> (<?= $total ?>)</h2>
      <p style="margin:0.2rem 0 0;font-size:0.82rem;color:var(--adm-text-muted);">Search, filter, publish, reorder, export CSV, or manage bulk actions.</p>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
      <?php if (nd_admin_can('manage_faculty')): ?>
        <a href="<?= esc(nd_admin_url('faculty/create.php')) ?>" class="adm-btn adm-btn--primary adm-btn--sm">+ Add Faculty</a>
      <?php endif; ?>
      <a href="<?= esc($csvUrl) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Export CSV</a>
      <button type="button" onclick="window.print()" class="adm-btn adm-btn--ghost adm-btn--sm">Print List</button>
    </div>
  </div>

  <!-- Compact Quick-Filter Pills -->
  <div class="fac-quick-pills" role="navigation" aria-label="Faculty Quick Filters">
    <a href="<?= esc(nd_admin_url('faculty/list.php')) ?>" class="fac-quick-pill <?= ($deptFilter === '' && $activeRaw === '' && $statusFilter === '') ? 'is-active' : '' ?>">All <span><?= (int) ($facStats['total'] ?? 0) ?></span></a>
    <a href="<?= esc(nd_admin_url('faculty/list.php?dept=BCA')) ?>" class="fac-quick-pill <?= strcasecmp($deptFilter, 'BCA') === 0 ? 'is-active' : '' ?>">B.C.A. <span><?= (int) ($facStats['bca'] ?? 0) ?></span></a>
    <a href="<?= esc(nd_admin_url('faculty/list.php?dept=Nursing')) ?>" class="fac-quick-pill <?= strcasecmp($deptFilter, 'Nursing') === 0 ? 'is-active' : '' ?>">Nursing <span><?= (int) ($facStats['nursing'] ?? 0) ?></span></a>
    <a href="<?= esc(nd_admin_url('faculty/drafts.php')) ?>" class="fac-quick-pill">Drafts <span><?= (int) ($facStats['draft'] ?? 0) ?></span></a>
    <a href="<?= esc(nd_admin_url('faculty/recycle-bin.php')) ?>" class="fac-quick-pill">Recycle Bin <span><?= (int) ($facStats['trashed'] ?? 0) ?></span></a>
  </div>

  <!-- Filter & Search Bar -->
  <form method="get" style="display:grid;grid-template-columns:minmax(180px,1.6fr) repeat(4,minmax(120px,1fr)) auto;gap:0.55rem;margin-bottom:1rem;align-items:center;">
    <div class="adm-input-box"><input type="search" name="q" value="<?= esc($searchQ) ?>" placeholder="Search name, ID, skill, subject..."></div>
    <div class="adm-input-box">
      <select name="dept">
        <option value="">All Departments</option>
        <option value="BCA" <?= strcasecmp($deptFilter, 'BCA') === 0 ? 'selected' : '' ?>>B.C.A.</option>
        <option value="Nursing" <?= strcasecmp($deptFilter, 'Nursing') === 0 ? 'selected' : '' ?>>Nursing</option>
      </select>
    </div>
    <div class="adm-input-box">
      <select name="status">
        <option value="">All Status</option>
        <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Published</option>
        <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
      </select>
    </div>
    <div class="adm-input-box">
      <select name="designation">
        <option value="">All Designations</option>
        <?php foreach (nd_faculty_designations() as $d): ?>
          <option value="<?= esc($d) ?>" <?= $desigFilter === $d ? 'selected' : '' ?>><?= esc($d) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box">
      <select name="sort">
        <option value="order_asc" <?= $sortKey === 'order_asc' ? 'selected' : '' ?>>Display Order</option>
        <option value="name_asc" <?= $sortKey === 'name_asc' ? 'selected' : '' ?>>Name (A–Z)</option>
        <option value="newest" <?= $sortKey === 'newest' ? 'selected' : '' ?>>Newest First</option>
        <option value="updated" <?= $sortKey === 'updated' ? 'selected' : '' ?>>Recently Updated</option>
        <option value="code_asc" <?= $sortKey === 'code_asc' ? 'selected' : '' ?>>Faculty ID</option>
      </select>
    </div>
    <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Filter</button>
  </form>

  <?php if (empty($rows)): ?>
    <p style="color:var(--adm-text-muted);font-size:0.9rem;margin:1rem 0;">No faculty profiles match your filters.</p>
  <?php else: ?>
    <form method="post" action="<?= esc(nd_admin_url('actions/faculty-status.php')) ?>" id="fac-bulk-form">
      <?= nd_admin_csrf_field() ?>
      <input type="hidden" name="redirect" value="<?= esc($selfUrl) ?>">

      <?php if (nd_admin_can('manage_faculty')): ?>
        <div style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;margin-bottom:0.75rem;">
          <select name="bulk_action" style="padding:0.4rem 0.7rem;border-radius:8px;border:1px solid var(--adm-border);font-size:0.82rem;">
            <option value="">Bulk Action...</option>
            <option value="publish">Publish Selected</option>
            <option value="unpublish">Move to Draft</option>
            <option value="activate">Set Active</option>
            <option value="deactivate">Set Inactive</option>
            <option value="delete">Move to Recycle Bin</option>
          </select>
          <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm">Apply</button>
        </div>
      <?php endif; ?>

      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th><input type="checkbox" id="fac-check-all" aria-label="Select all"></th>
              <th>Photo</th>
              <th>Faculty ID</th>
              <th>Name &amp; Designation</th>
              <th>Dept</th>
              <th>Qualification</th>
              <th>Experience</th>
              <th>Status</th>
              <th>Order</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <?php
                $pUrl = (is_array($r['photo'] ?? null) && !empty($r['photo']['stored_filename']))
                    ? nd_faculty_media_url((string) $r['id'], (string) $r['photo']['stored_filename'])
                    : '';
                $isPub = ($r['publication_status'] ?? '') === 'published';
                $isAct = !empty($r['is_active']);
              ?>
              <tr>
                <td><input type="checkbox" name="selected_ids[]" value="<?= esc($r['id']) ?>" class="fac-row-chk"></td>
                <td>
                  <?php if ($pUrl !== ''): ?>
                    <img src="<?= esc($pUrl) ?>" alt="" class="fac-avatar-sm">
                  <?php else: ?>
                    <span class="fac-avatar-initials"><?= esc(nd_faculty_initials((string) ($r['display_name'] ?? ''))) ?></span>
                  <?php endif; ?>
                </td>
                <td style="font-family:monospace;font-size:0.78rem;white-space:nowrap;"><?= esc($r['faculty_code'] ?? '') ?></td>
                <td>
                  <strong><?= esc($r['display_name'] ?? '') ?></strong>
                  <div style="font-size:0.76rem;color:var(--adm-text-muted);"><?= esc($r['designation'] ?? '') ?></div>
                </td>
                <td><span class="adm-badge"><?= esc($r['department'] ?? '') ?></span></td>
                <td style="font-size:0.82rem;"><?= esc($r['qualification_summary'] ?? '—') ?></td>
                <td style="font-size:0.82rem;white-space:nowrap;"><?= esc($r['experience_summary'] ?? '—') ?></td>
                <td>
                  <span class="adm-badge <?= $isPub ? 'adm-badge--success' : 'adm-badge--warning' ?>"><?= $isPub ? 'Published' : 'Draft' ?></span>
                  <?php if (!$isAct): ?><span class="adm-badge" style="margin-left:3px;">Inactive</span><?php endif; ?>
                </td>
                <td style="text-align:center;"><?= (int) ($r['display_order'] ?? 100) ?></td>
                <td>
                  <div style="display:flex;gap:0.3rem;flex-wrap:wrap;">
                    <a href="<?= esc(nd_admin_url('faculty/view.php?id=' . rawurlencode((string) $r['id']))) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">View</a>
                    <a href="<?= esc(nd_admin_url('faculty/preview.php?id=' . rawurlencode((string) $r['id']))) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Preview</a>
                    <?php if (nd_admin_can('manage_faculty', (string) ($r['department'] ?? ''))): ?>
                      <a href="<?= esc(nd_admin_url('faculty/edit.php?id=' . rawurlencode((string) $r['id']))) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Edit</a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </form>

    <?php if ($totalPages > 1): ?>
      <div style="display:flex;gap:0.4rem;justify-content:flex-end;margin-top:1rem;">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <a href="<?= esc(nd_admin_url('faculty/list.php?' . http_build_query(array_merge($_GET, ['page' => $p])))) ?>" class="adm-btn <?= $p === $page ? 'adm-btn--primary' : 'adm-btn--ghost' ?> adm-btn--xs"><?= $p ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<script>
var chkAll = document.getElementById('fac-check-all');
if (chkAll) {
  chkAll.addEventListener('change', function () {
    document.querySelectorAll('.fac-row-chk').forEach(function (c) { c.checked = chkAll.checked; });
  });
}
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
