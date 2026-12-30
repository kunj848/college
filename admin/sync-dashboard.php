<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once dirname(__DIR__) . '/sync/sync-service.php';

$adminAuth = nd_require_admin();
nd_require_permission('view_department', 'BCA', false, 'dashboard.php');

$adminPageId = 'sync-dashboard';
$adminTitle = 'BCA Sync Dashboard & History';
$adminBreadcrumbs = [
    ['label' => 'BCA', 'href' => nd_admin_url('bca-syllabus.php')],
    ['label' => 'Repository', 'href' => nd_admin_url('bca-repository.php')],
    ['label' => 'Sync Dashboard'],
];
$adminExtraCss = ['assets/css/admin-sync.css'];

$syncSummary = nd_sync_get_status_summary();
$pubCfg = nd_sync_public_config();
$queueJobs = nd_sync_get_queue_jobs(50);
$historyEntries = nd_sync_get_history(100);
$canManageBca = nd_admin_can('manage_syllabus', 'BCA');

include __DIR__ . '/includes/header.php';
?>

<section class="adm-min-hero">
  <div class="adm-min-hero__info">
    <h2 class="adm-min-hero__title">BCA Synchronization Dashboard</h2>
    <p class="adm-min-hero__sub">Monitor live publishing, queued retries, initial migration preview, and transfer history.</p>
  </div>
  <div class="adm-min-hero__actions">
    <a href="<?= esc(nd_admin_url('bca-repository.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">&larr; Back to Repository</a>
    <a href="<?= esc((string) $syncSummary['public_bca_url']) ?>" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn--gold adm-btn--sm">Open Live BCA Page &nearr;</a>
  </div>
</section>

<section
  class="adm-sync-panel"
  data-sync-panel
  data-sync-endpoint="<?= esc(nd_admin_url('sync-status.php')) ?>"
  data-csrf="<?= esc(nd_admin_csrf_token()) ?>"
