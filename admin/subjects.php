<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'subjects';
$adminTitle = 'Subjects Catalog';
$adminBreadcrumbs = [['label' => 'Subjects']];

$q = trim((string) ($_GET['q'] ?? ''));
$deptFilter = strtoupper(trim((string) ($_GET['dept'] ?? 'ALL')));
$allSyllabi = array_map(static fn(array $r): array => nd_enrich_syllabus_record($r), nd_syllabus_records());

$filtered = array_values(array_filter($allSyllabi, static function (array $r) use ($q, $deptFilter): bool {
    if ($deptFilter !== 'ALL' && strtoupper((string) ($r['department'] ?? '')) !== $deptFilter) {
        return false;
    }
    if ($q !== '') {
        $hay = strtolower(implode(' ', [
            (string) ($r['subject_code'] ?? ''),
            (string) ($r['subject_name'] ?? ''),
            (string) ($r['syllabus_title'] ?? ''),
            (string) ($r['course'] ?? ''),
            (string) ($r['period_label'] ?? ''),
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
      <h2>Indexed Subjects (<?= count($filtered) ?>)</h2>
      <p class="adm-chart-sub">Subjects automatically extracted and linked from uploaded syllabus documents</p>
    </div>
    <form method="get" action="<?= esc(nd_admin_url('subjects.php')) ?>" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
      <select name="dept" class="nd-mini-select" onchange="this.form.submit()">
        <option value="ALL" <?= $deptFilter === 'ALL' ? 'selected' : '' ?>>All Wings</option>
        <option value="BCA" <?= $deptFilter === 'BCA' ? 'selected' : '' ?>>BCA</option>
        <option value="NURSING" <?= $deptFilter === 'NURSING' ? 'selected' : '' ?>>Nursing</option>
      </select>
      <input type="search" name="q" value="<?= esc($q) ?>" class="nd-mini-select" placeholder="Search code or subject...">
      <button type="submit" class="adm-btn adm-btn--gold adm-btn--xs">Filter</button>
      <?php if ($q !== '' || $deptFilter !== 'ALL'): ?>
        <a href="<?= esc(nd_admin_url('subjects.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <?php if (empty($filtered)): ?>
    <div class="adm-empty">
      <p style="margin:0 0 0.75rem;">No subjects match the current filter.</p>
      <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-btn adm-btn--gold adm-btn--sm">Upload Syllabus PDF</a>
    </div>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Subject Name</th>
            <th>Course &amp; Period</th>
            <th>Academic Year</th>
            <th>Credits / Marks</th>
            <th>Status</th>
            <th>PDF</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($filtered as $rec): ?>
            <tr>
              <td><strong><?= esc($rec['subject_code'] ?: '—') ?></strong></td>
              <td><?= esc($rec['subject_name'] ?: ($rec['syllabus_title'] ?? '')) ?></td>
              <td>
                <span class="adm-badge adm-badge--gold"><?= esc($rec['department'] ?? '') ?></span>
                <small style="margin-left:0.35rem;"><?= esc(($rec['course'] ?? '') . ' • ' . ($rec['period_label'] ?? '')) ?></small>
              </td>
              <td><?= esc($rec['academic_year'] ?? '') ?></td>
              <td>
                <?php
                  $cred = trim((string) ($rec['credits'] ?? ''));
                  $tot = trim((string) ($rec['total_marks'] ?? ''));
                  echo esc(($cred !== '' ? $cred . ' Cr' : '—') . ($tot !== '' ? ' • ' . $tot . ' M' : ''));
                ?>
              </td>
              <td>
                <span class="adm-badge <?= ($rec['status'] ?? '') === 'published' ? 'adm-badge--published' : 'adm-badge--draft' ?>">
                  <?= esc(ucfirst((string) ($rec['status'] ?? 'draft'))) ?>
                </span>
              </td>
              <td>
                <button
                  type="button"
                  class="adm-btn adm-btn--ghost adm-btn--xs"
                  data-preview-pdf="<?= esc(nd_syllabus_media_url((string) $rec['id'], 'preview')) ?>"
                  data-download-pdf="<?= esc(nd_syllabus_media_url((string) $rec['id'], 'download')) ?>"
                  data-preview-title="<?= esc($rec['syllabus_title'] ?? 'Syllabus PDF') ?>"
                >Preview</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
