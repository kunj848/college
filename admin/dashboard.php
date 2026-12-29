<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'dashboard';
$adminTitle = 'Dashboard';
$adminBreadcrumbs = [['label' => 'Dashboard']];

$currentAcademicSession = nd_current_academic_session();
$dynamicYearsList = nd_dynamic_academic_years();

$filterDept = strtolower(trim((string) ($_GET['dept'] ?? 'all')));
if (!in_array($filterDept, ['all', 'bca', 'nursing'], true)) {
    $filterDept = 'all';
}
$filterAy = trim((string) ($_GET['ay'] ?? 'all'));
if ($filterAy !== 'all' && !isset($dynamicYearsList[$filterAy])) {
    $filterAy = 'all';
}

$allSyllabi = array_map(static fn(array $r): array => nd_enrich_syllabus_record($r), nd_syllabus_records());
$allActivities = nd_activity_records();

$filterMatchesDept = static function (array $rec, string $dept): bool {
    if ($dept === 'all') {
        return true;
    }
    return strtolower((string) ($rec['department'] ?? '')) === $dept;
};
$filterMatchesAy = static function (array $rec, string $ay): bool {
    if ($ay === 'all') {
        return true;
    }
    return trim((string) ($rec['academic_year'] ?? '')) === $ay;
};

$filteredSyllabi = array_values(array_filter($allSyllabi, static fn(array $r): bool => $filterMatchesDept($r, $filterDept) && $filterMatchesAy($r, $filterAy)));
$filteredActivities = array_values(array_filter($allActivities, static fn(array $a): bool => ($filterDept === 'all' || strtolower((string) ($a['department'] ?? '')) === $filterDept || strtolower((string) ($a['department'] ?? '')) === 'college-wide') && $filterMatchesAy($a, $filterAy)));

$publishedCount = count(array_filter($filteredSyllabi, static fn(array $r): bool => ($r['status'] ?? 'draft') === 'published'));
$draftCount = max(0, count($filteredSyllabi) - $publishedCount);
$bcaSylCount = count(array_filter($filteredSyllabi, static fn(array $r): bool => strtolower((string) ($r['department'] ?? '')) === 'bca'));
$nursingSylCount = count(array_filter($filteredSyllabi, static fn(array $r): bool => strtolower((string) ($r['department'] ?? '')) === 'nursing'));

$activityPhotoCount = 0;
foreach ($filteredActivities as $act) {
    $imgs = is_array($act['images'] ?? null) ? $act['images'] : [];
    $activityPhotoCount += count($imgs);
}

$recentDocs = array_slice($filteredSyllabi, 0, 6);

// Time-based greeting in Asia/Kolkata
$kolkataTz = new DateTimeZone('Asia/Kolkata');
$nowLocal = new DateTimeImmutable('now', $kolkataTz);
$hour = (int) $nowLocal->format('G');
$greetingWord = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$todayLabel = $nowLocal->format('D, d M Y');

$dashSylPayload = array_map(static function (array $r): array {
    $deptLower = strtolower((string) ($r['department'] ?? ''));
    $editPage = ($deptLower === 'nursing') ? 'nursing-syllabus.php' : 'bca-syllabus.php';
    return [
        'id' => (string) ($r['id'] ?? ''),
        'department' => $deptLower,
        'course_id' => strtolower((string) ($r['course_id'] ?? '')),
        'academic_year' => trim((string) ($r['academic_year'] ?? '')),
        'status' => (string) ($r['status'] ?? 'draft'),
        'title' => (string) ($r['syllabus_title'] ?? ''),
        'course' => (string) ($r['course'] ?? ''),
        'period_label' => (string) ($r['period_label'] ?? ''),
        'original_filename' => (string) ($r['original_filename'] ?? ''),
        'file_size_label' => (string) ($r['file_size_label'] ?? ''),
        'preview_url' => nd_syllabus_media_url((string) ($r['id'] ?? ''), 'preview'),
        'download_url' => nd_syllabus_media_url((string) ($r['id'] ?? ''), 'download'),
        'edit_url' => nd_admin_url($editPage . '?edit=' . rawurlencode((string) ($r['id'] ?? ''))),
    ];
}, $allSyllabi);

$dashActPayload = array_map(static function (array $a): array {
    return [
        'id' => (string) ($a['id'] ?? ''),
        'department' => strtolower((string) ($a['department'] ?? '')),
        'academic_year' => trim((string) ($a['academic_year'] ?? '')),
        'photo_count' => is_array($a['images'] ?? null) ? count($a['images']) : 0,
    ];
}, $allActivities);

include __DIR__ . '/includes/header.php';
?>

