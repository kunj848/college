<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'settings';
$adminTitle = 'System Settings & Security';
$adminBreadcrumbs = [['label' => 'Settings']];

$adminRec = nd_admin_find_user_by_username((string) ($adminAuth['username'] ?? '')) ?? nd_admin_user();
$mustChange = !empty($adminRec['must_change_password']);
$settings = nd_app_settings();
$canManageSettings = nd_admin_can('manage_settings');
$uploadBytes = nd_storage_dir_bytes(ND_UPLOADS_DIR);
$storageBytes = nd_storage_dir_bytes(ND_STORAGE_DIR);
$unusedRecoveryKeys = nd_admin_count_unused_recovery_keys((string) ($adminAuth['username'] ?? ''));
$freshRecoveryKeys = [];
if (!empty($_SESSION['nd_admin_fresh_recovery_keys']) && is_array($_SESSION['nd_admin_fresh_recovery_keys'])) {
    $freshRecoveryKeys = $_SESSION['nd_admin_fresh_recovery_keys'];
    unset($_SESSION['nd_admin_fresh_recovery_keys']);
}

include __DIR__ . '/includes/header.php';
?>

<?php if (!empty($freshRecoveryKeys)): ?>
<section class="adm-card glass-card adm-recovery-keys-box" aria-live="polite">
  <div class="adm-card__head">
    <div>
      <h2>Your New One-Time Recovery Keys</h2>
      <p class="adm-chart-sub">Save these 6 keys somewhere safe. They will not be shown again, and each key can be used once on <code>Forgot password?</code>.</p>
    </div>
    <button type="button" class="adm-btn adm-btn--gold adm-btn--sm" id="adm-copy-recovery-keys">Copy All Keys</button>
  </div>
  <div class="adm-recovery-keys-grid" id="adm-recovery-keys-list">
    <?php foreach ($freshRecoveryKeys as $rk): ?>
      <code class="adm-recovery-key-chip"><?= esc((string) $rk) ?></code>
    <?php endforeach; ?>
  </div>
</section>
<script>
  (function () {
    var btn = document.getElementById('adm-copy-recovery-keys');
    var list = document.getElementById('adm-recovery-keys-list');
    if (!btn || !list) return;
    btn.addEventListener('click', function () {
      var text = Array.prototype.map.call(list.querySelectorAll('.adm-recovery-key-chip'), function (el) {
        return el.textContent.trim();
      }).join('\n');
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () {
          btn.textContent = 'Copied!';
          setTimeout(function () { btn.textContent = 'Copy All Keys'; }, 2200);
        });
      }
    });
  })();
</script>
<?php endif; ?>

