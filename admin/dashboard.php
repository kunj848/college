<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/sync-bridge.php';
$adminAuth = nd_require_admin();

$currentRole = nd_normalize_role((string) ($adminAuth['role'] ?? ''));
if ($currentRole === 'BCA Administrator') {
    header('Location: ' . nd_admin_url('bca-dashboard.php'));
    exit;
}
if ($currentRole === 'Nursing Administrator') {
    header('Location: ' . nd_admin_url('nursing-dashboard.php'));
    exit;
}

$adminPageId = 'dashboard';
$adminTitle = 'Dashboard';
$adminBreadcrumbs = [['label' => 'Dashboard']];
$adminExtraCss = ['assets/css/admin-sync.css'];
$liveSyncSummary = nd_sync_get_status_summary();
$canManageLiveSync = nd_admin_can('manage_syllabus', 'BCA');

$currentAcademicSession = nd_current_academic_session();
$dynamicYearsList = nd_dynamic_academic_years();

$filterDept = strtolower(trim((string) ($_GET['dept'] ?? 'all')));
if (!in_array($filterDept, ['all', 'bca', 'nursing'], true)) {
    $filterDept = 'all';
}
$currentRole = nd_normalize_role((string) ($adminAuth['role'] ?? ''));
if ($currentRole === 'BCA Administrator') {
    $filterDept = 'bca';
} elseif ($currentRole === 'Nursing Administrator') {
    $filterDept = 'nursing';
}
$filterAy = trim((string) ($_GET['ay'] ?? 'all'));
if ($filterAy !== 'all' && !isset($dynamicYearsList[$filterAy])) {
    $filterAy = 'all';
}

$allSyllabi = array_map(static fn(array $r): array => nd_enrich_syllabus_record($r), nd_syllabus_records());
$allActivities = nd_activity_records();
$facultyStats = function_exists('nd_faculty_stats') ? nd_faculty_stats() : ['total' => 0, 'bca' => 0, 'nursing' => 0, 'published' => 0, 'draft' => 0];
$courseMasterCount = function_exists('nd_course_master') ? count(nd_course_master()) : 6;
$nursingCourseCount = function_exists('nd_nursing_course_catalog') ? count(nd_nursing_course_catalog()) : 5;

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
$auditStore = nd_storage_read_json('audit_logs.json');
$recentAuditLogs = array_slice(is_array($auditStore['logs'] ?? null) ? $auditStore['logs'] : [], 0, 5);
$dashRecoveryKeys = function_exists('nd_admin_recovery_keys_list') ? nd_admin_recovery_keys_list((string) ($adminAuth['username'] ?? '')) : [];
$dashRkAvail = count(array_filter($dashRecoveryKeys, static fn(array $k): bool => $k['status'] === 'available'));
$dashRkUsed = count($dashRecoveryKeys) - $dashRkAvail;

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

<!-- 1. Compact Greeting & Quick Launch Header -->
<section class="adm-min-hero" aria-label="Greeting and quick actions">
  <div class="adm-min-hero__info">
    <h2 class="adm-min-hero__title"><?= esc($greetingWord) ?>, <?= esc($adminAuth['display_name'] ?? ($adminAuth['username'] ?? 'Admin')) ?></h2>
    <p class="adm-min-hero__sub">
      <?= esc($todayLabel) ?> &middot; <?= esc($adminAuth['role'] ?? 'Super Administrator') ?> &middot; Academic Year <?= esc($currentAcademicSession) ?>
    </p>
  </div>
  <div class="adm-min-hero__actions">
    <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-btn adm-btn--gold adm-btn--sm">
      <?= nd_admin_svg_icon('plus') ?><span>Upload BCA</span>
    </a>
    <a href="<?= esc(nd_admin_url('nursing-syllabus.php')) ?>" class="adm-btn adm-btn--primary adm-btn--sm">
      <?= nd_admin_svg_icon('plus') ?><span>Upload Nursing</span>
    </a>
    <a href="<?= esc(nd_admin_url('faculty/create.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Add Faculty</a>
  </div>
</section>

