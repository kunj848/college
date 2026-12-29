<?php
declare(strict_types=1);

/**
 * Nakum Admin Pro — Cross-Device Sync Heartbeat & Global Search API
 * Requires authenticated admin session. Returns strict JSON with no-store headers.
 */
require_once dirname(__DIR__) . '/admin/includes/auth.php';
require_once dirname(__DIR__) . '/includes/course-config.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$auth = nd_require_admin_json();
$action = strtolower(trim((string) ($_GET['action'] ?? 'heartbeat')));

$syllabi = nd_syllabus_records();
$activities = nd_activity_records();
$auditStore = nd_storage_read_json('audit_logs.json');
$auditCount = count(is_array($auditStore['logs'] ?? null) ? $auditStore['logs'] : []);

if ($action === 'heartbeat') {
    $publishedSyl = 0;
    $draftSyl = 0;
    $bcaSyl = 0;
    $nursingSyl = 0;
    foreach ($syllabi as $rec) {
        if (($rec['status'] ?? 'published') === 'published') {
            $publishedSyl++;
        } else {
            $draftSyl++;
        }
        $dept = strtoupper((string) ($rec['department'] ?? ''));
        if ($dept === 'BCA') {
            $bcaSyl++;
        } elseif ($dept === 'NURSING') {
            $nursingSyl++;
        }
    }

    $activityPhotos = 0;
    foreach ($activities as $act) {
        $imgs = is_array($act['images'] ?? null) ? $act['images'] : [];
        $activityPhotos += count($imgs);
    }

    $counts = [
        'syllabi' => count($syllabi),
        'published_syllabi' => $publishedSyl,
        'draft_syllabi' => $draftSyl,
        'bca_syllabi' => $bcaSyl,
        'nursing_syllabi' => $nursingSyl,
        'activities' => count($activities),
        'activity_photos' => $activityPhotos,
        'audit_logs' => $auditCount,
    ];

    $stateHash = hash('sha256', json_encode([
        'counts' => $counts,
        'syl_updated' => $syllabi[0]['updated_at'] ?? ($syllabi[0]['created_at'] ?? ''),
        'act_updated' => $activities[0]['updated_at'] ?? ($activities[0]['created_at'] ?? ''),
        'latest_audit' => $auditStore['logs'][0]['id'] ?? '',
    ]));

    nd_admin_json_exit(200, [
        'ok' => true,
        'server_time' => gmdate('c'),
        'academic_year' => nd_current_academic_session(),
        'user' => [
            'username' => (string) ($auth['username'] ?? ''),
            'role' => (string) ($auth['role'] ?? ''),
        ],
        'counts' => $counts,
        'state_hash' => substr($stateHash, 0, 16),
    ]);
}