<div class="adm-grid-2">
  <section class="adm-card glass-card">
    <div class="adm-card__head">
      <h2>General &amp; Appearance</h2>
      <span class="adm-badge adm-badge--gold">Nakum Admin Pro</span>
    </div>

    <form method="post" action="<?= esc(nd_admin_url('actions/settings-actions.php')) ?>" data-admin-lock>
      <?= nd_admin_csrf_field() ?>
      <div class="adm-form-grid" style="grid-template-columns:1fr;">
        <div class="adm-field">
          <label for="set-college-name">College Name</label>
          <div class="adm-input-box"><input id="set-college-name" name="college_name" type="text" value="<?= esc((string) ($settings['college_name'] ?? '')) ?>" <?= $canManageSettings ? '' : 'disabled' ?>></div>
        </div>
        <div class="adm-field">
          <label for="set-app-name">Software Title</label>
          <div class="adm-input-box"><input id="set-app-name" name="app_name" type="text" value="<?= esc((string) ($settings['app_name'] ?? 'Nakum Admin Pro')) ?>" <?= $canManageSettings ? '' : 'disabled' ?>></div>
        </div>
        <div class="adm-field">
          <label for="set-email">Support Email (Optional)</label>
          <div class="adm-input-box"><input id="set-email" name="support_email" type="email" value="<?= esc((string) ($settings['support_email'] ?? '')) ?>" placeholder="admin@example.edu" <?= $canManageSettings ? '' : 'disabled' ?>></div>
        </div>
        <div class="adm-field">
          <label for="set-theme">Default Theme Mode</label>
          <div class="adm-input-box">
            <select id="set-theme" name="default_theme" <?= $canManageSettings ? '' : 'disabled' ?>>
              <option value="dark" <?= ($settings['default_theme'] ?? 'dark') === 'dark' ? 'selected' : '' ?>>Midnight Dark Glass</option>
              <option value="light" <?= ($settings['default_theme'] ?? '') === 'light' ? 'selected' : '' ?>>Pearl Light Glass</option>
              <option value="system" <?= ($settings['default_theme'] ?? '') === 'system' ? 'selected' : '' ?>>Match System Preference</option>
            </select>
          </div>
        </div>
        <div class="adm-field">
          <label for="set-ay-mode">Academic Year Detection Mode</label>
          <div class="adm-input-box">
            <select id="set-ay-mode" name="academic_year_mode" <?= $canManageSettings ? '' : 'disabled' ?>>
              <option value="auto" <?= ($settings['academic_year_mode'] ?? 'auto') === 'auto' ? 'selected' : '' ?>>Automatic (Asia/Kolkata Jan 1 Rollover)</option>
              <option value="manual" <?= ($settings['academic_year_mode'] ?? '') === 'manual' ? 'selected' : '' ?>>Manual Override</option>
            </select>
          </div>
        </div>
        <div class="adm-field">
          <label for="set-ay-manual">Manual Academic Year (YYYY-YYYY)</label>
          <div class="adm-input-box"><input id="set-ay-manual" name="configured_academic_year" type="text" value="<?= esc((string) ($settings['configured_academic_year'] ?? '')) ?>" placeholder="e.g. 2026-2027" <?= $canManageSettings ? '' : 'disabled' ?>></div>
        </div>
        <div class="adm-field">
          <label for="set-remember-days">Remember Me Device Expiry (Days, 1–30)</label>
          <div class="adm-input-box"><input id="set-remember-days" name="remember_me_days" type="number" min="1" max="30" value="<?= (int) ($settings['remember_me_days'] ?? 30) ?>" <?= $canManageSettings ? '' : 'disabled' ?>></div>
        </div>
      </div>

      <?php if ($canManageSettings): ?>
        <div style="margin-top:1.1rem;display:flex;gap:0.6rem;flex-wrap:wrap;">
          <button type="submit" class="adm-btn adm-btn--gold">Save System Settings</button>
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-open-pwa-help>Install App Guide</button>
        </div>
      <?php endif; ?>
    </form>
  </section>

  <div style="display:grid;gap:1.25rem;align-content:start;">
    <section class="adm-card glass-card">
      <div class="adm-card__head">
        <h2>Change Password</h2>
        <span class="adm-badge adm-badge--gold">Account Security</span>
      </div>
      <form method="post" action="<?= esc(nd_admin_url('actions/account-actions.php')) ?>" class="adm-form-grid" style="grid-template-columns:1fr;">
        <?= nd_admin_csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <input type="hidden" name="return_to" value="settings.php">
        <div class="adm-field">
          <label for="current-password">Current Password</label>
          <div class="adm-input-box">
            <input id="current-password" name="current_password" type="password" autocomplete="current-password" minlength="1" required>
          </div>
        </div>
        <div class="adm-field">
          <label for="new-password">New Password</label>
          <div class="adm-input-box">
            <input id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="128" required>
          </div>
        </div>
        <div class="adm-field">
          <label for="confirm-password">Confirm New Password</label>
          <div class="adm-input-box">
            <input id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="128" required>
          </div>
        </div>
        <button type="submit" class="adm-btn adm-btn--gold">Update Password</button>
      </form>
    </section>

    <section class="adm-card glass-card">
      <div class="adm-card__head">
        <h2>Passphrase Access</h2>
        <span class="adm-badge adm-badge--gold">Developer managed</span>
      </div>
      <p class="adm-modal__desc">Administrative passphrases are provisioned and rotated only by the authorized developer using the private CLI tool. Passphrases cannot be changed or viewed from this browser interface.</p>
    </section>

    <section class="adm-card glass-card">
      <div class="adm-card__head">
        <h2>Passphrase Replacement</h2>
        <span class="adm-badge adm-badge--gold">Private CLI</span>
      </div>
      <p class="adm-modal__desc">Rotation requires the developer to run the private tool on an authorized interactive terminal. Rotation invalidates existing sessions for only the selected role.</p>
    </section>

    <section class="adm-card glass-card">
      <div class="adm-card__head">
        <h2>Storage &amp; Diagnostics</h2>
        <a href="<?= esc(nd_admin_url('security.php')) ?>" class="adm-head-link">Trusted Devices &rarr;</a>
      </div>
      <div class="adm-meta-list">
        <div><strong>Account:</strong> <?= esc((string) ($adminAuth['username'] ?? '')) ?> (<?= esc((string) ($adminAuth['role'] ?? '')) ?>)</div>
        <div><strong>Passphrase Updated:</strong> <?= esc((string) (($adminRec['passphrase_updated_at'] ?? '') ?: 'Not configured')) ?></div>
        <div><strong>Uploads Directory:</strong> <?= esc(nd_format_bytes($uploadBytes)) ?></div>
        <div><strong>JSON Storage:</strong> <?= esc(nd_format_bytes($storageBytes)) ?></div>
        <div><strong>PDF Upload Cap:</strong> <?= esc(nd_format_bytes(nd_effective_limit(ND_PDF_MAX_BYTES))) ?> (PHP: <?= esc((string) ini_get('upload_max_filesize')) ?>)</div>
        <div><strong>Backup Utility:</strong> Run <code>php scripts/backup-storage.php</code> on the host server</div>
      </div>
    </section>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
