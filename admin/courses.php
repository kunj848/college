<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'courses';
$adminTitle = 'Courses Catalog';
$adminBreadcrumbs = [['label' => 'Courses']];

$q = trim((string) ($_GET['q'] ?? ''));
$deptFilter = strtoupper(trim((string) ($_GET['dept'] ?? 'ALL')));
$allCourses = getDepartmentCourses(null);
$allSyllabi = nd_syllabus_records();

$countsByCourse = [];
foreach ($allSyllabi as $r) {
    $cid = strtolower((string) ($r['course_id'] ?? ''));
    $countsByCourse[$cid] = ($countsByCourse[$cid] ?? 0) + 1;
}

include __DIR__ . '/includes/header.php';
?>

<section class="adm-card glass-card">
  <div class="adm-card__head">
    <div>
      <h2>Registered Academic Programs (<?= count($allCourses) ?>)</h2>
      <p class="adm-chart-sub">Deterministic University / Nursing Council authority &amp; duration mapping</p>
    </div>
    <form method="get" action="<?= esc(nd_admin_url('courses.php')) ?>" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
      <select name="dept" class="nd-mini-select" aria-label="Filter by department" onchange="this.form.submit()">
        <option value="ALL" <?= $deptFilter === 'ALL' ? 'selected' : '' ?>>All Departments</option>
        <option value="BCA" <?= $deptFilter === 'BCA' ? 'selected' : '' ?>>BCA</option>
        <option value="NURSING" <?= $deptFilter === 'NURSING' ? 'selected' : '' ?>>Nursing</option>
      </select>
      <input type="search" name="q" value="<?= esc($q) ?>" class="nd-mini-select" placeholder="Search course or code...">
      <button type="submit" class="adm-btn adm-btn--gold adm-btn--xs">Filter</button>
      <?php if ($q !== '' || $deptFilter !== 'ALL'): ?>
        <a href="<?= esc(nd_admin_url('courses.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="adm-saas-grid">
    <?php foreach ($allCourses as $cid => $c):
      $cDept = (string) ($c['department'] ?? '');
      if ($deptFilter !== 'ALL' && strtoupper($cDept) !== $deptFilter) {
          continue;
      }
      if ($q !== '') {
          $hay = strtolower($cid . ' ' . ($c['display_name'] ?? '') . ' ' . ($c['course_name'] ?? '') . ' ' . ($c['authority_short'] ?? ''));
          if (strpos($hay, strtolower($q)) === false) {
              continue;
          }
      }
      $sylCount = $countsByCourse[strtolower((string) $cid)] ?? 0;
      $manageUrl = $cDept === 'BCA' ? nd_admin_url('bca-syllabus.php') : nd_admin_url('nursing-syllabus.php');
    ?>
      <article class="adm-card adm-saas-card glass-card" style="padding:1.15rem;">
        <div class="adm-saas-card__head">
          <div>
            <span class="adm-badge adm-badge--gold"><?= esc($cDept) ?></span>
            <span class="adm-badge adm-badge--published" style="margin-left:0.35rem;"><?= esc($c['authority_short'] ?? '') ?></span>
            <h3 style="margin-top:0.45rem;"><?= esc($c['display_name'] ?? $cid) ?></h3>
          </div>
          <strong style="font-size:1.35rem;color:var(--accent-gold);" title="Uploaded syllabus records"><?= (int) $sylCount ?></strong>
        </div>
        <div class="adm-meta-list">
          <div><strong>Full Title:</strong> <?= esc($c['course_name'] ?? '') ?></div>
          <div><strong>Governing Body:</strong> <?= esc($c['authority_full'] ?? '') ?></div>
          <div><strong>Duration:</strong> <?= esc($c['duration_label'] ?? '') ?> (<?= esc($c['academic_structure'] ?? '') ?>)</div>
          <div><strong>Periods:</strong> <?= count($c['periods'] ?? []) ?> <?= $cDept === 'BCA' ? 'Semesters' : 'Academic Years' ?></div>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:auto;padding-top:0.45rem;">
          <a href="<?= esc($manageUrl) ?>" class="adm-btn adm-btn--navy adm-btn--xs">Open Manager</a>
          <a href="<?= esc(nd_admin_url('syllabus.php?q=' . rawurlencode((string) ($c['display_name'] ?? '')))) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">View Syllabi</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
