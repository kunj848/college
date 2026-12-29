<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();
nd_require_permission('view_reports', null, false, 'dashboard.php');

$exportType = strtolower(trim((string) ($_GET['export'] ?? '')));
$allSyllabi = array_map(static fn(array $r): array => nd_enrich_syllabus_record($r), nd_syllabus_records());
$allActs = nd_activity_records();

if ($exportType === 'syllabus' || $exportType === 'activities') {
    $filename = 'nakum-' . $exportType . '-report-' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'wb');
    if ($exportType === 'syllabus') {
        fputcsv($out, ['ID', 'Department', 'Course', 'Period', 'Academic Year', 'Subject Code', 'Title', 'Status', 'File Size', 'Uploaded At']);
        foreach ($allSyllabi as $r) {
            fputcsv($out, [
                $r['id'] ?? '',
                $r['department'] ?? '',
                $r['course'] ?? '',
                $r['period_label'] ?? '',
                $r['academic_year'] ?? '',
                $r['subject_code'] ?? '',
                $r['syllabus_title'] ?? '',
                $r['status'] ?? '',
                $r['file_size_label'] ?? '',
                $r['uploaded_at'] ?? '',
            ]);
        }
    } else {
        fputcsv($out, ['ID', 'Title', 'Department', 'Category', 'Event Date', 'Academic Year', 'Location', 'Images', 'Status']);
        foreach ($allActs as $a) {
            fputcsv($out, [
                $a['id'] ?? '',
                $a['title'] ?? '',
                $a['department'] ?? '',
                $a['category'] ?? '',
                $a['activity_date'] ?? '',
                $a['academic_year'] ?? '',
                $a['location'] ?? '',
                count(is_array($a['images'] ?? null) ? $a['images'] : []),
                $a['status'] ?? '',
            ]);
        }
    }
    fclose($out);
    exit;
}

$adminPageId = 'reports';
$adminTitle = 'Reports';
$adminBreadcrumbs = [['label' => 'Reports']];

$bcaCount = count(array_filter($allSyllabi, static fn(array $r): bool => strtoupper((string) ($r['department'] ?? '')) === 'BCA'));
$nursingCount = count(array_filter($allSyllabi, static fn(array $r): bool => strtoupper((string) ($r['department'] ?? '')) === 'NURSING'));
$pubCount = count(array_filter($allSyllabi, static fn(array $r): bool => ($r['status'] ?? '') === 'published'));
$draftCount = max(0, count($allSyllabi) - $pubCount);
$totalStorageBytes = nd_storage_dir_bytes(ND_UPLOADS_DIR) + nd_storage_dir_bytes(ND_STORAGE_DIR);

$courseRows = [
    ['id' => 'bca', 'label' => 'BCA', 'dept' => 'BCA', 'authority' => 'MKBU'],
    ['id' => 'anm', 'label' => 'ANM', 'dept' => 'Nursing', 'authority' => 'GNC'],
    ['id' => 'gnm', 'label' => 'GNM', 'dept' => 'Nursing', 'authority' => 'GNC'],
    ['id' => 'pb-bsc-nursing', 'label' => 'P.B.B.Sc. Nursing', 'dept' => 'Nursing', 'authority' => 'MKBU'],
    ['id' => 'bsc-nursing', 'label' => 'B.Sc. Nursing', 'dept' => 'Nursing', 'authority' => 'MKBU'],
    ['id' => 'msc-nursing', 'label' => 'M.Sc. Nursing', 'dept' => 'Nursing', 'authority' => 'MKBU'],
];

$breakdown = [];
foreach ($courseRows as $row) {
    $cid = $row['id'];
    $matches = array_filter($allSyllabi, static fn(array $r): bool => strtolower((string) ($r['course_id'] ?? '')) === $cid);
    $pub = count(array_filter($matches, static fn(array $r): bool => ($r['status'] ?? '') === 'published'));
    $tot = count($matches);
    $breakdown[] = [
        'label' => $row['label'],
        'dept' => $row['dept'],
        'authority' => $row['authority'],
        'published' => $pub,
        'draft' => max(0, $tot - $pub),
        'total' => $tot,
    ];
}

include __DIR__ . '/includes/header.php';
?>

<section class="adm-min-hero">
  <div class="adm-min-hero__info">
    <h2 class="adm-min-hero__title">Institutional Reports</h2>
    <p class="adm-min-hero__sub">Live syllabus, activity, and storage summary across all programs</p>
  </div>
  <div class="adm-min-hero__actions">
    <a href="<?= esc(nd_admin_url('reports.php?export=syllabus')) ?>" class="adm-btn adm-btn--gold adm-btn--sm">
      <?= nd_admin_svg_icon('download') ?><span>Export Syllabus CSV</span>
    </a>
    <a href="<?= esc(nd_admin_url('reports.php?export=activities')) ?>" class="adm-btn adm-btn--navy adm-btn--sm">
      <?= nd_admin_svg_icon('download') ?><span>Export Activities CSV</span>
    </a>
    <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm adm-no-print" onclick="window.print()">
      <?= nd_admin_svg_icon('printer') ?><span>Print</span>
    </button>
  </div>
