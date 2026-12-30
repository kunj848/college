<?php
declare(strict_types=1);

/**
 * Public Module Exporter: Campus Activities, Events & Gallery Photos
 * Strictly exports published activities and approved images.
 */

require_once dirname(__DIR__, 2) . '/includes/storage-helper.php';
require_once dirname(__DIR__, 2) . '/includes/upload-helper.php';

function nd_sync_export_module_activities(): array
{
    $records = nd_activity_records(null, null, true);
    $out = [];
    $files = [];

    foreach ($records as $act) {
        if (($act['status'] ?? '') !== 'published') {
            continue;
        }
        $cleanImages = [];
        foreach (($act['images'] ?? []) as $img) {
            if (!is_array($img)) {
                continue;
            }
            $rel = ltrim(str_replace('\\', '/', (string) ($img['relative_path'] ?? '')), '/');
            if (!preg_match('#^uploads/activities/([A-Za-z0-9._\-]+\.(?:jpg|jpeg|png|webp))$#i', $rel, $m)) {
                continue;
            }
            $abs = nd_upload_resolve_safe($rel);
            if ($abs === null || !@is_file($abs)) {
                continue;
            }
            $safeRel = 'uploads/activities/' . $m[1];
            $sha = (string) @hash_file('sha256', $abs);
            $shortHash = substr($sha, 0, 8);
            $files[$safeRel] = [
                'module' => 'activities',
                'relative_path' => $safeRel,
                'stored_filename' => $m[1],
                'local_path' => $abs,
                'size' => (int) @filesize($abs),
                'sha256' => $sha,
                'file_hash' => $shortHash,
            ];
            $cleanImages[] = [
                'stored_filename' => $m[1],
                'relative_path' => $safeRel,
                'mime_type' => (string) ($img['mime_type'] ?? 'image/jpeg'),
                'width' => (int) ($img['width'] ?? 0),
                'height' => (int) ($img['height'] ?? 0),
                'file_hash' => $shortHash,
            ];
        }

        $out[] = [
            'id' => (string) ($act['id'] ?? ''),
            'title' => (string) ($act['title'] ?? ''),
            'department' => (string) ($act['department'] ?? 'College-wide'),
            'nursing_course' => (string) ($act['nursing_course'] ?? ''),
            'category' => (string) ($act['category'] ?? ''),
            'activity_date' => (string) ($act['activity_date'] ?? ''),
            'academic_year' => (string) ($act['academic_year'] ?? ''),
            'location' => (string) ($act['location'] ?? ''),
            'short_description' => (string) ($act['short_description'] ?? ''),
            'detailed_description' => (string) ($act['detailed_description'] ?? ''),
            'cover_image' => (string) ($act['cover_image'] ?? ''),
            'images' => $cleanImages,
            'updated_at' => (string) ($act['updated_at'] ?? ''),
        ];
    }

    return [
        'data' => [
            'total' => count($out),
            'records' => $out,
        ],
        'files' => array_values($files),
    ];
}
