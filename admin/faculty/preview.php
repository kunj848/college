<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$adminAuth = nd_require_admin();

$id = trim((string) ($_GET['id'] ?? ''));
$raw = $id !== '' ? nd_faculty_find($id) : null;
if (!$raw) {
    nd_admin_flash_set('error', 'Faculty profile not found.');
    header('Location: ' . nd_admin_url('faculty/list.php'));
    exit;
}

$pub = nd_faculty_public_record($raw);
$adminPageId = 'faculty-preview';
$adminTitle = 'Public Preview: ' . $pub['display_name'];
$adminBreadcrumbs = [
    ['label' => 'Faculty Management', 'href' => nd_admin_url('faculty/index.php')],
    ['label' => 'Public Preview'],
];

include dirname(__DIR__) . '/includes/header.php';
?>
<section class="adm-card">
  <div class="adm-card__head">
    <div>
      <h2>Public View Preview (Confidential Fields Stripped)</h2>
      <p style="margin:0.2rem 0 0;font-size:0.82rem;color:#15803D;font-weight:600;">Mobile number, private marks/CGPA, and nursing registration details are hidden on the public website.</p>
    </div>
    <a href="<?= esc(nd_admin_url('faculty/view.php?id=' . rawurlencode($pub['id']))) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Back to Admin Dossier</a>
  </div>
  <div style="display:flex;gap:1.5rem;flex-wrap:wrap;align-items:flex-start;">
    <div style="width:200px;aspect-ratio:4/5;border-radius:16px;overflow:hidden;border:2px solid #D8B56A;background:#101D35;color:#F2D99C;display:grid;place-items:center;font-size:2.4rem;font-weight:800;flex-shrink:0;">
      <?php if ($pub['photo_url'] !== ''): ?>
        <img src="<?= esc($pub['photo_url']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;object-position:top center;">
      <?php else: ?>
        <?= esc($pub['initials']) ?>
      <?php endif; ?>
    </div>
    <div style="flex:1;min-width:240px;">
      <span class="adm-badge"><?= esc($pub['department_label']) ?></span>
      <h2 style="margin:0.45rem 0 0.2rem;"><?= esc($pub['display_name']) ?></h2>
      <p style="margin:0 0 0.6rem;font-weight:600;color:var(--adm-text-muted);"><?= esc($pub['designation']) ?></p>
      <?php if ($pub['highest_qualification'] !== ''): ?><p style="margin:0.25rem 0;"><strong>Qualification:</strong> <?= esc($pub['highest_qualification']) ?></p><?php endif; ?>
      <?php if ($pub['experience_label'] !== ''): ?><p style="margin:0.25rem 0;"><strong>Experience:</strong> <?= esc($pub['experience_label']) ?></p><?php endif; ?>
      <?php if ($pub['short_intro'] !== ''): ?><p style="margin:0.75rem 0 0;"><?= esc($pub['short_intro']) ?></p><?php endif; ?>
      <?php if (!empty($pub['top_tags'])): ?>
        <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-top:0.85rem;">
          <?php foreach ($pub['top_tags'] as $tg): ?><span class="adm-badge"><?= esc($tg) ?></span><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
