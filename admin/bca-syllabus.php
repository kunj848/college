<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();
nd_require_permission('view_department', 'BCA', false, 'dashboard.php');

$adminPageId = 'bca-syllabus';
$adminTitle = 'BCA Syllabus';
$adminBreadcrumbs = [['label' => 'BCA']];

$bcaDocs = nd_syllabus_records('BCA', false);

$editId = trim((string) ($_GET['edit'] ?? ''));
$editDoc = $editId !== '' ? nd_syllabus_find($editId) : null;
if ($editDoc && ($editDoc['department'] ?? '') !== 'BCA') {
    $editDoc = null;
}

$formModeDefaultDept = 'BCA';
$returnPage = 'bca-syllabus.php';

include __DIR__ . '/includes/header.php';
?>

<section class="adm-min-hero">
  <div class="adm-min-hero__info">
    <h2 class="adm-min-hero__title"><?= $editDoc ? 'Edit BCA Syllabus' : 'Upload BCA Syllabus' ?></h2>
    <p class="adm-min-hero__sub">Semester 1–6 MKBU syllabus upload &amp; auto-extraction</p>
  </div>
  <div class="adm-min-hero__actions">
    <a href="<?= esc(nd_admin_url('bca-repository.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">
      <span>View BCA Repository (<?= count($bcaDocs) ?>) &rarr;</span>
    </a>
  </div>
</section>

<?php
include __DIR__ . '/includes/syllabus-form.php';
include __DIR__ . '/includes/footer.php';
?>