if ($action === 'search') {
    $q = trim((string) ($_GET['q'] ?? ''));
    $qLower = function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q);
    $matches = static function (string $haystack) use ($qLower): bool {
        if ($qLower === '') {
            return true;
        }
        $h = function_exists('mb_strtolower') ? mb_strtolower($haystack, 'UTF-8') : strtolower($haystack);
        return strpos($h, $qLower) !== false;
    };

    $results = [];

    // 1. Admin modules (filtered by RBAC permission)
    $modules = [
        ['title' => 'Overview Dashboard', 'subtitle' => 'KPIs, charts & recent audit logs', 'url' => nd_admin_url('dashboard.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'Departments', 'subtitle' => 'BCA & Nursing departmental hub', 'url' => nd_admin_url('departments.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'Courses Catalog', 'subtitle' => 'BCA, ANM, GNM, B.Sc., P.B.B.Sc., M.Sc.', 'url' => nd_admin_url('courses.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'Academic Years', 'subtitle' => 'Dynamic 3-year session engine', 'url' => nd_admin_url('academic-years.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'Subjects Catalog', 'subtitle' => 'All indexed curriculum subjects', 'url' => nd_admin_url('subjects.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'All Syllabus', 'subtitle' => 'Unified syllabus manager', 'url' => nd_admin_url('syllabus.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'BCA Syllabus Manager', 'subtitle' => 'Upload multi-PDF semester syllabi', 'url' => nd_admin_url('bca-syllabus.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'Nursing Syllabus Manager', 'subtitle' => 'GNC & MKBU year-wise syllabi', 'url' => nd_admin_url('nursing-syllabus.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'Activities & Events', 'subtitle' => 'Manage campus events & gallery', 'url' => nd_admin_url('activities.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'Media Library', 'subtitle' => 'Uploaded photos & document assets', 'url' => nd_admin_url('media.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'Uploaded Documents', 'subtitle' => 'Search all syllabus PDFs', 'url' => nd_admin_url('documents.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'Reports & Export', 'subtitle' => 'Coverage metrics & CSV downloads', 'url' => nd_admin_url('reports.php'), 'group' => 'Navigation', 'perm' => 'view_reports'],
        ['title' => 'Users & Roles', 'subtitle' => '5-role RBAC user management', 'url' => nd_admin_url('users.php'), 'group' => 'Navigation', 'perm' => 'manage_users'],
        ['title' => 'Security & Devices', 'subtitle' => 'Trusted devices & audit trail', 'url' => nd_admin_url('security.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
        ['title' => 'System Settings', 'subtitle' => 'Theme, password, PWA & storage', 'url' => nd_admin_url('settings.php'), 'group' => 'Navigation', 'perm' => 'view_dashboard'],
    ];

    foreach ($modules as $m) {
        if (!nd_admin_can($m['perm'])) {
            continue;
        }
        if ($matches($m['title'] . ' ' . $m['subtitle'])) {
            $results[] = [
                'group' => $m['group'],
                'title' => $m['title'],
                'subtitle' => $m['subtitle'],
                'url' => $m['url'],
            ];
        }
    }

    // 2. Courses
    if ($qLower !== '') {
        foreach (getDepartmentCourses(null) as $code => $c) {
            $text = $code . ' ' . ($c['display_name'] ?? '') . ' ' . ($c['course_name'] ?? '') . ' ' . ($c['authority_short'] ?? '') . ' ' . ($c['department'] ?? '');
            if ($matches($text)) {
                $results[] = [
                    'group' => 'Courses',
                    'title' => ($c['display_name'] ?? $code) . ' — ' . ($c['course_name'] ?? $code),
                    'subtitle' => ($c['authority_short'] ?? '') . ' • ' . ($c['duration_label'] ?? ''),
                    'url' => nd_admin_url('courses.php?q=' . rawurlencode((string) ($c['display_name'] ?? $code))),
                ];
            }
        }
    }

    // 3. Academic years
    if ($qLower !== '') {
        foreach (nd_dynamic_academic_years() as $yKey => $yLabel) {
            if ($matches($yKey . ' ' . $yLabel)) {
                $results[] = [
                    'group' => 'Academic Years',
                    'title' => 'Session ' . $yLabel,
                    'subtitle' => ($yKey === nd_current_academic_session()) ? 'Current active session' : 'Upcoming academic session',
                    'url' => nd_admin_url('syllabus.php?ay=' . rawurlencode($yKey)),
                ];
            }
        }
    }

    // 4. Syllabus records (capped at 10)
    $sylHits = 0;
    foreach ($syllabi as $rec) {
        if ($sylHits >= 10) {
            break;
        }
        $hay = implode(' ', [
            (string) ($rec['title'] ?? ''),
            (string) ($rec['course_code'] ?? ''),
            (string) ($rec['subject_code'] ?? ''),
            (string) ($rec['subject_name'] ?? ''),
            (string) ($rec['department'] ?? ''),
            (string) ($rec['period_label'] ?? ''),
            (string) ($rec['academic_year'] ?? ''),
        ]);
        if ($qLower !== '' && !$matches($hay)) {
            continue;
        }
        $dept = strtoupper((string) ($rec['department'] ?? 'BCA'));
        $results[] = [
            'group' => 'Syllabus',
            'title' => (string) ($rec['title'] ?? $rec['subject_name'] ?? 'Syllabus PDF'),
            'subtitle' => $dept . ' • ' . ($rec['period_label'] ?? '') . ' • ' . ($rec['academic_year'] ?? ''),
            'url' => nd_admin_url('documents.php?q=' . rawurlencode((string) ($rec['subject_code'] ?: ($rec['title'] ?? '')))),
        ];
        $sylHits++;
    }

    // 5. Activities (capped at 6)
    $actHits = 0;
    foreach ($activities as $act) {
        if ($actHits >= 6) {
            break;
        }
        $hay = implode(' ', [
            (string) ($act['title'] ?? ''),
            (string) ($act['category'] ?? ''),
            (string) ($act['department'] ?? ''),
            (string) ($act['location'] ?? ''),
        ]);
        if ($qLower !== '' && !$matches($hay)) {
            continue;
        }
        $results[] = [
            'group' => 'Activities',
            'title' => (string) ($act['title'] ?? 'Campus Activity'),
            'subtitle' => ($act['category'] ?? 'Event') . ' • ' . ($act['event_date'] ?? ''),
            'url' => nd_admin_url('activities.php?q=' . rawurlencode((string) ($act['title'] ?? ''))),
        ];
        $actHits++;
    }

    nd_admin_json_exit(200, [
        'ok' => true,
        'query' => $q,
        'total' => count($results),
        'results' => array_slice($results, 0, 28),
    ]);
}

nd_admin_json_exit(400, ['ok' => false, 'message' => 'Unsupported sync action.']);
