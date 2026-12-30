<?php
declare(strict_types=1);

/**
 * Public Module Exporter: Official Notices
 */

function nd_sync_export_module_notices(): array
{
    $p = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'notices.json';
    $data = [];
    if (@is_file($p)) {
        $dec = json_decode((string) @file_get_contents($p), true);
        if (is_array($dec)) {
            $data = $dec;
        }
    }
    return [
        'data' => $data,
        'files' => [],
    ];
}
