<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();
nd_require_permission('manage_users', null, false, 'dashboard.php');

$adminPageId = 'users';
$adminTitle = 'Users';
$adminBreadcrumbs = [['label' => 'Users']];

$users = nd_admin_users_all();
$roles = array_keys(nd_admin_roles());

include __DIR__ . '/includes/header.php';
?>

<section class="adm-min-hero">
  <div class="adm-min-hero__info">
    <h2 class="adm-min-hero__title">User Management</h2>
    <p class="adm-min-hero__sub">Manage administrator accounts, roles, and department permissions</p>
  </div>
</section>

<div class="adm-min-users-grid">
  <section class="adm-card adm-min-panel">
    <div class="adm-card__head">
      <div>
        <h2>Add New User</h2>
        <p class="adm-min-sub">Create a role-based admin account</p>
      </div>
    </div>
    <form method="post" action="<?= esc(nd_admin_url('actions/user-actions.php')) ?>" data-admin-lock>
      <?= nd_admin_csrf_field() ?>
      <input type="hidden" name="action" value="create_user">
      <div class="adm-min-form-stack">
        <div class="adm-field">
          <label for="u-username">Username <span class="adm-req">*</span></label>
          <div class="adm-input-box"><input id="u-username" name="username" type="text" required pattern="[A-Za-z0-9._\-]{3,40}" placeholder="e.g. bca.editor"></div>
        </div>
        <div class="adm-field">
          <label for="u-display">Display Name</label>
          <div class="adm-input-box"><input id="u-display" name="display_name" type="text" maxlength="80" placeholder="e.g. BCA Coordinator"></div>
        </div>
        <div class="adm-field">
          <label for="u-email">Recovery Email (Optional)</label>
          <div class="adm-input-box"><input id="u-email" name="email" type="email" maxlength="120" placeholder="staff@example.edu"></div>
        </div>
        <div class="adm-field">
          <label for="u-role">Role <span class="adm-req">*</span></label>
          <div class="adm-input-box">
            <select id="u-role" name="role">
              <?php foreach ($roles as $r): ?>
                <option value="<?= esc($r) ?>"><?= esc($r) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="adm-field">
          <label for="u-dept">Department Access</label>
          <div class="adm-input-box">
            <select id="u-dept" name="department">
              <option value="All">All Departments</option>
              <option value="BCA">BCA Only</option>
              <option value="Nursing">Nursing Only</option>
            </select>
          </div>
        </div>
        <div class="adm-field">
          <label for="u-pass">Temporary Password (Min 8 chars) <span class="adm-req">*</span></label>
          <div class="adm-input-box"><input id="u-pass" name="password" type="password" minlength="8" maxlength="128" placeholder="Minimum 8 characters" required></div>
        </div>
      </div>
      <div style="margin-top:1.15rem;">
        <button type="submit" class="adm-btn adm-btn--gold adm-btn--full">Create User Account</button>
      </div>
    </form>
  </section>

  <section class="adm-card adm-min-panel">
    <div class="adm-card__head">
      <div>
        <h2>Active Accounts (<?= count($users) ?>)</h2>
        <p class="adm-min-sub">Edit roles, disable access, or reset passwords</p>
      </div>
    </div>
    <div class="adm-table-wrap">
      <table class="adm-table adm-min-table">
        <thead>
          <tr>
            <th>Account</th>
            <th>Role &amp; Scope</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u):
            $uid = (string) ($u['id'] ?? '');
            $uname = (string) ($u['username'] ?? '');
            $isActive = !empty($u['active']);
          ?>
            <tr>
              <td>
                <strong class="adm-min-doc-title"><?= esc($uname) ?></strong>
                <small class="adm-min-doc-meta"><?= esc((string) ($u['display_name'] ?? '')) ?></small>
              </td>
              <td>
                <span class="adm-badge adm-badge--dept"><?= esc((string) ($u['role'] ?? '')) ?></span>
                <small class="adm-min-doc-meta" style="margin-top:0.2rem;"><?= esc((string) ($u['department'] ?? 'All')) ?> Department</small>
              </td>
              <td>
                <span class="adm-badge <?= $isActive ? 'adm-badge--published' : 'adm-badge--draft' ?>"><?= $isActive ? 'Active' : 'Disabled' ?></span>
              </td>
              <td>
                <details class="adm-min-manage-details">
                  <summary>Manage</summary>
                  <div class="adm-min-manage-body">
                    <form method="post" action="<?= esc(nd_admin_url('actions/user-actions.php')) ?>" class="adm-min-manage-form">
                      <?= nd_admin_csrf_field() ?>
                      <input type="hidden" name="action" value="update_user">
                      <input type="hidden" name="user_id" value="<?= esc($uid) ?>">
                      <label class="adm-min-micro-label">Display Name
                        <input type="text" name="display_name" value="<?= esc((string) ($u['display_name'] ?? '')) ?>" class="nd-mini-select">
                      </label>
                      <label class="adm-min-micro-label">Recovery Email
                        <input type="email" name="email" value="<?= esc((string) ($u['email'] ?? '')) ?>" class="nd-mini-select" placeholder="Optional">
                      </label>
                      <label class="adm-min-micro-label">Role
                        <select name="role" class="nd-mini-select">
                          <?php foreach ($roles as $r): ?>
                            <option value="<?= esc($r) ?>" <?= ($u['role'] ?? '') === $r ? 'selected' : '' ?>><?= esc($r) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                      <label class="adm-min-micro-label">Department
                        <select name="department" class="nd-mini-select">
                          <option value="All" <?= ($u['department'] ?? '') === 'All' ? 'selected' : '' ?>>All</option>
                          <option value="BCA" <?= ($u['department'] ?? '') === 'BCA' ? 'selected' : '' ?>>BCA</option>
                          <option value="Nursing" <?= ($u['department'] ?? '') === 'Nursing' ? 'selected' : '' ?>>Nursing</option>
                        </select>
                      </label>
                      <label class="adm-min-check-row">
                        <input type="checkbox" name="active" value="1" <?= $isActive ? 'checked' : '' ?>> Active account
                      </label>
                      <button type="submit" class="adm-btn adm-btn--navy adm-btn--xs">Save Changes</button>
                    </form>
                    <form method="post" action="<?= esc(nd_admin_url('actions/user-actions.php')) ?>" class="adm-min-manage-form adm-min-manage-form--sep">
                      <?= nd_admin_csrf_field() ?>
                      <input type="hidden" name="action" value="reset_password">
                      <input type="hidden" name="username" value="<?= esc($uname) ?>">
                      <label class="adm-min-micro-label">New Password
                        <input type="password" name="new_password" class="nd-mini-select" minlength="8" placeholder="Min 8 characters">
                      </label>
                      <button type="submit" class="adm-btn adm-btn--gold adm-btn--xs">Reset Password</button>
                    </form>
                  </div>
                </details>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
