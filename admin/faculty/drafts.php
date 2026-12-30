<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'faculty-drafts';
$adminTitle = 'Draft Faculty Profiles';
$adminBreadcrumbs = [
    ['label' => 'Faculty Management', 'href' => nd_admin_url('faculty/index.php')],
    ['label' => 'Draft Profiles'],
];

$drafts = nd_faculty_all(['status' => 'draft', 'deleted' => 'exclude', 'sort' => 'updated']);
$selfUrl = nd_admin_url('faculty/drafts.php');

include dirname(__DIR__) . '/includes/header.php';
?>
<section class="adm-card">
  <div class="adm-card__head">
    <div>
      <h2>Draft Profiles (<?= count($drafts) ?>)</h2>
      <p style="margin:0.2rem 0 0;font-size:0.84rem;color:var(--adm-text-muted);">Drafts remain strictly hidden from the public website until published.</p>
    </div>
    <a href="<?= esc(nd_admin_url('faculty/create.php')) ?>" class="adm-btn adm-btn--primary adm-btn--sm">+ Add Faculty</a>
  </div>
  <?php if (empty($drafts)): ?>
    <p style="color:var(--adm-text-muted);font-size:0.9rem;">No draft faculty profiles right now.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>Faculty ID</th><th>Name</th><th>Department</th><th>Designation</th><th>Updated</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($drafts as $d): ?>
            <tr>
              <td style="font-family:monospace;font-size:0.8rem;"><?= esc($d['faculty_code'] ?? '') ?></td>
              <td><strong><?= esc($d['display_name'] ?? '') ?></strong></td>
              <td><span class="adm-badge"><?= esc($d['department'] ?? '') ?></span></td>
              <td><?= esc($d['designation'] ?? '') ?></td>
              <td style="font-size:0.78rem;"><?= esc(nd_format_ist_timestamp($d['updated_at'] ?? '')) ?></td>
              <td>
                <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                  <a href="<?= esc(nd_admin_url('faculty/edit.php?id=' . rawurlencode((string) $d['id']))) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Edit</a>
                  <form method="post" action="<?= esc(nd_admin_url('actions/faculty-publish.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="id" value="<?= esc($d['id']) ?>">
                    <input type="hidden" name="publication_status" value="published">
                    <input type="hidden" name="redirect" value="<?= esc($selfUrl) ?>">
                    <button type="submit" class="adm-btn adm-btn--primary adm-btn--xs">Publish</button>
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