<!-- 2. 12-Column Bento Grid Dashboard -->
<section class="adm-bento-12" aria-label="Institution overview metrics">
  <!-- Row 1: 4 Real-Data KPI Cards -->
  <a href="<?= esc(nd_admin_url('documents.php')) ?>" class="adm-bento-kpi adm-span-3">
    <div class="adm-bento-kpi__top">
      <span class="adm-bento-kpi__label">Published Syllabi</span>
      <span class="adm-bento-kpi__icon is-gold" aria-hidden="true"><?= nd_admin_svg_icon('file') ?></span>
    </div>
    <strong class="adm-bento-kpi__val" id="dash-cnt-published" data-counter-target="<?= (int) $publishedCount ?>"><?= (int) $publishedCount ?></strong>
    <span class="adm-bento-kpi__meta"><?= (int) $draftCount ?> draft pending</span>
  </a>

  <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-bento-kpi adm-span-3">
    <div class="adm-bento-kpi__top">
      <span class="adm-bento-kpi__label">BCA Syllabi</span>
      <span class="adm-bento-kpi__icon is-blue" aria-hidden="true"><?= nd_admin_svg_icon('code') ?></span>
    </div>
    <strong class="adm-bento-kpi__val" id="dash-cnt-bca" data-counter-target="<?= (int) $bcaSylCount ?>"><?= (int) $bcaSylCount ?></strong>
    <span class="adm-bento-kpi__meta">MKBU &middot; Semester 1–6</span>
  </a>

  <a href="<?= esc(nd_admin_url('nursing-syllabus.php')) ?>" class="adm-bento-kpi adm-span-3">
    <div class="adm-bento-kpi__top">
      <span class="adm-bento-kpi__label">Nursing Syllabi</span>
      <span class="adm-bento-kpi__icon is-teal" aria-hidden="true"><?= nd_admin_svg_icon('heart') ?></span>
    </div>
    <strong class="adm-bento-kpi__val" id="dash-cnt-nursing" data-counter-target="<?= (int) $nursingSylCount ?>"><?= (int) $nursingSylCount ?></strong>
    <span class="adm-bento-kpi__meta"><?= (int) $nursingCourseCount ?> Nursing programmes</span>
  </a>

  <a href="<?= esc(nd_admin_url('faculty/list.php')) ?>" class="adm-bento-kpi adm-span-3">
    <div class="adm-bento-kpi__top">
      <span class="adm-bento-kpi__label">Faculty &amp; Photos</span>
      <span class="adm-bento-kpi__icon is-purple" aria-hidden="true"><?= nd_admin_svg_icon('cap') ?></span>
    </div>
    <strong class="adm-bento-kpi__val" id="dash-cnt-faculty" data-counter-target="<?= (int) ($facultyStats['total'] ?? 0) ?>"><?= (int) ($facultyStats['total'] ?? 0) ?></strong>
    <span class="adm-bento-kpi__meta"><span id="dash-cnt-photos"><?= (int) $activityPhotoCount ?></span> activity photos</span>
  </a>

  <!-- Row 2: 8-Col Course Coverage Chart + 4-Col Quick Actions -->
  <article class="adm-card adm-span-8">
    <div class="adm-card__head">
      <div>
        <h2>Course Coverage</h2>
        <p class="adm-min-sub">Real syllabus document count across all <?= (int) $courseMasterCount ?> active programmes</p>
      </div>
      <div class="adm-min-summary-row" style="margin:0;">
        <span class="adm-badge adm-badge--published" id="dash-sum-pub"><?= (int) $publishedCount ?> Published</span>
        <span class="adm-badge adm-badge--draft" id="dash-sum-draft"><?= (int) $draftCount ?> Draft</span>
      </div>
    </div>
    <div class="adm-chart-box adm-min-chart-box" style="min-height:230px;">
      <canvas id="chart-course-mix" aria-label="Syllabus count by course"></canvas>
    </div>
  </article>

  <article class="adm-card adm-span-4">
    <div class="adm-card__head">
      <div>
        <h2>Quick Actions</h2>
        <p class="adm-min-sub">Frequent admin workflows</p>
      </div>
    </div>
    <div class="adm-qa-grid">
      <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-qa-tile">
        <?= nd_admin_svg_icon('code') ?>
        <span>BCA Syllabus</span>
        <small>Upload &amp; manage</small>
      </a>
      <a href="<?= esc(nd_admin_url('nursing-syllabus.php')) ?>" class="adm-qa-tile">
        <?= nd_admin_svg_icon('heart') ?>
        <span>Nursing Syllabus</span>
        <small>5 programmes</small>
      </a>
      <a href="<?= esc(nd_admin_url('faculty/create.php')) ?>" class="adm-qa-tile">
        <?= nd_admin_svg_icon('cap') ?>
        <span>Add Faculty</span>
        <small>BCA or Nursing</small>
      </a>
      <a href="<?= esc(nd_admin_url('principal-desk.php')) ?>" class="adm-qa-tile">
        <?= nd_admin_svg_icon('principal') ?>
        <span>Principal's Desk</span>
        <small>Update message</small>
      </a>
    </div>
  </article>

  <!-- Row 3: 6-Col BCA Overview + 6-Col Nursing Overview -->
  <article class="adm-card adm-dept-bento--bca adm-span-6">
    <div class="adm-card__head">
      <div>
        <h2>B.C.A. Department</h2>
        <p class="adm-min-sub">Maharaja Krishnakumarsinhji Bhavnagar University (MKBU)</p>
      </div>
      <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Open &rarr;</a>
    </div>
    <div class="adm-dept-metrics">
      <div class="adm-dept-metric"><span>Semesters</span><strong>6</strong></div>
      <div class="adm-dept-metric"><span>Syllabi</span><strong><?= (int) $bcaSylCount ?></strong></div>
      <div class="adm-dept-metric"><span>Faculty</span><strong><?= (int) ($facultyStats['bca'] ?? 0) ?></strong></div>
    </div>
  </article>

  <article class="adm-card adm-dept-bento--nursing adm-span-6">
    <div class="adm-card__head">
      <div>
        <h2>Nursing Department</h2>
        <p class="adm-min-sub">Gujarat Nursing Council (GNC) &amp; MKBU</p>
      </div>
      <a href="<?= esc(nd_admin_url('nursing-syllabus.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Open &rarr;</a>
    </div>
    <div class="adm-dept-metrics">
      <div class="adm-dept-metric"><span>Programmes</span><strong><?= (int) $nursingCourseCount ?></strong></div>
      <div class="adm-dept-metric"><span>Syllabi</span><strong><?= (int) $nursingSylCount ?></strong></div>
      <div class="adm-dept-metric"><span>Faculty</span><strong><?= (int) ($facultyStats['nursing'] ?? 0) ?></strong></div>
    </div>
  </article>

  <!-- Row 4: 7-Col Recent Uploads + 5-Col Recent Activity -->
  <article class="adm-card adm-span-7">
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
          <a href="<?= esc(nd_admin_url('bca-syllabus.php')) ?>" class="adm-btn adm-btn--primary adm-btn--sm">Upload First Syllabus</a>
        </div>
      <?php else: ?>
        <div class="adm-table-wrap">
          <table class="adm-table">
            <thead>
              <tr>
                <th>Document</th>
                <th>Dept</th>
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
                    <strong style="display:block;font-size:0.84rem;"><?= esc($doc['syllabus_title'] ?? '') ?></strong>
                    <small style="color:var(--text-muted);"><?= esc(($doc['course'] ?? '') . ' · ' . ($doc['period_label'] ?? '')) ?></small>
                  </td>
                  <td><span class="adm-badge adm-badge--dept"><?= esc($doc['department'] ?? '') ?></span></td>
                  <td style="white-space:nowrap;font-size:0.8rem;color:var(--text-secondary);"><?= esc($doc['academic_year'] ?? '') ?></td>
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

  <article class="adm-card adm-span-5">
    <div class="adm-card__head">
      <div>
        <h2>Recent Admin Activity</h2>
        <p class="adm-min-sub">Live audit log &amp; session info</p>
      </div>
      <a href="<?= esc(nd_admin_url('security.php')) ?>" class="adm-head-link">Audit Log &rarr;</a>
    </div>
    <div class="adm-mini-log-list">
      <?php if (empty($recentAuditLogs)): ?>
        <div class="adm-empty" style="padding:1.25rem;">No recent administrative events recorded yet.</div>
      <?php else: ?>
        <?php foreach ($recentAuditLogs as $log): ?>
          <div class="adm-mini-log">
            <div>
              <strong><?= esc(ucwords(str_replace('_', ' ', (string) ($log['action'] ?? 'Event')))) ?></strong>
              <span><?= esc((string) ($log['username'] ?? $log['actor'] ?? 'system')) ?> &middot; <?= esc((string) ($log['module'] ?? 'admin')) ?></span>
            </div>
            <span><?= esc(nd_format_ist_timestamp((string) ($log['timestamp'] ?? ''))) ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </article>
