<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once dirname(__DIR__) . '/sync/sync-service.php';

$adminAuth = nd_require_admin();
nd_require_permission('view_department', 'BCA', false, 'dashboard.php');

$adminPageId = 'bca-repository';
$adminTitle = 'BCA Syllabus Repository';
$adminBreadcrumbs = [
    ['label' => 'BCA', 'href' => nd_admin_url('bca-syllabus.php')],
    ['label' => 'Repository'],
];
$adminExtraCss = ['assets/css/admin-sync.css'];

$semMap = nd_bca_semesters();
$bcaDocs = array_map(static fn(array $r): array => nd_enrich_syllabus_record($r), nd_syllabus_records('BCA', false));
$bcaSessionsFilter = nd_all_filter_academic_years();
$syncSummary = nd_sync_get_status_summary();
$canManageBca = nd_admin_can('manage_syllabus', 'BCA');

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

<!-- Production Auto-Sync Status Panel -->
<section
  class="adm-sync-panel"
  data-sync-panel
  data-sync-endpoint="<?= esc(nd_admin_url('sync-status.php')) ?>"
  data-csrf="<?= esc(nd_admin_csrf_token()) ?>"
  aria-label="Production Synchronization Status"
>
  <div class="adm-sync-panel__head">
    <div>
      <div class="adm-sync-panel__title-wrap">
        <h3 class="adm-sync-panel__title">Production Sync Status</h3>
        <span class="adm-sync-pill adm-sync-pill--<?= esc((string) $syncSummary['color']) ?>" data-sync-pill>
          <span class="adm-sync-pill__dot" aria-hidden="true"></span>
          <span data-sync-pill-label><?= esc((string) $syncSummary['label']) ?></span>
        </span>
      </div>
      <p class="adm-sync-panel__sub" data-sync-field="publishing_status"><?= esc((string) $syncSummary['publishing_status']) ?></p>
    </div>
    <div style="font-size:0.78rem;color:var(--text-secondary);">
      Auto-Sync: <strong data-sync-field="enabled_text"><?= $syncSummary['enabled'] ? 'Enabled' : 'Disabled' ?></strong>
      &bull; Mode: <strong><?= esc(strtoupper((string) $syncSummary['mode'])) ?></strong>
    </div>
  </div>

  <div class="adm-sync-progress" data-sync-progress hidden aria-hidden="true">
    <div class="adm-sync-progress__bar"></div>
  </div>

  <div class="adm-sync-grid">
    <div class="adm-sync-stat">
      <span class="adm-sync-stat__label">Last Successful Sync</span>
      <span class="adm-sync-stat__val" data-sync-field="last_success_ist"><?= esc((string) $syncSummary['last_success_ist']) ?></span>
    </div>
    <div class="adm-sync-stat">
      <span class="adm-sync-stat__label">Local Version</span>
      <span class="adm-sync-stat__val" data-sync-field="local_version">v<?= (int) $syncSummary['local_version'] ?></span>
    </div>
    <div class="adm-sync-stat">
      <span class="adm-sync-stat__label">Published Version</span>
      <span class="adm-sync-stat__val" data-sync-field="published_version">v<?= (int) $syncSummary['published_version'] ?></span>
    </div>
    <div class="adm-sync-stat">
      <span class="adm-sync-stat__label">Pending Changes</span>
      <span class="adm-sync-stat__val" data-sync-field="pending_changes"><?= (int) ($syncSummary['pending_changes'] + $syncSummary['retrying_changes']) ?></span>
    </div>
    <div class="adm-sync-stat">
      <span class="adm-sync-stat__label">Failed Changes</span>
      <span class="adm-sync-stat__val" data-sync-field="failed_changes"><?= (int) $syncSummary['failed_changes'] ?></span>
    </div>
    <div class="adm-sync-stat">
      <span class="adm-sync-stat__label">Network / Transfer</span>
      <span class="adm-sync-stat__val" data-sync-field="network_status"><?= esc((string) $syncSummary['network_status']) ?></span>
    </div>
    <div class="adm-sync-stat">
      <span class="adm-sync-stat__label">Latest Document</span>
      <span class="adm-sync-stat__val" data-sync-field="last_uploaded_doc"><?= esc($syncSummary['last_uploaded_doc'] !== '' ? $syncSummary['last_uploaded_doc'] : '—') ?></span>
    </div>
    <div class="adm-sync-stat">
      <span class="adm-sync-stat__label">Next Retry</span>
      <span class="adm-sync-stat__val" data-sync-field="next_retry_ist"><?= esc((string) $syncSummary['next_retry_ist']) ?></span>
    </div>
  </div>

  <p class="adm-sync-error" data-sync-error-box <?= $syncSummary['last_error'] !== '' ? '' : 'hidden' ?>>
    <?php if ($syncSummary['last_error'] !== ''): ?>
      Last Error: <?= esc((string) $syncSummary['last_error']) ?>
    <?php endif; ?>
  </p>

  <div class="adm-sync-actions">
    <?php if ($canManageBca): ?>
      <button type="button" class="adm-btn adm-btn--primary adm-btn--sm" data-sync-action="sync_now">Sync Now</button>
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-sync-action="retry_failed">Retry Failed</button>
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-sync-action="test_connection">Test Connection</button>
    <?php endif; ?>
    <a href="<?= esc(nd_admin_url('sync-dashboard.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">View Sync History</a>
    <?php if ($canManageBca): ?>
      <button type="button" class="adm-btn adm-btn--navy adm-btn--sm" data-sync-action="full_sync">Full Repository Sync</button>
    <?php endif; ?>
    <a href="<?= esc((string) $syncSummary['public_bca_url']) ?>" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn--gold adm-btn--sm">Open Live BCA Page &nearr;</a>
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

<script src="<?= esc(nd_admin_url('assets/js/bca-sync-panel.js?v=' . @filemtime(__DIR__ . '/assets/js/bca-sync-panel.js'))) ?>" defer></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