<!-- 1. Clean Greeting Bar -->
<section class="adm-min-hero" aria-label="Greeting and quick actions">
  <div class="adm-min-hero__info">
    <h2 class="adm-min-hero__title"><?= esc($greetingWord) ?>, <?= esc($adminAuth['display_name'] ?? ($adminAuth['username'] ?? 'Admin')) ?></h2>
    <p class="adm-min-hero__sub">
      <?= esc($todayLabel) ?> &middot; <?= esc($adminAuth['role'] ?? 'Super Administrator') ?> &middot; AY <?= esc($currentAcademicSession) ?>
    </p>
  </div>
  <div class="adm-min-hero__actions">
    <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-btn adm-btn--gold adm-btn--sm">
      <?= nd_admin_svg_icon('plus') ?><span>Upload BCA</span>
    </a>
    <a href="<?= esc(nd_admin_url('nursing-syllabus.php')) ?>" class="adm-btn adm-btn--navy adm-btn--sm">
      <?= nd_admin_svg_icon('plus') ?><span>Upload Nursing</span>
    </a>
    <a href="<?= esc(nd_admin_url('activities.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Activities</a>
  </div>
</section>

<!-- 2. Four Minimal Metric Cards -->
<section class="adm-min-stats" aria-label="Summary metrics">
  <a href="<?= esc(nd_admin_url('documents.php')) ?>" class="adm-min-stat">
    <div class="adm-min-stat__top">
      <span class="adm-min-stat__label">Published Syllabi</span>
      <span class="adm-min-stat__icon is-gold" aria-hidden="true"><?= nd_admin_svg_icon('file') ?></span>
    </div>
    <strong class="adm-min-stat__val" id="dash-cnt-published" data-counter-target="<?= (int) $publishedCount ?>"><?= (int) $publishedCount ?></strong>
  </a>

  <a href="<?= esc(nd_admin_url('bca-repository.php')) ?>" class="adm-min-stat">
    <div class="adm-min-stat__top">
      <span class="adm-min-stat__label">BCA Syllabi</span>
      <span class="adm-min-stat__icon is-blue" aria-hidden="true"><?= nd_admin_svg_icon('code') ?></span>
    </div>
    <strong class="adm-min-stat__val" id="dash-cnt-bca" data-counter-target="<?= (int) $bcaSylCount ?>"><?= (int) $bcaSylCount ?></strong>
  </a>

  <a href="<?= esc(nd_admin_url('nursing-syllabus.php')) ?>" class="adm-min-stat">
    <div class="adm-min-stat__top">
      <span class="adm-min-stat__label">Nursing Syllabi</span>
      <span class="adm-min-stat__icon is-green" aria-hidden="true"><?= nd_admin_svg_icon('heart') ?></span>
    </div>
    <strong class="adm-min-stat__val" id="dash-cnt-nursing" data-counter-target="<?= (int) $nursingSylCount ?>"><?= (int) $nursingSylCount ?></strong>
  </a>

  <a href="<?= esc(nd_admin_url('activities.php')) ?>" class="adm-min-stat">
    <div class="adm-min-stat__top">
      <span class="adm-min-stat__label">Activity Photos</span>
      <span class="adm-min-stat__icon is-slate" aria-hidden="true"><?= nd_admin_svg_icon('image') ?></span>
    </div>
    <strong class="adm-min-stat__val" id="dash-cnt-photos" data-counter-target="<?= (int) $activityPhotoCount ?>"><?= (int) $activityPhotoCount ?></strong>
  </a>
</section>

