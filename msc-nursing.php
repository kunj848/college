<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$courseId = 'msc-nursing';
$course = $nursingCoursesData[$courseId];
$elig = $nursingEligibilityData[$courseId];
$curr = $nursingCurriculumData[$courseId];
$commonDocs = $nursingEligibilityData['common_documents'] ?? [];
$allCourses = $nursingCoursesData;
$labsOverview = $nursingCurriculumData['laboratories_overview'] ?? [];

$pageId = 'msc-nursing';
$pageNamespace = 'msc-nursing';
$sceneMode = 'msc-nursing';
$pageTitle = $course['seo']['title'];
$pageDescription = $course['seo']['description'];
$pageKeywords = $course['seo']['keywords'];

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Nursing', 'href' => 'nursing.php'],
    ['label' => 'M.Sc. Nursing']
];

$courseSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Course',
    'name' => $course['title'],
    'description' => $course['overview'],
    'provider' => ['@type' => 'EducationalOrganization', 'name' => $siteName]
];
$extraHeadHtml = '<script type="application/ld+json">' . json_encode($courseSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/nursing/course-hero.php';
include __DIR__ . '/includes/nursing/course-overview.php';
?>

<!-- M.Sc. Potential Specializations Transparency Panel -->
<section class="section section--subtle" style="padding-top:0;">
  <div class="container">
    <div class="card card--inner-lined" data-animate="fade-up">
      <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0.75rem;margin-bottom:0.85rem;">
        <h3 style="font-size:1.35rem;">Potential Postgraduate Specializations (INC Framework)</h3>
        <span class="pending-badge">Campus Availability: PENDING_VERIFICATION</span>
      </div>
      <p style="font-size:0.92rem;color:var(--text-secondary);margin-bottom:1rem;">
        Under INC postgraduate guidelines, M.Sc. Nursing offers five clinical specialty branches. Contact the college admission office to confirm which specializations are officially approved and active for the current academic year.
      </p>
      <div class="grid grid-3" style="gap:0.85rem;">
        <?php foreach (($course['potential_specializations'] ?? []) as $spec): ?>
          <div style="padding:0.85rem 1rem;border-radius:10px;background:var(--bg-surface-subtle);border:1px solid var(--border-subtle);font-weight:600;font-size:0.9rem;">
            <?= esc($spec) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<?php
include __DIR__ . '/includes/nursing/course-eligibility.php';
include __DIR__ . '/includes/nursing/course-curriculum.php';
include __DIR__ . '/includes/nursing/course-career.php';
include __DIR__ . '/includes/nursing/course-comparison.php';
include __DIR__ . '/includes/nursing/course-sources.php';
include __DIR__ . '/includes/nursing/course-faq.php';
include __DIR__ . '/includes/nursing/admission-cta.php';
include __DIR__ . '/includes/footer.php';
