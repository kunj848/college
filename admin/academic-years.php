<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'academic-years';
$adminTitle = 'Academic Years';
$adminBreadcrumbs = [['label' => 'Academic Years']];

$settings = nd_app_settings();
$activeSession = nd_current_academic_session();
$years = nd_dynamic_academic_years();
$allSyllabi = nd_syllabus_records();
$allActs = nd_activity_records();

$countsByYear = [];
foreach ($allSyllabi as $r) {
    $y = trim((string) ($r['academic_year'] ?? ''));
    if ($y !== '') {
        $countsByYear[$y]['syl'] = ($countsByYear[$y]['syl'] ?? 0) + 1;
    }
}
foreach ($allActs as $a) {
    $y = trim((string) ($a['academic_year'] ?? ''));
    if ($y !== '') {
        $countsByYear[$y]['act'] = ($countsByYear[$y]['act'] ?? 0) + 1;
    }
}

$allSeenYears = array_unique(array_merge(array_keys($years), array_keys($countsByYear)));
rsort($allSeenYears);

include __DIR__ . '/includes/header.php';
?>

<section class="adm-card glass-card">
  <div class="adm-card__head">
    <div>
      <h2>Academic Session Engine</h2>
      <p class="adm-chart-sub">
        Mode: <strong><?= esc(($settings['academic_year_mode'] ?? 'auto') === 'manual' ? 'Manual Override' : 'Automatic (Asia/Kolkata)') ?></strong>
        &bull; Active Session: <strong><?= esc($activeSession) ?></strong>
      </p>
    </div>
    <?php if (nd_admin_can('manage_settings')): ?>
      <a href="<?= esc(nd_admin_url('settings.php')) ?>" class="adm-btn adm-btn--gold adm-btn--sm">Configure Mode</a>
    <?php endif; ?>
  </div>

  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead>
        <tr>
          <th>Academic Year</th>
          <th>Status</th>
          <th>Syllabus Documents</th>
          <th>Campus Activities</th>
          <th>Quick Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($allSeenYears as $yr):
          $isCurrent = ($yr === $activeSession);
          $isWindow = isset($years[$yr]);
          $sylC = (int) ($countsByYear[$yr]['syl'] ?? 0);
          $actC = (int) ($countsByYear[$yr]['act'] ?? 0);
        ?>
          <tr>
            <td><strong><?= esc($yr) ?></strong></td>
            <td>
              <?php if ($isCurrent): ?>
                <span class="adm-badge adm-badge--published">Current</span>
              <?php elseif ($isWindow): ?>
                <span class="adm-badge adm-badge--gold">Upcoming Window</span>
              <?php else: ?>
                <span class="adm-badge adm-badge--draft">Historical Archive</span>
              <?php endif; ?>
            </td>
            <td><?= $sylC ?> PDF record(s)</td>
            <td><?= $actC ?> activity record(s)</td>
            <td>
              <a href="<?= esc(nd_admin_url('syllabus.php?ay=' . rawurlencode($yr))) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">View Syllabi</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