<!-- 3. Clean 2-Column Main Workspace (Recent Documents + Course Coverage) -->
<section class="adm-min-dash-grid" aria-label="Recent documents and course coverage">
  <article class="adm-card adm-min-panel">
    <div class="adm-card__head">
      <div>
        <h2>Recent Syllabus Documents</h2>
        <p class="adm-min-sub">Latest uploaded BCA &amp; Nursing PDFs</p>
      </div>
      <a href="<?= esc(nd_admin_url('documents.php')) ?>" class="adm-head-link">View all &rarr;</a>
    </div>

    <div id="dash-recent-docs-wrap">
      <?php if (empty($recentDocs)): ?>
        <div class="adm-empty">
          <p style="margin:0 0 0.85rem;">No syllabus documents uploaded for this filter yet.</p>
          <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-btn adm-btn--navy adm-btn--sm">Upload First Syllabus</a>
        </div>
      <?php else: ?>
        <div class="adm-table-wrap">
          <table class="adm-table adm-min-table">
            <thead>
              <tr>
                <th>Document</th>
                <th>Department</th>
                <th>Year</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentDocs as $doc):
                $docDeptLower = strtolower((string) ($doc['department'] ?? ''));
                $docEditUrl = nd_admin_url(($docDeptLower === 'nursing' ? 'nursing-syllabus.php' : 'bca-syllabus.php') . '?edit=' . rawurlencode((string) $doc['id']));
              ?>
                <tr>
                  <td>
                    <strong class="adm-min-doc-title"><?= esc($doc['syllabus_title'] ?? '') ?></strong>
                    <small class="adm-min-doc-meta"><?= esc(($doc['course'] ?? '') . ' • ' . ($doc['period_label'] ?? '')) ?></small>
                  </td>
                  <td><span class="adm-badge adm-badge--dept"><?= esc($doc['department'] ?? '') ?></span></td>
                  <td><span class="adm-min-muted"><?= esc($doc['academic_year'] ?? '') ?></span></td>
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
                        data-preview-title="<?= esc($doc['syllabus_title'] ?? 'Syllabus Preview') ?>"
                      >Preview</button>
                      <a href="<?= esc($docEditUrl) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Edit</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </article>

  <article class="adm-card adm-min-panel">
    <div class="adm-card__head">
      <div>
        <h2>Course Coverage</h2>
        <p class="adm-min-sub">Syllabus count by program</p>
      </div>
    </div>

    <div class="adm-chart-box adm-min-chart-box">
      <canvas id="chart-course-mix" aria-label="Syllabus count by course"></canvas>
    </div>

    <div class="adm-min-summary-row">
      <span class="adm-min-summary-pill">
        <i class="adm-dot adm-dot--green"></i>
        <span id="dash-sum-pub"><?= (int) $publishedCount ?> Published</span>
      </span>
      <span class="adm-min-summary-pill">
        <i class="adm-dot adm-dot--amber"></i>
        <span id="dash-sum-draft"><?= (int) $draftCount ?> Draft</span>
      </span>
    </div>

    <?php if (nd_admin_can('view_reports')): ?>
      <div class="adm-min-panel__foot">
        <a href="<?= esc(nd_admin_url('reports.php')) ?>" class="adm-head-link">View Full Report &rarr;</a>
      </div>
    <?php endif; ?>
  </article>
</section>

<script id="nd-dash-data" type="application/json"><?= json_encode([
    'syllabi' => $dashSylPayload,
    'activities' => $dashActPayload,
    'bcaUrl' => nd_admin_url('bca-syllabus.php'),
    'nursingUrl' => nd_admin_url('nursing-syllabus.php'),
    'documentsUrl' => nd_admin_url('documents.php'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var dataEl = document.getElementById('nd-dash-data');
    if (!dataEl || typeof Chart === 'undefined') return;
    var payload = JSON.parse(dataEl.textContent || '{}');
    var allSyl = payload.syllabi || [];
    var activeDept = 'all';
    var activeBtn = document.querySelector('[data-dash-dept].is-active');
    if (activeBtn) activeDept = activeBtn.getAttribute('data-dash-dept') || 'all';
    var topbarAy = document.getElementById('adm-topbar-ay');
    var activeAy = topbarAy ? topbarAy.value : 'all';
    var canvas = document.getElementById('chart-course-mix');
    var chartInstance = null;

    function getThemeColors() {
      var dark = document.documentElement.getAttribute('data-adm-theme') === 'dark';
      return {
        text: dark ? '#CBD5E1' : '#475569',
        grid: dark ? 'rgba(148,163,184,0.12)' : 'rgba(15,23,42,0.06)',
        bar: dark ? '#D8B56A' : '#183F72',
        barHover: '#C89D46'
      };
    }

    function renderCourseChart() {
      if (!canvas) return;
      var syl = allSyl.filter(function (r) {
        return (activeDept === 'all' || r.department === activeDept) && (activeAy === 'all' || r.academic_year === activeAy);
      });
      var keys = ['bca', 'anm', 'gnm', 'pb-bsc-nursing', 'bsc-nursing', 'msc-nursing'];
      var labels = ['BCA', 'ANM', 'GNM', 'P.B.B.Sc.', 'B.Sc.', 'M.Sc.'];
      var counts = keys.map(function (k) {
        return syl.filter(function (r) { return r.course_id === k; }).length;
      });
      var tc = getThemeColors();
      if (chartInstance) chartInstance.destroy();
      chartInstance = new Chart(canvas, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [{
            label: 'Syllabi',
            data: counts,
            backgroundColor: tc.bar,
            hoverBackgroundColor: tc.barHover,
            borderRadius: 6,
            maxBarThickness: 34
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            x: { ticks: { color: tc.text, font: { size: 11, weight: '600' } }, grid: { display: false } },
            y: { beginAtZero: true, ticks: { precision: 0, color: tc.text, font: { size: 11 } }, grid: { color: tc.grid } }
          }
        }
      });
    }

    renderCourseChart();
    document.querySelectorAll('[data-dash-dept]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeDept = btn.getAttribute('data-dash-dept') || 'all';
        renderCourseChart();
      });
    });
    if (topbarAy) {
      topbarAy.addEventListener('change', function () {
        activeAy = topbarAy.value || 'all';
        renderCourseChart();
      });
    }
    window.addEventListener('nd:themechange', renderCourseChart);
  });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
