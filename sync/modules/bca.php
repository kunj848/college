<?php
declare(strict_types=1);

/**
 * Public Module Exporter: B.C.A. Department Syllabus & PDFs
 * Strictly exports published BCA records only.
 */

require_once dirname(__DIR__, 2) . '/includes/repository-functions.php';

function nd_sync_export_module_bca(int $version = 1): array
{
    $built = nd_bca_build_public_snapshot($version);
    return [
        'data' => $built['snapshot'],
        'files' => $built['referenced_files'],
    ];
}
