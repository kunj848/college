<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'faculty-trash';
$adminTitle = 'Faculty Recycle Bin';
$adminBreadcrumbs = [
    ['label' => 'Faculty Management', 'href' => nd_admin_url('faculty/index.php')],
    ['label' => 'Recycle Bin'],
];

$trashed = nd_faculty_all(['deleted' => 'only', 'sort' => 'updated']);
$selfUrl = nd_admin_url('faculty/recycle-bin.php');

include dirname(__DIR__) . '/includes/header.php';
?>
<section class="adm-card">
  <div class="adm-card__head">
    <div>
      <h2>Recycle Bin (<?= count($trashed) ?>)</h2>
      <p style="margin:0.2rem 0 0;font-size:0.84rem;color:var(--adm-text-muted);">Soft-deleted faculty profiles are hidden from the public website and can be restored anytime.</p>
    </div>
    <a href="<?= esc(nd_admin_url('faculty/list.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Back to All Faculty</a>
  </div>
  <?php if (empty($trashed)): ?>
    <p style="color:var(--adm-text-muted);font-size:0.9rem;">Recycle Bin is empty.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>Faculty ID</th><th>Name</th><th>Department</th><th>Deleted On</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($trashed as $t): ?>
            <tr>
              <td style="font-family:monospace;font-size:0.8rem;"><?= esc($t['faculty_code'] ?? '') ?></td>
              <td><strong><?= esc($t['display_name'] ?? '') ?></strong></td>
              <td><span class="adm-badge"><?= esc($t['department'] ?? '') ?></span></td>
              <td style="font-size:0.78rem;"><?= esc(nd_format_ist_timestamp($t['deleted_at'] ?? '')) ?></td>
              <td>
                <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                  <form method="post" action="<?= esc(nd_admin_url('actions/faculty-restore.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="id" value="<?= esc($t['id']) ?>">
                    <button type="submit" class="adm-btn adm-btn--primary adm-btn--xs">Restore</button>
                  </form>
                  <form method="post" action="<?= esc(nd_admin_url('actions/faculty-delete.php')) ?>" style="display:inline;" onsubmit="return confirm('Permanently delete this profile and its stored portrait?');">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="id" value="<?= esc($t['id']) ?>">
                    <input type="hidden" name="delete_mode" value="permanent">
                    <input type="hidden" name="redirect" value="<?= esc($selfUrl) ?>">
                    <button type="submit" class="adm-btn adm-btn--danger adm-btn--xs">Delete Permanently</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
