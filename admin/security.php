<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'security';
$adminTitle = 'Security & Trusted Devices';
$adminBreadcrumbs = [['label' => 'Security & Devices']];

$curUsername = (string) ($adminAuth['username'] ?? '');
$curDeviceId = (string) ($adminAuth['device_id'] ?? '');
$isSuper = (nd_admin_current_role() === 'Super Administrator');
$devices = nd_admin_devices_for_user($curUsername, $isSuper);
$auditStore = nd_storage_read_json('audit_logs.json');
$auditLogs = array_slice(is_array($auditStore['logs'] ?? null) ? $auditStore['logs'] : [], 0, 25);

include __DIR__ . '/includes/header.php';
?>

<section class="adm-card glass-card">
  <div class="adm-card__head">
    <div>
      <h2>Active Sessions &amp; Trusted Devices (<?= count($devices) ?>)</h2>
      <p class="adm-chart-sub">Revoke compromised devices or sign out other active browsers immediately</p>
    </div>
    <form method="post" action="<?= esc(nd_admin_url('actions/account-actions.php')) ?>">
      <?= nd_admin_csrf_field() ?>
      <input type="hidden" name="action" value="logout_all_devices">
      <input type="hidden" name="return_to" value="security.php">
      <input type="hidden" name="keep_current" value="1">
      <button type="submit" class="adm-btn adm-btn--danger adm-btn--sm">Sign Out Other Devices</button>
    </form>
  </div>

  <?php if (empty($devices)): ?>
    <div class="adm-empty"><p style="margin:0;">No active device entries recorded yet.</p></div>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>Device / Browser</th><th>Account</th><th>Type</th><th>Last Active</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($devices as $dev):
            $dId = (string) ($dev['device_id'] ?? '');
            $isCurrent = ($curDeviceId !== '' && $dId === $curDeviceId);
          ?>
            <tr>
              <td>
                <strong><?= esc((string) ($dev['device_name'] ?? 'Browser')) ?></strong>
                <?php if ($isCurrent): ?><span class="adm-badge adm-badge--published" style="margin-left:0.4rem;">This Device</span><?php endif; ?>
              </td>
              <td><?= esc((string) ($dev['username'] ?? '')) ?></td>
              <td><?= !empty($dev['is_persistent']) ? '<span class="adm-badge adm-badge--gold">Remembered (30d)</span>' : 'Session' ?></td>
              <td><small><?= esc(nd_format_ist_timestamp((string) ($dev['last_active_at'] ?? ''))) ?></small></td>
              <td>
                <form method="post" action="<?= esc(nd_admin_url('actions/account-actions.php')) ?>">
                  <?= nd_admin_csrf_field() ?>
                  <input type="hidden" name="action" value="revoke_device">
                  <input type="hidden" name="return_to" value="security.php">
                  <input type="hidden" name="device_id" value="<?= esc($dId) ?>">
                  <button type="submit" class="adm-btn adm-btn--ghost adm-btn--xs"><?= $isCurrent ? 'End Session' : 'Revoke' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="adm-card glass-card">
  <div class="adm-card__head">
    <h2>Security &amp; Admin Audit Log</h2>
    <span class="adm-badge adm-badge--gold">Latest 25 Events</span>
  </div>
  <?php if (empty($auditLogs)): ?>
    <div class="adm-empty"><p style="margin:0;">Audit trail will populate automatically as admins sign in and manage content.</p></div>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>Timestamp (IST)</th><th>Action</th><th>User</th><th>Role</th><th>Record / Module</th></tr></thead>
        <tbody>
          <?php foreach ($auditLogs as $log): ?>
            <tr>
              <td><small><?= esc(nd_format_ist_timestamp((string) ($log['timestamp'] ?? ''))) ?></small></td>
              <td><strong><?= esc(ucwords(str_replace('_', ' ', (string) ($log['action'] ?? '')))) ?></strong></td>
              <td><?= esc((string) ($log['username'] ?? $log['actor'] ?? '')) ?></td>
              <td><span class="adm-badge adm-badge--draft"><?= esc((string) ($log['role'] ?? '')) ?></span></td>
              <td><small><?= esc((string) (($log['record'] ?? '') !== '' ? $log['record'] : ($log['resource'] ?? $log['module'] ?? ''))) ?></small></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
