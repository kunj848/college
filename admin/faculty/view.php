<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$adminAuth = nd_require_admin();

$id = trim((string) ($_GET['id'] ?? ''));
$rec = $id !== '' ? nd_faculty_find($id) : null;
if (!$rec) {
    nd_admin_flash_set('error', 'Faculty profile not found.');
    header('Location: ' . nd_admin_url('faculty/list.php'));
    exit;
}

$adminPageId = 'faculty-view';
$adminTitle = (string) ($rec['display_name'] ?? 'Faculty Profile');
$adminBreadcrumbs = [
    ['label' => 'Faculty Management', 'href' => nd_admin_url('faculty/index.php')],
    ['label' => $adminTitle],
];

$isPub = ($rec['publication_status'] ?? '') === 'published';
$isAct = !empty($rec['is_active']);
$pUrl = (is_array($rec['photo'] ?? null) && !empty($rec['photo']['stored_filename']))
    ? nd_faculty_media_url((string) $rec['id'], (string) $rec['photo']['stored_filename'])
    : '';
$expCalc = nd_faculty_calculate_experience(is_array($rec['experience'] ?? null) ? $rec['experience'] : []);
$selfUrl = nd_admin_url('faculty/view.php?id=' . rawurlencode((string) $rec['id']));

include dirname(__DIR__) . '/includes/header.php';
?>
<section class="adm-card" style="margin-bottom:1.25rem;">
  <div class="adm-card__head">
    <div style="display:flex;gap:1.1rem;align-items:center;flex-wrap:wrap;">
      <?php if ($pUrl !== ''): ?>
        <img src="<?= esc($pUrl) ?>" alt="" style="width:80px;height:100px;object-fit:cover;object-position:top center;border-radius:14px;border:2px solid #D8B56A;">
      <?php else: ?>
        <span class="fac-avatar-initials" style="width:80px;height:100px;font-size:1.6rem;"><?= esc(nd_faculty_initials((string) ($rec['display_name'] ?? ''))) ?></span>
      <?php endif; ?>
      <div>
        <span class="adm-badge"><?= esc($rec['department'] ?? '') ?></span>
        <span class="adm-badge <?= $isPub ? 'adm-badge--success' : 'adm-badge--warning' ?>"><?= $isPub ? 'Published' : 'Draft' ?></span>
        <?php if (!$isAct): ?><span class="adm-badge">Inactive</span><?php endif; ?>
        <h2 style="margin:0.35rem 0 0.15rem;"><?= esc($rec['display_name'] ?? '') ?></h2>
        <p style="margin:0;color:var(--adm-text-muted);font-size:0.88rem;"><?= esc(($rec['designation'] ?? '') . ' · ' . ($rec['faculty_code'] ?? '')) ?></p>
      </div>
    </div>
    <div style="display:flex;gap:0.45rem;flex-wrap:wrap;">
      <a href="<?= esc(nd_admin_url('faculty/preview.php?id=' . rawurlencode((string) $rec['id']))) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Public Preview</a>
      <?php if ($isPub && $isAct && empty($rec['deleted_at'])): ?>
        <a href="<?= esc(page_url('faculty-details.php?id=' . rawurlencode((string) $rec['faculty_code']))) ?>" target="_blank" rel="noopener" class="adm-btn adm-btn--ghost adm-btn--sm">Open Live</a>
      <?php endif; ?>
      <?php if (nd_admin_can('manage_faculty', (string) ($rec['department'] ?? ''))): ?>
        <a href="<?= esc(nd_admin_url('faculty/edit.php?id=' . rawurlencode((string) $rec['id']))) ?>" class="adm-btn adm-btn--primary adm-btn--sm">Edit</a>
        <form method="post" action="<?= esc(nd_admin_url('actions/faculty-publish.php')) ?>" style="display:inline;">
          <?= nd_admin_csrf_field() ?>
          <input type="hidden" name="id" value="<?= esc($rec['id']) ?>">
          <input type="hidden" name="publication_status" value="<?= $isPub ? 'draft' : 'published' ?>">
          <input type="hidden" name="redirect" value="<?= esc($selfUrl) ?>">
          <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm"><?= $isPub ? 'Unpublish' : 'Publish' ?></button>
        </form>
        <form method="post" action="<?= esc(nd_admin_url('actions/faculty-status.php')) ?>" style="display:inline;">
          <?= nd_admin_csrf_field() ?>
          <input type="hidden" name="id" value="<?= esc($rec['id']) ?>">
          <input type="hidden" name="is_active" value="<?= $isAct ? '0' : '1' ?>">
          <input type="hidden" name="redirect" value="<?= esc($selfUrl) ?>">
          <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm"><?= $isAct ? 'Deactivate' : 'Activate' ?></button>
        </form>
        <form method="post" action="<?= esc(nd_admin_url('actions/faculty-delete.php')) ?>" style="display:inline;" onsubmit="return confirm('Move this faculty profile to Recycle Bin?');">
          <?= nd_admin_csrf_field() ?>
          <input type="hidden" name="id" value="<?= esc($rec['id']) ?>">
          <input type="hidden" name="redirect" value="<?= esc(nd_admin_url('faculty/list.php')) ?>">
          <button type="submit" class="adm-btn adm-btn--danger adm-btn--sm">Delete</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="adm-form-grid">
    <div><strong>Highest Qualification:</strong> <?= esc($rec['qualification_summary'] ?? '—') ?></div>
    <div><strong>Total Experience:</strong> <?= esc($rec['experience_summary'] ?? $expCalc['total_label']) ?></div>
    <div><strong>Official Email:</strong> <?= esc($rec['official_email'] ?? '—') ?></div>
    <div><strong>Mobile <span class="fac-private-badge">Admin Only</span>:</strong> <?= esc($rec['mobile_number'] ?? '—') ?></div>
    <div><strong>Joining Date:</strong> <?= esc($rec['joining_date'] ?? '—') ?></div>
    <div><strong>Employment Type:</strong> <?= esc($rec['employment_type'] ?? '—') ?></div>
  </div>
</section>

<?php if (($rec['department'] ?? '') === 'Nursing' && !empty($rec['nursing_data']['registration']['registration_number'])): ?>
  <?php $reg = $rec['nursing_data']['registration']; ?>
  <section class="adm-card" style="margin-bottom:1.25rem;border-color:rgba(220,38,38,0.35);">
    <h3 style="margin:0 0 0.65rem;">Nursing Council Registration <span class="fac-private-badge">Confidential &middot; Admin Only</span></h3>
    <div class="adm-form-grid">
      <div><strong>Council:</strong> <?= esc($reg['council_name'] ?? '—') ?></div>
      <div><strong>Registration #:</strong> <?= esc($reg['registration_number'] ?? '—') ?></div>
      <div><strong>State:</strong> <?= esc($reg['registration_state'] ?? '—') ?></div>
      <div><strong>Status:</strong> <?= esc($reg['verification_status'] ?? 'Pending') ?></div>
    </div>
  </section>
<?php endif; ?>

<?php if (!empty($rec['short_intro']) || !empty($rec['biography'])): ?>
  <section class="adm-card">
    <h3 style="margin:0 0 0.6rem;">Introduction &amp; Biography</h3>
    <?php if (!empty($rec['short_intro'])): ?><p><strong><?= esc($rec['short_intro']) ?></strong></p><?php endif; ?>
    <?php if (!empty($rec['biography'])): ?><p style="white-space:pre-line;color:var(--adm-text-muted);"><?= esc($rec['biography']) ?></p><?php endif; ?>
  </section>
<?php endif; ?>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
