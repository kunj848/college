<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Dynamic Content Taxonomy, Queries & Maintenance Renderers
 * Connects private storage/ JSON stores cleanly to public pages and admin views.
 */

require_once __DIR__ . '/storage-helper.php';
require_once __DIR__ . '/course-config.php';

function nd_bca_semesters(): array
{
    return getAcademicSemesters('bca');
}

function nd_nursing_course_catalog(): array
{
    $nursingCourses = getDepartmentCourses('Nursing');
    $out = [];
    foreach ($nursingCourses as $cid => $entry) {
        $periods = $entry['periods'] ?? [];
        $out[$cid] = [
            'course_code' => $entry['course_code'],
            'label' => $entry['display_name'],
            'full_title' => $entry['course_name'],
            'duration' => $entry['duration_label'],
            'duration_numeric' => $entry['duration_numeric'],
            'authority_type' => $entry['authority_type'],
            'authority_full' => $entry['authority_full'],
            'authority_short' => $entry['authority_short'],
            'authority_display' => $entry['authority_display'],
            'academic_structure' => $entry['academic_structure'],
            'frontend_route' => $entry['frontend_route'],
            'periods' => $periods,
            'legacy_periods' => $entry['legacy_periods'] ?? [],
            'specializations' => $entry['specializations'] ?? [],
        ];
    }
    return $out;
}

function nd_activity_categories(): array
{
    return [
        'Academic Activities',
        'Workshops',
        'Seminars',
        'Cultural Events',
        'Sports Activities',
        'Industrial Visits',
        'Healthcare Camps',
        'Nursing Practical Activities',
        'Student Achievements',
        'College Celebrations',
        'Other Activities',
    ];
}

function nd_activity_departments(): array
{
    return ['BCA', 'Nursing', 'College-wide'];
}

function nd_principal_departments(): array
{
    return [
        'Nursing & B.C.A. (Both Wings)',
        'B.C.A. Department',
        'Nursing Department',
    ];
}

function nd_principal_media_url(string $id, string $storedFilename): string
{
    return page_url('api/media.php?type=principal&id=' . rawurlencode($id) . '&file=' . rawurlencode($storedFilename));
}

function nd_subject_categories(): array
{
    return [
        'Major' => 'Major',
        'Minor' => 'Minor',
        'Major Core' => 'Major Core',
        'Major Elective' => 'Major Elective',
        'Minor Elective' => 'Minor Elective',
        'Core Course' => 'Core Course',
        'Elective Course' => 'Elective Course',
        'Multidisciplinary Course (MDC)' => 'Multidisciplinary Course (MDC)',
        'Interdisciplinary Course (IDC)' => 'Interdisciplinary Course (IDC)',
        'Ability Enhancement Course (AEC)' => 'Ability Enhancement Course (AEC)',
        'Skill Enhancement Course (SEC)' => 'Skill Enhancement Course (SEC)',
        'Value Added Course (VAC)' => 'Value Added Course (VAC)',
        'Discipline Specific Course (DSC)' => 'Discipline Specific Course (DSC)',
        'Discipline Specific Elective (DSE)' => 'Discipline Specific Elective (DSE)',
        'Generic Elective (GE)' => 'Generic Elective (GE)',
        'Foundation Course' => 'Foundation Course',
        'Vocational Course' => 'Vocational Course',
        'Internship' => 'Internship',
        'Project Work' => 'Project Work',
        'Dissertation' => 'Dissertation',
        'Research Methodology' => 'Research Methodology',
        'Other' => 'Other',
    ];
}

function nd_delivery_modes(): array
{
    return [
        'Theory' => 'Theory',
        'Practical' => 'Practical',
        'Theory & Practical' => 'Theory & Practical',
        'Clinical / Field' => 'Clinical / Field',
        'Project / Viva' => 'Project / Viva',
        'Other' => 'Other',
    ];
}

function nd_syllabus_media_url(string $id, string $mode = 'preview'): string
{
    $cleanMode = ($mode === 'download') ? 'download' : 'preview';
    return page_url('api/media.php?type=syllabus&id=' . rawurlencode($id) . '&mode=' . $cleanMode);
}

function nd_activity_media_url(string $activityId, string $storedFilename): string
{
    return page_url('api/media.php?type=activity&id=' . rawurlencode($activityId) . '&file=' . rawurlencode($storedFilename));
}

function nd_get_published_bca_syllabus(?string $semesterKey = null): array
{
    return getPublishedSyllabus('BCA', 'bca', $semesterKey);
}

