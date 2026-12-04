<?php
/**
 * Reusable Accessible Breadcrumb Component
 * Usage: $breadcrumbs = [['label' => 'Home', 'href' => 'index.php'], ['label' => 'About College']];
 */
if (!empty($breadcrumbs) && is_array($breadcrumbs)):
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
  <?php foreach ($breadcrumbs as $idx => $crumb): ?>
    <?php if ($idx > 0): ?>
      <span aria-hidden="true">/</span>
    <?php endif; ?>
    <?php if (!empty($crumb['href']) && $idx < count($breadcrumbs) - 1): ?>
      <a href="<?= esc(page_url($crumb['href'])) ?>"><?= esc($crumb['label']) ?></a>
    <?php else: ?>
      <span aria-current="page"><?= esc($crumb['label']) ?></span>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
