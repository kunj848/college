<?php
declare(strict_types=1);

/**
 * Public Module Exporter: Safe Public Settings
 * Never exports support_email, admin credentials, or internal session config.
 */

require_once dirname(__DIR__, 2) . '/includes/storage-helper.php';
require_once dirname(__DIR__, 2) . '/includes/course-config.php';

function nd_sync_export_module_settings(): array
{
    $s = nd_storage_read_json('settings.json');
    return [
        'data' => [
            'college_name' => (string) ($s['college_name'] ?? 'N. D. Nakum Nursing & B.C.A. College'),
            'academic_year' => nd_current_academic_session(),
            'timezone' => 'Asia/Kolkata',
            'updated_at' => (string) ($s['updated_at'] ?? gmdate('c')),
        ],
        'files' => [],
    ];
}
