<?php
declare(strict_types=1);

/**
 * Public Module Exporter: Faculty Directory
 * Strictly exports published, active, non-deleted, privacy-sanitized profiles.
 * Never exports mobile numbers, CGPA, nursing registration numbers, or drafts.
 */

require_once dirname(__DIR__, 2) . '/includes/faculty-functions.php';
require_once dirname(__DIR__, 2) . '/includes/upload-helper.php';

function nd_sync_export_module_faculty(): array
{
    $rawRows = nd_faculty_all([
        'status' => 'published',
        'active' => true,
        'deleted' => 'exclude',
        'sort' => 'order_asc',
    ]);

    $publicRecords = [];
    $files = [];

    foreach ($rawRows as $raw) {
        $pub = nd_faculty_public_record($raw);
        // Normalize photo URL to relative production-safe path
        $photoRel = '';
        $photoHash = '';
        if (is_array($raw['photo'] ?? null) && !empty($raw['photo']['relative_path'])) {
            $rel = ltrim(str_replace('\\', '/', (string) $raw['photo']['relative_path']), '/');
            if (preg_match('#^uploads/faculty/([A-Za-z0-9._\-]+\.(?:jpg|jpeg|png|webp))$#i', $rel, $m)) {
                $abs = nd_upload_resolve_safe($rel);
                if ($abs !== null && @is_file($abs)) {
                    $photoRel = 'uploads/faculty/' . $m[1];
                    $sha = (string) @hash_file('sha256', $abs);
                    $photoHash = substr($sha, 0, 8);
                    $files[$photoRel] = [
                        'module' => 'faculty',
                        'relative_path' => $photoRel,
                        'stored_filename' => $m[1],
                        'local_path' => $abs,
                        'size' => (int) @filesize($abs),
                        'sha256' => $sha,
                        'file_hash' => $photoHash,
                    ];
                }
            }
        }
        $pub['photo_url'] = $photoRel !== ''
            ? ('api/media.php?type=faculty&id=' . rawurlencode($pub['id']) . '&file=' . rawurlencode(basename($photoRel)) . ($photoHash !== '' ? '&v=' . $photoHash : ''))
            : '';
        $pub['photo_stored_filename'] = $photoRel !== '' ? basename($photoRel) : '';
        $pub['photo_relative_path'] = $photoRel;
        $pub['photo_hash'] = $photoHash;
        $publicRecords[] = $pub;
    }

    return [
        'data' => [
            'total' => count($publicRecords),
            'records' => $publicRecords,
        ],
        'files' => array_values($files),
    ];
}