function nd_get_published_nursing_syllabus(string $courseSlug, ?string $period = null, ?string $specialization = null): array
{
    $rows = getPublishedSyllabus('Nursing', $courseSlug, $period, $specialization);
    if (!empty($rows) || !function_exists('nd_content_read_module')) {
        return $rows;
    }
    // Production fallback: read published multi-module snapshot when storage/syllabus.json is empty/absent
    $mod = nd_content_read_module('nursing');
    $docs = is_array($mod['courses'][$courseSlug]['documents'] ?? null) ? $mod['courses'][$courseSlug]['documents'] : [];
    if (empty($docs)) {
        return [];
    }
    return array_values(array_filter($docs, static function (array $rec) use ($period, $specialization): bool {
        if ($period !== null && $period !== '' && $period !== 'all' && ($rec['year_semester'] ?? '') !== $period) {
            return false;
        }
        if ($specialization !== null && $specialization !== '' && $specialization !== 'all' && ($rec['specialization'] ?? '') !== $specialization) {
            return false;
        }
        return true;
    }));
}

function nd_get_published_activities(?string $department = null, ?string $nursingCourse = null, ?string $category = null): array
{
    $all = nd_activity_records($department, $nursingCourse, true);
    if (empty($all) && function_exists('nd_content_read_module')) {
        $mod = nd_content_read_module('activities');
        $pub = is_array($mod['records'] ?? null) ? $mod['records'] : [];
        $all = array_values(array_filter($pub, static function ($rec) use ($department, $nursingCourse): bool {
            if (!is_array($rec)) {
                return false;
            }
            if ($department !== null && $department !== '' && $department !== 'all') {
                $rd = (string) ($rec['department'] ?? '');
                if ($rd !== $department && $rd !== 'College-wide') {
                    return false;
                }
            }
            if ($nursingCourse !== null && $nursingCourse !== '') {
                $rc = (string) ($rec['nursing_course'] ?? '');
                if ($rc !== $nursingCourse && $rc !== '') {
                    return false;
                }
            }
            return true;
        }));
    }
    if ($category === null || $category === '' || $category === 'all') {
        return $all;
    }
    return array_values(array_filter($all, static fn(array $r): bool => ($r['category'] ?? '') === $category));
}

function nd_activity_cover_image(array $activity): ?array
{
    $images = is_array($activity['images'] ?? null) ? $activity['images'] : [];
    $coverFile = (string) ($activity['cover_image'] ?? '');
    foreach ($images as $img) {
        if (($img['stored_filename'] ?? '') === $coverFile) {
            return $img;
        }
    }
    return $images[0] ?? null;
}

function nd_dashboard_stats(): array
{
    $allSyllabi = nd_syllabus_records();
    $bcaSyllabi = array_values(array_filter($allSyllabi, static fn(array $r): bool => ($r['department'] ?? '') === 'BCA'));
    $nursingSyllabi = array_values(array_filter($allSyllabi, static fn(array $r): bool => ($r['department'] ?? '') === 'Nursing'));
    $activities = nd_activity_records();
    $imageCount = 0;
    foreach ($activities as $act) {
        $imgs = is_array($act['images'] ?? null) ? $act['images'] : [];
        $imageCount += count($imgs);
    }

    return [
        'total_syllabus' => count($allSyllabi),
        'total_bca_syllabus' => count($bcaSyllabi),
        'total_nursing_syllabus' => count($nursingSyllabi),
        'total_activities' => count($activities),
        'total_activity_images' => $imageCount,
        'recent_syllabus' => array_slice($allSyllabi, 0, 5),
        'recent_activities' => array_slice($activities, 0, 5),
    ];
}

/**
 * Reusable academic Under Maintenance empty-state box matching Section 9 specification.
 */
function nd_render_maintenance_state(string $kind = 'syllabus', string $contextBadge = '', string $customDesc = ''): void
{
    $heading = $kind === 'activity' ? 'Under Maintenance' : 'Syllabus Under Maintenance';
    $message = $customDesc !== ''
        ? $customDesc
        : ($kind === 'activity'
            ? 'We are currently updating our activity gallery. New activities and photographs will be available soon.'
            : 'Syllabus is currently being updated. Please check again later.');
    ?>
    <div class="nd-maintenance-card" role="status" aria-live="polite" data-animate="fade-up">
      <div class="nd-maintenance-card__icon" aria-hidden="true">
        <?php if ($kind === 'activity'): ?>
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
        <?php else: ?>
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
        <?php endif; ?>
      </div>
      <?php if ($contextBadge !== ''): ?>
        <span class="placeholder-tag" style="margin-bottom:0.65rem;"><?= esc($contextBadge) ?></span>
      <?php endif; ?>
      <h3 class="nd-maintenance-card__title"><?= esc($heading) ?></h3>
      <p class="nd-maintenance-card__desc"><?= esc($message) ?></p>
    </div>
    <?php
}