</section>

<section class="adm-min-stats" aria-label="Report summary metrics">
  <div class="adm-min-stat">
    <div class="adm-min-stat__top">
      <span class="adm-min-stat__label">BCA Syllabi</span>
      <span class="adm-min-stat__icon is-blue" aria-hidden="true"><?= nd_admin_svg_icon('code') ?></span>
    </div>
    <strong class="adm-min-stat__val"><?= $bcaCount ?></strong>
  </div>
  <div class="adm-min-stat">
    <div class="adm-min-stat__top">
      <span class="adm-min-stat__label">Nursing Syllabi</span>
      <span class="adm-min-stat__icon is-green" aria-hidden="true"><?= nd_admin_svg_icon('heart') ?></span>
    </div>
    <strong class="adm-min-stat__val"><?= $nursingCount ?></strong>
  </div>
  <div class="adm-min-stat">
    <div class="adm-min-stat__top">
      <span class="adm-min-stat__label">Published / Draft</span>
      <span class="adm-min-stat__icon is-gold" aria-hidden="true"><?= nd_admin_svg_icon('file') ?></span>
    </div>
    <strong class="adm-min-stat__val"><?= $pubCount ?> / <?= $draftCount ?></strong>
  </div>
  <div class="adm-min-stat">
    <div class="adm-min-stat__top">
      <span class="adm-min-stat__label">Total Storage</span>
      <span class="adm-min-stat__icon is-slate" aria-hidden="true"><?= nd_admin_svg_icon('layers') ?></span>
    </div>
    <strong class="adm-min-stat__val"><?= esc(nd_format_bytes($totalStorageBytes)) ?></strong>
  </div>
</section>

<section class="adm-min-dash-grid">
  <article class="adm-card adm-min-panel">
    <div class="adm-card__head">
      <div>
        <h2>Course Breakdown</h2>
        <p class="adm-min-sub">Published and draft syllabus counts for all 6 programs</p>
      </div>
    </div>
    <div class="adm-table-wrap">
      <table class="adm-table adm-min-table">
        <thead>
          <tr>
            <th>Program</th>
            <th>Department</th>
            <th>Authority</th>
            <th>Published</th>
            <th>Draft</th>
            <th>Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($breakdown as $row): ?>
            <tr>
              <td><strong><?= esc($row['label']) ?></strong></td>
              <td><span class="adm-badge adm-badge--dept"><?= esc($row['dept']) ?></span></td>
              <td><span class="adm-min-muted"><?= esc($row['authority']) ?></span></td>
              <td><?= $row['published'] ?></td>
              <td><?= $row['draft'] ?></td>
              <td><strong><?= $row['total'] ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </article>

  <article class="adm-card adm-min-panel">
    <div class="adm-card__head">
      <div>
        <h2>Distribution Overview</h2>
        <p class="adm-min-sub">Records by department and status</p>
      </div>
    </div>
    <div class="adm-chart-box" style="height:260px;">
      <canvas id="report-dept-chart" aria-label="Department syllabus distribution"></canvas>
    </div>
  </article>
</section>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var canvas = document.getElementById('report-dept-chart');
    if (!canvas || typeof Chart === 'undefined') return;
    var reportChart = null;
    function drawReportChart() {
      var dark = document.documentElement.getAttribute('data-adm-theme') === 'dark';
      var textCol = dark ? '#CBD5E1' : '#475569';
      var gridCol = dark ? 'rgba(148,163,184,0.12)' : 'rgba(15,23,42,0.06)';
      if (reportChart) reportChart.destroy();
      reportChart = new Chart(canvas, {
        type: 'bar',
        data: {
          labels: ['BCA', 'Nursing', 'Published', 'Draft', 'Activities'],
          datasets: [{
            label: 'Records',
            data: [<?= $bcaCount ?>, <?= $nursingCount ?>, <?= $pubCount ?>, <?= $draftCount ?>, <?= count($allActs) ?>],
            backgroundColor: [dark ? '#60A5FA' : '#183F72', '#22C55E', '#D8B56A', '#F59E0B', '#64748B'],
            borderRadius: 6,
            maxBarThickness: 36
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            x: { ticks: { color: textCol, font: { size: 11, weight: '600' } }, grid: { display: false } },
            y: { beginAtZero: true, ticks: { precision: 0, color: textCol, font: { size: 11 } }, grid: { color: gridCol } }
          }
        }
      });
    }
    drawReportChart();
    window.addEventListener('nd:themechange', drawReportChart);
  });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