</section>

<!-- 3. One-Time Recovery Keys Overview -->
<section class="adm-card" style="margin-top:1.25rem;" aria-label="One-Time Recovery Keys Status">
  <div class="adm-card__head">
    <div>
      <h2>One-Time Recovery Keys (<?= $dashRkAvail ?> Available &middot; <?= $dashRkUsed ?> Used)</h2>
      <p class="adm-min-sub">Backup keys for account <strong><?= esc((string) ($adminAuth['username'] ?? '')) ?></strong> (masked for security; generate fresh keys in Security).</p>
    </div>
    <a href="<?= esc(nd_admin_url('security.php#recovery-keys')) ?>" class="adm-head-link">Manage Keys &rarr;</a>
  </div>
  <?php if (empty($dashRecoveryKeys)): ?>
    <div class="adm-empty" style="padding:1rem;">No recovery keys generated yet. <a href="<?= esc(nd_admin_url('security.php#recovery-keys')) ?>">Generate now &rarr;</a></div>
  <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0.65rem;padding:0.25rem 0 0.5rem;">
      <?php foreach ($dashRecoveryKeys as $rk): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;padding:0.55rem 0.75rem;border:1px solid var(--border-subtle,rgba(148,163,184,0.18));border-radius:10px;">
          <div>
            <div style="font-size:0.78rem;color:var(--text-secondary);">Key #<?= (int) $rk['slot'] ?></div>
            <code style="font-size:0.84rem;"><?= esc((string) $rk['masked_key']) ?></code>
            <?php if ($rk['used_at']): ?>
              <div style="font-size:0.7rem;color:var(--text-secondary);">Used <?= esc(nd_format_ist_timestamp((string) $rk['used_at'])) ?></div>
            <?php endif; ?>
          </div>
          <span class="adm-badge <?= $rk['status'] === 'available' ? 'adm-badge--published' : 'adm-badge--draft' ?>"><?= $rk['status'] === 'available' ? 'Unused' : 'Used' ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- 4. Live Website Synchronization Control Center -->
