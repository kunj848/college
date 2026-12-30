<?php
declare(strict_types=1);

/**
 * Public Module Exporter: Nursing Department Syllabus & PDFs
 * Exports published syllabus PDFs across ANM, GNM, P.B.B.Sc., B.Sc., and M.Sc. Nursing.
 */

require_once dirname(__DIR__, 2) . '/includes/dynamic-content.php';
require_once dirname(__DIR__, 2) . '/includes/upload-helper.php';

function nd_sync_export_module_nursing(): array
{
    $catalog = nd_nursing_course_catalog();
    $coursesOut = [];
    $files = [];
    $totalDocs = 0;

    foreach ($catalog as $slug => $meta) {
        $records = nd_get_published_nursing_syllabus($slug);
        $docs = [];
        foreach ($records as $rec) {
            if (($rec['status'] ?? '') !== 'published') {
                continue;
            }
            $rel = ltrim(str_replace('\\', '/', (string) ($rec['relative_path'] ?? '')), '/');
            $safeRel = '';
            $sha = '';
            $shortHash = '';
            $size = (int) ($rec['file_size'] ?? 0);
            if (preg_match('#^uploads/syllabus/nursing/([A-Za-z0-9._\-]+\.pdf)$#i', $rel, $m)) {
                $abs = nd_upload_resolve_safe($rel);
                if ($abs !== null && @is_file($abs)) {
                    $safeRel = 'uploads/syllabus/nursing/' . $m[1];
                    $sha = (string) @hash_file('sha256', $abs);
                    $shortHash = substr($sha, 0, 8);
                    $size = (int) @filesize($abs);
                    $files[$safeRel] = [
                        'module' => 'nursing',
                        'relative_path' => $safeRel,
                        'stored_filename' => $m[1],
                        'local_path' => $abs,
                        'size' => $size,
                        'sha256' => $sha,
                        'file_hash' => $shortHash,
                    ];
                }
            }

            $docs[] = [
                'id' => (string) ($rec['id'] ?? ''),
                'course_id' => $slug,
                'course_display' => (string) ($rec['course_display'] ?? $meta['label']),
                'authority_short' => (string) ($rec['authority_short'] ?? $meta['authority_short']),
                'year_semester' => (string) ($rec['year_semester'] ?? ''),
                'period_label' => (string) ($rec['period_label'] ?? ''),
                'specialization' => (string) ($rec['specialization'] ?? ''),
                'academic_year' => (string) ($rec['academic_year'] ?? ''),
                'syllabus_title' => (string) ($rec['syllabus_title'] ?? ''),
                'subject_code' => (string) ($rec['subject_code'] ?? ''),
                'subject_name' => (string) ($rec['subject_name'] ?? ''),
                'description' => !empty($rec['subject_description']) ? (string) $rec['subject_description'] : (string) ($rec['description'] ?? ''),
                'original_filename' => (string) ($rec['original_filename'] ?? 'syllabus.pdf'),
                'stored_filename' => $safeRel !== '' ? basename($safeRel) : '',
                'relative_path' => $safeRel,
                'file_size' => $size,
                'file_size_label' => (string) ($rec['file_size_label'] ?? nd_format_bytes($size)),
                'file_hash' => $shortHash,
                'updated_at' => (string) ($rec['updated_at'] ?? $rec['uploaded_at'] ?? ''),
            ];
            $totalDocs++;
        }

        $coursesOut[$slug] = [
            'course_id' => $slug,
            'label' => (string) ($meta['label'] ?? $slug),
            'authority_short' => (string) ($meta['authority_short'] ?? ''),
            'duration' => (string) ($meta['duration'] ?? ''),
            'count' => count($docs),
            'documents' => $docs,
        ];
    }

    return [
        'data' => [
            'department' => 'Nursing',
            'total_documents' => $totalDocs,
            'courses' => $coursesOut,
        ],
        'files' => array_values($files),
    ];
}
