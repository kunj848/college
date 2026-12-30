<?php
declare(strict_types=1);

/**
 * Public Module Exporter: Principal's Desk
 * Exports only published Principal's Desk profiles and approved portrait photos.
 */

require_once dirname(__DIR__, 2) . '/includes/storage-helper.php';
require_once dirname(__DIR__, 2) . '/includes/upload-helper.php';

function nd_sync_export_module_principal(): array
{
    $records = nd_principal_records(true);
    $out = [];
    $files = [];

    foreach ($records as $rec) {
        if (($rec['status'] ?? '') !== 'published') {
            continue;
        }
        $imgData = null;
        if (is_array($rec['image'] ?? null) && !empty($rec['image']['relative_path'])) {
            $rel = ltrim(str_replace('\\', '/', (string) $rec['image']['relative_path']), '/');
            if (preg_match('#^uploads/principal/([A-Za-z0-9._\-]+\.(?:jpg|jpeg|png|webp))$#i', $rel, $m)) {
                $abs = nd_upload_resolve_safe($rel);
                if ($abs !== null && @is_file($abs)) {
                    $safeRel = 'uploads/principal/' . $m[1];
                    $sha = (string) @hash_file('sha256', $abs);
                    $shortHash = substr($sha, 0, 8);
                    $files[$safeRel] = [
                        'module' => 'principal',
                        'relative_path' => $safeRel,
                        'stored_filename' => $m[1],
                        'local_path' => $abs,
                        'size' => (int) @filesize($abs),
                        'sha256' => $sha,
                        'file_hash' => $shortHash,
                    ];
                    $imgData = [
                        'stored_filename' => $m[1],
                        'relative_path' => $safeRel,
                        'file_hash' => $shortHash,
                    ];
                }
            }
        }

        $out[] = [
            'id' => (string) ($rec['id'] ?? ''),
            'name' => (string) ($rec['name'] ?? ''),
            'designation' => (string) ($rec['designation'] ?? ''),
            'experience' => (string) ($rec['experience'] ?? ''),
            'department' => (string) ($rec['department'] ?? ''),
            'qualification' => (string) ($rec['qualification'] ?? ''),
            'highlight_quote' => (string) ($rec['highlight_quote'] ?? ''),
            'salutation' => (string) ($rec['salutation'] ?? ''),
            'message' => (string) ($rec['message'] ?? ''),
            'signature_note' => (string) ($rec['signature_note'] ?? ''),
            'image' => $imgData,
            'updated_at' => (string) ($rec['updated_at'] ?? ''),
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
