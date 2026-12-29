<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'media';
$adminTitle = 'Media Library';
$adminBreadcrumbs = [['label' => 'Media Library']];

$tab = strtolower(trim((string) ($_GET['type'] ?? 'all')));
$q = trim((string) ($_GET['q'] ?? ''));

$allActs = nd_activity_records();
$allSyl = nd_syllabus_records();

$photos = [];
foreach ($allActs as $act) {
    $actId = (string) ($act['id'] ?? '');
    $imgs = is_array($act['images'] ?? null) ? $act['images'] : [];
    foreach ($imgs as $img) {
        $fn = (string) ($img['stored_filename'] ?? '');
        if ($fn === '') continue;
        $label = (string) ($act['title'] ?? 'Campus Photo');
        if ($q !== '' && stripos($label . ' ' . ($img['original_filename'] ?? ''), $q) === false) {
            continue;
        }
        $photos[] = [
            'title' => $label,
            'file' => (string) ($img['original_filename'] ?? $fn),
            'size' => (string) ($img['file_size_label'] ?? ''),
            'url' => nd_activity_media_url($actId, $fn),
            'edit_url' => nd_admin_url('activities.php?edit=' . rawurlencode($actId)),
        ];
    }
}

$pdfs = [];
foreach ($allSyl as $rec) {
    $rId = (string) ($rec['id'] ?? '');
    $label = (string) ($rec['syllabus_title'] ?? 'Syllabus PDF');
    if ($q !== '' && stripos($label . ' ' . ($rec['original_filename'] ?? ''), $q) === false) {
        continue;
    }
    $pdfs[] = [
        'title' => $label,
        'file' => (string) ($rec['original_filename'] ?? ''),
        'size' => (string) ($rec['file_size_label'] ?? ''),
        'dept' => (string) ($rec['department'] ?? ''),
        'preview_url' => nd_syllabus_media_url($rId, 'preview'),
        'download_url' => nd_syllabus_media_url($rId, 'download'),
    ];
}

$storageBytes = nd_storage_dir_bytes(ND_UPLOADS_DIR);

include __DIR__ . '/includes/header.php';
?>

<section class="adm-card glass-card">
  <div class="adm-card__head">
    <div>
      <h2>Media Library &amp; Assets</h2>
      <p class="adm-chart-sub"><?= count($photos) ?> photo(s) &bull; <?= count($pdfs) ?> PDF document(s) &bull; <?= esc(nd_format_bytes($storageBytes)) ?> used on disk</p>
    </div>
    <form method="get" action="<?= esc(nd_admin_url('media.php')) ?>" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
      <input type="hidden" name="type" value="<?= esc($tab) ?>">
      <input type="search" name="q" value="<?= esc($q) ?>" class="nd-mini-select" placeholder="Search assets...">
      <button type="submit" class="adm-btn adm-btn--gold adm-btn--xs">Search</button>
      <?php if ($q !== ''): ?><a href="<?= esc(nd_admin_url('media.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--xs">Clear</a><?php endif; ?>
    </form>
  </div>

  <div class="adm-tabs">
    <a href="<?= esc(nd_admin_url('media.php?type=all')) ?>" class="adm-tab-btn <?= $tab === 'all' ? 'is-active' : '' ?>" style="display:inline-flex;align-items:center;">All Assets</a>
    <a href="<?= esc(nd_admin_url('media.php?type=photos')) ?>" class="adm-tab-btn <?= $tab === 'photos' ? 'is-active' : '' ?>" style="display:inline-flex;align-items:center;">Activity Photos (<?= count($photos) ?>)</a>
    <a href="<?= esc(nd_admin_url('media.php?type=pdfs')) ?>" class="adm-tab-btn <?= $tab === 'pdfs' ? 'is-active' : '' ?>" style="display:inline-flex;align-items:center;">Syllabus PDFs (<?= count($pdfs) ?>)</a>
  </div>

  <?php if ($tab === 'all' || $tab === 'photos'): ?>
    <h3 style="margin:0.2rem 0 0.75rem;font-family:var(--adm-font-display);font-size:1.1rem;">Activity Photographs</h3>
    <?php if (empty($photos)): ?>
      <div class="adm-empty" style="margin-bottom:1.25rem;">
        <p style="margin:0 0 0.65rem;">No activity photographs uploaded yet.</p>
        <a href="<?= esc(nd_admin_url('activities.php')) ?>" class="adm-btn adm-btn--gold adm-btn--xs">Upload Activity Photos</a>
      </div>
    <?php else: ?>
      <div class="adm-media-grid" style="margin-bottom:1.4rem;">
        <?php foreach ($photos as $p): ?>
          <article class="adm-card adm-media-tile glass-card">
            <div class="adm-media-tile__thumb">
              <img src="<?= esc($p['url']) ?>" alt="<?= esc($p['title']) ?>" loading="lazy">
            </div>
            <strong style="font-size:0.83rem;"><?= esc($p['title']) ?></strong>
            <small style="color:var(--text-secondary);"><?= esc($p['file']) ?> <?= $p['size'] !== '' ? '• ' . esc($p['size']) : '' ?></small>
            <div style="display:flex;gap:0.4rem;">
              <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-preview-img="<?= esc($p['url']) ?>" data-preview-title="<?= esc($p['title']) ?>">View</button>
              <a href="<?= esc($p['edit_url']) ?>" class="adm-btn adm-btn--navy adm-btn--xs">Edit Event</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($tab === 'all' || $tab === 'pdfs'): ?>
    <h3 style="margin:0.2rem 0 0.75rem;font-family:var(--adm-font-display);font-size:1.1rem;">Syllabus PDFs</h3>
    <?php if (empty($pdfs)): ?>
      <div class="adm-empty"><p style="margin:0;">No PDF documents stored yet.</p></div>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead><tr><th>Document Title</th><th>File Name</th><th>Wing</th><th>Size</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($pdfs as $pdf): ?>
              <tr>
                <td><strong><?= esc($pdf['title']) ?></strong></td>
                <td><small><?= esc($pdf['file']) ?></small></td>
                <td><span class="adm-badge adm-badge--gold"><?= esc($pdf['dept']) ?></span></td>
                <td><?= esc($pdf['size']) ?></td>
                <td>
                  <div class="adm-actions">
                    <button type="button" class="adm-btn adm-btn--ghost adm-btn--xs" data-preview-pdf="<?= esc($pdf['preview_url']) ?>" data-download-pdf="<?= esc($pdf['download_url']) ?>" data-preview-title="<?= esc($pdf['title']) ?>">Preview</button>
                    <a href="<?= esc($pdf['download_url']) ?>" class="adm-btn adm-btn--navy adm-btn--xs">Download</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
