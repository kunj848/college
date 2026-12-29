<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$courseId = 'pb-bsc-nursing';
$course = $nursingCoursesData[$courseId];
$elig = $nursingEligibilityData[$courseId];
$curr = $nursingCurriculumData[$courseId];
$commonDocs = $nursingEligibilityData['common_documents'] ?? [];
$allCourses = $nursingCoursesData;
$labsOverview = $nursingCurriculumData['laboratories_overview'] ?? [];

$pageId = 'pb-bsc-nursing';
$pageNamespace = 'pb-bsc-nursing';
$sceneMode = 'pb-bsc-nursing';
$pageTitle = $course['seo']['title'];
$pageDescription = $course['seo']['description'];
$pageKeywords = $course['seo']['keywords'];

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Nursing', 'href' => 'nursing.php'],
    ['label' => 'P.B.B.Sc. Nursing']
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
include __DIR__ . '/includes/nursing/course-eligibility.php';
include __DIR__ . '/includes/nursing/course-curriculum.php';
include __DIR__ . '/includes/nursing/course-career.php';
include __DIR__ . '/includes/nursing/course-comparison.php';
include __DIR__ . '/includes/nursing/course-sources.php';
include __DIR__ . '/includes/nursing/course-faq.php';
include __DIR__ . '/includes/nursing/admission-cta.php';
include __DIR__ . '/includes/footer.php';