<?php if (nd_admin_sync_is_local()): ?>
<section
  class="adm-sync-panel"
  data-sync-panel
  data-sync-endpoint="<?= esc(nd_admin_url('sync-status.php')) ?>"
  data-csrf="<?= esc(nd_admin_csrf_token()) ?>"
  aria-label="Live Website Synchronization"
  style="margin-top:1.25rem;"
>
  <div class="adm-sync-panel__head">
    <div>
      <div class="adm-sync-panel__title-wrap">
        <h2 class="adm-sync-panel__title">Live Website Sync &mdash; ndnakuminstitute.ct.ws</h2>
        <span class="adm-sync-pill adm-sync-pill--<?= esc((string) $liveSyncSummary['color']) ?>" data-sync-pill>
          <span class="adm-sync-pill__dot" aria-hidden="true"></span>
          <span data-sync-pill-label><?= esc((string) $liveSyncSummary['label']) ?></span>
        </span>
      </div>
      <p class="adm-sync-panel__sub" data-sync-field="publishing_status"><?= esc((string) $liveSyncSummary['publishing_status']) ?></p>
    </div>
    <div style="font-size:0.78rem;color:var(--text-secondary);">
      Auto-Sync: <strong data-sync-field="enabled_text"><?= $liveSyncSummary['enabled'] ? 'Enabled' : 'Disabled' ?></strong>
      &bull; Mode: <strong><?= esc(strtoupper((string) $liveSyncSummary['mode'])) ?></strong>
    </div>
  </div>

  <div class="adm-sync-progress" data-sync-progress hidden aria-hidden="true">
    <div class="adm-sync-progress__bar"></div>
  </div>

  <div class="adm-sync-grid">
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Production Domain</span><span class="adm-sync-stat__val" data-sync-field="production_domain"><?= esc((string) $liveSyncSummary['production_domain']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Local Store</span><span class="adm-sync-stat__val" data-sync-field="local_store_status"><?= esc((string) $liveSyncSummary['local_store_status']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Internet / FTPS</span><span class="adm-sync-stat__val" data-sync-field="network_status"><?= esc((string) $liveSyncSummary['network_status']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Worker Status</span><span class="adm-sync-stat__val" data-sync-field="worker_status"><?= esc((string) $liveSyncSummary['worker_status']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Webhook Delivery</span><span class="adm-sync-stat__val" data-sync-field="webhook_status"><?= esc((string) $liveSyncSummary['webhook_status']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">WebSocket Service</span><span class="adm-sync-stat__val" data-sync-field="websocket_status"><?= esc((string) $liveSyncSummary['websocket_status']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Last Publication</span><span class="adm-sync-stat__val" data-sync-field="last_success_ist"><?= esc((string) $liveSyncSummary['last_success_ist']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Browser Verified</span><span class="adm-sync-stat__val" data-sync-field="last_browser_verify_ist"><?= esc((string) $liveSyncSummary['last_browser_verify_ist']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Pending Changes</span><span class="adm-sync-stat__val" data-sync-field="pending_changes"><?= (int) ($liveSyncSummary['pending_changes'] + $liveSyncSummary['retrying_changes']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Failed Operations</span><span class="adm-sync-stat__val" data-sync-field="failed_changes"><?= (int) $liveSyncSummary['failed_changes'] ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Local Version</span><span class="adm-sync-stat__val" data-sync-field="local_version">v<?= (int) $liveSyncSummary['local_version'] ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Production Version</span><span class="adm-sync-stat__val" data-sync-field="published_version">v<?= (int) $liveSyncSummary['published_version'] ?></span></div>
  </div>

  <p class="adm-sync-error" data-sync-error-box <?= $liveSyncSummary['last_error'] !== '' ? '' : 'hidden' ?>>
    <?php if ($liveSyncSummary['last_error'] !== ''): ?>
      Last Error: <?= esc((string) $liveSyncSummary['last_error']) ?>
    <?php endif; ?>
  </p>

  <div class="adm-sync-actions">
    <?php if ($canManageLiveSync): ?>
      <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-sync-action="sync_now">Sync Now</button>
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-sync-action="sync_changed">Sync Changed Content</button>
      <button type="button" class="adm-btn adm-btn--navy adm-btn--sm" data-sync-action="full_sync">Full Website Deployment</button>
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-sync-action="retry_failed">Retry Failed Operations</button>
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-sync-action="test_connection">Test Connection</button>
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-sync-action="validate_files">Validate Files</button>
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-sync-action="preview_deployment">Preview Deployment</button>
      <button type="button" class="adm-btn adm-btn--danger adm-btn--sm" data-sync-action="rollback_previous">Restore Previous Release</button>
    <?php endif; ?>
    <a href="<?= esc(nd_admin_url('sync-dashboard.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">View Sync History</a>
    <a href="<?= esc((string) $liveSyncSummary['production_domain']) ?>" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn--gold adm-btn--sm">Open Live Website &nearr;</a>
    <a href="https://ndnakuminstitute.ct.ws/admin/dashboard.php" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn--ghost adm-btn--sm">Open Live Admin &nearr;</a>
  </div>
  <div data-sync-preview-output hidden></div>
</section>
<script src="<?= esc(nd_admin_url('assets/js/bca-sync-panel.js?v=' . @filemtime(__DIR__ . '/assets/js/bca-sync-panel.js'))) ?>" defer></script>
<?php else: ?>
<section class="adm-sync-panel" aria-label="Live Production Publishing" style="margin-top:1.25rem;">
  <div class="adm-sync-panel__head" style="margin-bottom:0;align-items:center;">
    <div>
      <div class="adm-sync-panel__title-wrap">
        <h2 class="adm-sync-panel__title">Production Publishing Active</h2>
        <span class="adm-sync-pill adm-sync-pill--green"><span class="adm-sync-pill__dot" aria-hidden="true"></span><span>Live v<?= (int) $liveSyncSummary['published_version'] ?></span></span>
      </div>
      <p class="adm-sync-panel__sub">Changes saved in this live admin panel are published immediately to ndnakuminstitute.ct.ws.</p>
    </div>
    <div class="adm-sync-actions">
      <a href="<?= esc((string) $liveSyncSummary['production_domain']) ?>" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn--gold adm-btn--sm">Open Live Website &nearr;</a>
    </div>
  </div>
</section>
<?php endif; ?>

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
        text: dark ? '#BBC8DA' : '#52647A',
        grid: dark ? 'rgba(148,163,184,0.14)' : 'rgba(20,33,61,0.06)',
        bar: dark ? '#639CFF' : '#2456A6',
        barHover: '#D8B56A'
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
            borderRadius: 8,
            maxBarThickness: 38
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
