<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'bca';
$pageNamespace = 'bca';
$pageTitle = $bcaData['meta']['title'] ?? 'B.C.A. Department | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = $bcaData['meta']['description'] ?? 'Bachelor of Computer Applications (B.C.A.) at N.D. Nakum College — software engineering, web technologies, databases, and computing labs.';
$pageKeywords = $bcaData['meta']['keywords'] ?? 'Bachelor of Computer Applications, BCA College in Bhavnagar, N.D. Nakum BCA College';

$bca = null;
foreach (($departmentsData['departments'] ?? []) as $d) {
    if (($d['id'] ?? '') === 'bca') {
        $bca = $d;
        break;
    }
}
$tracks = $bca['curriculum_tracks'] ?? [];
$careers = $bca['careers'] ?? [];
$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Academics', 'href' => 'academics.php'],
    ['label' => 'B.C.A. Department']
];

$courseSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Course',
    'name' => 'Bachelor of Computer Applications (B.C.A.)',
    'description' => $bca['summary'] ?? $pageDescription,
    'provider' => ['@type' => 'EducationalOrganization', 'name' => $siteName]
];
$extraHeadHtml = '<script type="application/ld+json">' . json_encode($courseSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';

include __DIR__ . '/includes/header.php';
?>
<div class="bca-page">
  <div class="bca-scroll-progress" aria-hidden="true"></div>
  <?php
    include __DIR__ . '/includes/bca/hero.php';
    include __DIR__ . '/includes/bca/overview.php';
    include __DIR__ . '/includes/bca/technologies.php';
    include __DIR__ . '/includes/bca/curriculum.php';
    include __DIR__ . '/includes/bca/laboratory.php';
    include __DIR__ . '/includes/bca/careers.php';
    include __DIR__ . '/includes/bca/admission.php';
  ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
