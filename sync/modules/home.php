<?php
declare(strict_types=1);

/**
 * Public Module Exporter: Home & Institute Identity
 * Exports college info, branding, contact, stats, and approved course fees.
 */

require_once dirname(__DIR__, 2) . '/includes/storage-helper.php';

function nd_sync_export_module_home(): array
{
    $readJson = static function (string $file): array {
        $p = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . $file;
        if (!@is_file($p)) {
            return [];
        }
        $dec = json_decode((string) @file_get_contents($p), true);
        return is_array($dec) ? $dec : [];
    };

    $info = $readJson('college-info.json');
    $fees = $readJson('course-fees.json');
    $settings = nd_storage_read_json('settings.json');

    return [
        'data' => [
            'college_name' => (string) ($settings['college_name'] ?? ($info['institution']['name'] ?? 'N.D. Nakum Nursing & B.C.A. College')),
            'institution' => is_array($info['institution'] ?? null) ? $info['institution'] : [],
            'contact' => is_array($info['contact'] ?? null) ? $info['contact'] : [],
            'stats' => is_array($info['stats_placeholders'] ?? null) ? $info['stats_placeholders'] : [],
            'course_fees' => $fees,
        ],
        'files' => [],
    ];
}
