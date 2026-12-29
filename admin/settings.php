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

include __DIR__ . '/includes/header.php';
?>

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
        <?php if ($mustChange): ?>
          <span class="adm-badge adm-badge--gold">Action Recommended</span>
        <?php else: ?>
          <span class="adm-badge adm-badge--published">Updated</span>
        <?php endif; ?>
      </div>

      <form method="post" action="<?= esc(nd_admin_url('actions/account-actions.php')) ?>" data-admin-lock>
        <?= nd_admin_csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <input type="hidden" name="return_to" value="settings.php">

        <div class="adm-form-grid" style="grid-template-columns:1fr;">
          <div class="adm-field">
            <label for="cur-pass">Current Password <span class="adm-req">*</span></label>
            <div class="adm-input-box">
              <input id="cur-pass" name="current_password" type="password" autocomplete="current-password" required>
              <button type="button" class="adm-eye-btn" data-toggle-password="cur-pass" aria-label="Show current password">Show</button>
            </div>
          </div>

          <div class="adm-field">
            <label for="new-pass">New Password (Min 8 characters) <span class="adm-req">*</span></label>
            <div class="adm-input-box">
              <input id="new-pass" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="128" required>
              <button type="button" class="adm-eye-btn" data-toggle-password="new-pass" aria-label="Show new password">Show</button>
            </div>
          </div>

          <div class="adm-field">
            <label for="conf-pass">Confirm New Password <span class="adm-req">*</span></label>
            <div class="adm-input-box">
              <input id="conf-pass" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="128" required>
              <button type="button" class="adm-eye-btn" data-toggle-password="conf-pass" aria-label="Show confirm password">Show</button>
            </div>
          </div>
        </div>

        <div style="margin-top:1rem;">
          <button type="submit" class="adm-btn adm-btn--gold">Update Password</button>
        </div>
      </form>
    </section>

    <section class="adm-card glass-card">
      <div class="adm-card__head">
        <h2>Storage &amp; Diagnostics</h2>
        <a href="<?= esc(nd_admin_url('security.php')) ?>" class="adm-head-link">Trusted Devices &rarr;</a>
      </div>
      <div class="adm-meta-list">
        <div><strong>Account:</strong> <?= esc((string) ($adminAuth['username'] ?? '')) ?> (<?= esc((string) ($adminAuth['role'] ?? '')) ?>)</div>
        <div><strong>Password Updated:</strong> <?= esc((string) (($adminRec['password_changed_at'] ?? '') ?: 'Initial setup password')) ?></div>
        <div><strong>Uploads Directory:</strong> <?= esc(nd_format_bytes($uploadBytes)) ?></div>
        <div><strong>JSON Storage:</strong> <?= esc(nd_format_bytes($storageBytes)) ?></div>
        <div><strong>PDF Upload Cap:</strong> <?= esc(nd_format_bytes(nd_effective_limit(ND_PDF_MAX_BYTES))) ?> (PHP: <?= esc((string) ini_get('upload_max_filesize')) ?>)</div>
        <div><strong>Backup Utility:</strong> Run <code>php scripts/backup-storage.php</code> on the host server</div>
      </div>
    </section>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