>
  <div class="adm-sync-panel__head">
    <div>
      <div class="adm-sync-panel__title-wrap">
        <h3 class="adm-sync-panel__title">Current Sync State</h3>
        <span class="adm-sync-pill adm-sync-pill--<?= esc((string) $syncSummary['color']) ?>" data-sync-pill>
          <span class="adm-sync-pill__dot" aria-hidden="true"></span>
          <span data-sync-pill-label><?= esc((string) $syncSummary['label']) ?></span>
        </span>
      </div>
      <p class="adm-sync-panel__sub" data-sync-field="publishing_status"><?= esc((string) $syncSummary['publishing_status']) ?></p>
    </div>
  </div>

  <div class="adm-sync-progress" data-sync-progress hidden aria-hidden="true">
    <div class="adm-sync-progress__bar"></div>
  </div>

  <div class="adm-sync-grid">
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Auto-Sync</span><span class="adm-sync-stat__val" data-sync-field="enabled_text"><?= $syncSummary['enabled'] ? 'Enabled' : 'Disabled' ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Configuration</span><span class="adm-sync-stat__val" data-sync-field="config_status"><?= esc((string) ($syncSummary['config_status'] ?? 'Not configured')) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Last Success</span><span class="adm-sync-stat__val" data-sync-field="last_success_ist"><?= esc((string) $syncSummary['last_success_ist']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Last Attempt</span><span class="adm-sync-stat__val" data-sync-field="last_attempt_ist"><?= esc((string) ($syncSummary['last_attempt_ist'] ?? '—')) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Local Version</span><span class="adm-sync-stat__val" data-sync-field="local_version">v<?= (int) $syncSummary['local_version'] ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Published Version</span><span class="adm-sync-stat__val" data-sync-field="published_version">v<?= (int) $syncSummary['published_version'] ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Pending / Retrying</span><span class="adm-sync-stat__val" data-sync-field="pending_changes"><?= (int) ($syncSummary['pending_changes'] + $syncSummary['retrying_changes']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Failed</span><span class="adm-sync-stat__val" data-sync-field="failed_changes"><?= (int) $syncSummary['failed_changes'] ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Retry Available</span><span class="adm-sync-stat__val" data-sync-field="retry_available_text"><?= !empty($syncSummary['retry_available']) ? 'Yes' : 'No' ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Network</span><span class="adm-sync-stat__val" data-sync-field="network_status"><?= esc((string) $syncSummary['network_status']) ?></span></div>
    <div class="adm-sync-stat"><span class="adm-sync-stat__label">Next Retry</span><span class="adm-sync-stat__val" data-sync-field="next_retry_ist"><?= esc((string) $syncSummary['next_retry_ist']) ?></span></div>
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
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-sync-action="preview_migration">Preview Initial Migration</button>
      <button type="button" class="adm-btn adm-btn--navy adm-btn--sm" data-sync-action="full_sync">Full Repository Sync</button>
    <?php endif; ?>
  </div>
  <div data-sync-preview-output hidden></div>
</section>

<!-- Secure Configuration Checklist (Never Prints Secrets) -->
<section class="adm-card" style="margin-bottom:1.25rem;">
  <div class="adm-card__head">
    <div>
      <h2>Configuration Checklist</h2>
      <p class="adm-min-sub">Credentials are stored outside the public webroot. Passwords are never displayed here.</p>
    </div>
  </div>
  <div class="adm-sync-config-list">
    <div class="adm-sync-config-item"><span>Secrets File</span><strong><?= esc($pubCfg['secrets_location']) ?></strong></div>
    <div class="adm-sync-config-item"><span>Secrets File Present</span><span class="adm-badge <?= $pubCfg['secrets_file_exists'] ? 'adm-badge--published' : 'adm-badge--draft' ?>"><?= $pubCfg['secrets_file_exists'] ? 'Yes' : 'Missing' ?></span></div>
    <div class="adm-sync-config-item"><span>Transfer Mode</span><strong><?= esc(strtoupper($pubCfg['mode'])) ?> (Port <?= (int) $pubCfg['port'] ?>)</strong></div>
    <div class="adm-sync-config-item"><span>FTP Host</span><strong><?= esc($pubCfg['host'] !== '' ? $pubCfg['host'] : 'Not set') ?></strong></div>
    <div class="adm-sync-config-item"><span>Username Configured</span><span class="adm-badge <?= $pubCfg['username_configured'] ? 'adm-badge--published' : 'adm-badge--draft' ?>"><?= $pubCfg['username_configured'] ? 'Yes' : 'No' ?></span></div>
    <div class="adm-sync-config-item"><span>Password Configured</span><span class="adm-badge <?= $pubCfg['password_configured'] ? 'adm-badge--published' : 'adm-badge--draft' ?>"><?= $pubCfg['password_configured'] ? 'Yes (Hidden)' : 'No' ?></span></div>
    <div class="adm-sync-config-item"><span>Remote Root</span><strong><?= esc($pubCfg['remote_root']) ?></strong></div>
    <div class="adm-sync-config-item"><span>Polling Interval</span><strong><?= (int) $pubCfg['poll_interval'] ?>s</strong></div>
  </div>
  <?php if (!$pubCfg['credentials_configured'] && $pubCfg['mode'] !== 'local_staging'): ?>
    <p class="adm-sync-panel__sub" style="margin-top:0.85rem;">
      Run <code>scripts/configure-sync-secrets.ps1</code> locally in PowerShell to enter your InfinityFree FTP password securely with masked input.
    </p>
  <?php endif; ?>
</section>

<!-- Sync Queue Jobs -->
<section class="adm-card" style="margin-bottom:1.25rem;">
  <div class="adm-card__head">
    <div>
      <h2>Synchronization Queue (<?= count($queueJobs) ?>)</h2>
      <p class="adm-min-sub">Active and recent queued repository operations</p>
    </div>
  </div>
  <?php if (empty($queueJobs)): ?>
    <div class="adm-empty"><p style="margin:0;">No synchronization queue events recorded yet.</p></div>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table adm-min-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Operation</th>
            <th>Version</th>
            <th>Status</th>
            <th>Retries</th>
            <th>Updated (IST)</th>
            <th>Last Error</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($queueJobs as $job):
            $st = (string) ($job['status'] ?? 'PENDING');
            $badgeCls = $st === 'SUCCESS' ? 'adm-badge--published' : (in_array($st, ['FAILED', 'RETRYING'], true) ? 'adm-badge--danger' : 'adm-badge--gold');
          ?>
            <tr>
              <td><?= (int) ($job['id'] ?? 0) ?></td>
              <td><strong><?= esc((string) ($job['operation_type'] ?? '')) ?></strong></td>
              <td>v<?= (int) ($job['content_version'] ?? 0) ?></td>
              <td><span class="adm-badge <?= esc($badgeCls) ?>"><?= esc($st) ?></span></td>
              <td><?= (int) ($job['retry_count'] ?? 0) ?> / <?= (int) ($job['max_retries'] ?? 5) ?></td>
              <td><small><?= esc(nd_sync_format_ist((string) ($job['updated_at'] ?? ''))) ?></small></td>
              <td><small class="adm-min-muted"><?= esc((string) ($job['last_error'] ?? '—')) ?></small></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<!-- Sync History Table -->
<section class="adm-card">
  <div class="adm-card__head">
    <div>
      <h2>Sync History (<?= count($historyEntries) ?>)</h2>
      <p class="adm-min-sub">Audit ledger of published snapshots and transfer outcomes</p>
    </div>
  </div>
  <?php if (empty($historyEntries)): ?>
    <div class="adm-empty"><p style="margin:0;">No synchronization history entries yet.</p></div>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table adm-min-table">
        <thead>
          <tr>
            <th>Time (IST)</th>
            <th>Operation</th>
            <th>Version</th>
            <th>Status</th>
            <th>Files</th>
            <th>Verified</th>
            <th>Message</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($historyEntries as $h):
            $st = (string) ($h['status'] ?? '');
            $badgeCls = $st === 'SUCCESS' ? 'adm-badge--published' : 'adm-badge--danger';
          ?>
            <tr>
              <td><small><?= esc(nd_sync_format_ist((string) ($h['created_at'] ?? ''))) ?></small></td>
              <td><strong><?= esc((string) ($h['operation_type'] ?? '')) ?></strong></td>
              <td>v<?= (int) ($h['content_version'] ?? 0) ?></td>
              <td><span class="adm-badge <?= esc($badgeCls) ?>"><?= esc($st) ?></span></td>
              <td><small>+<?= (int) ($h['files_uploaded'] ?? 0) ?> / =<?= (int) ($h['files_skipped'] ?? 0) ?> / -<?= (int) ($h['files_deleted'] ?? 0) ?></small></td>
              <td><?= !empty($h['live_verified']) ? 'Yes' : 'Pending' ?></td>
              <td>
                <small><?= esc((string) ($h['message'] ?? '')) ?></small>
                <?php if (!empty($h['error_detail'])): ?>
                  <br><small style="color:#b91c1c;"><?= esc((string) $h['error_detail']) ?></small>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<script src="<?= esc(nd_admin_url('assets/js/bca-sync-panel.js?v=' . @filemtime(__DIR__ . '/assets/js/bca-sync-panel.js'))) ?>" defer></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
