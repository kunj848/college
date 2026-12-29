<?php
/**
 * Reusable Accessible Breadcrumb Component + BreadcrumbList JSON-LD
 * Usage: $breadcrumbs = [['label' => 'Home', 'href' => 'index.php'], ['label' => 'About College']];
 */
if (!empty($breadcrumbs) && is_array($breadcrumbs)):
    $configuredAppUrl = function_exists('nd_app_url') ? nd_app_url() : '';
$baseCanon = $configuredAppUrl !== ''
    ? $configuredAppUrl
    : rtrim($collegeInfo['seo']['canonical_base'] ?? 'https://www.ndnakumcollege.example', '/');
    $schemaItems = [];
    foreach ($breadcrumbs as $pos => $c) {
        $itemUrl = !empty($c['href']) ? ($baseCanon . '/' . ltrim($c['href'], '/')) : ($canonicalUrl ?? $baseCanon);
        $schemaItems[] = [
            '@type' => 'ListItem',
            'position' => $pos + 1,
            'name' => $c['label'],
            'item' => $itemUrl
        ];
    }
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $schemaItems
    ];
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
<script type="application/ld+json"><?= json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?php endif; ?>
