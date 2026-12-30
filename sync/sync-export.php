<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Versioned Public BCA Snapshot Exporter
 * Builds and validates data/bca/repository-v<N>.json and manifest.json.
 */

require_once dirname(__DIR__) . '/includes/repository-functions.php';
require_once __DIR__ . '/sync-config.php';
require_once __DIR__ . '/sync-validator.php';

function nd_sync_export_bca_snapshot(?int $forcedVersion = null): array
{
    $cfg = nd_sync_config();
    $pollInterval = (int) ($cfg['poll_interval'] ?? 30);

    $writeRes = nd_bca_write_local_snapshot($forcedVersion, $pollInterval);
    if (empty($writeRes['ok'])) {
        return [
            'ok' => false,
            'error' => (string) ($writeRes['error'] ?? 'Failed to export BCA snapshot.'),
            'errors' => [(string) ($writeRes['error'] ?? 'Failed to export BCA snapshot.')],
        ];
    }

    $validation = nd_sync_validate_snapshot(
        is_array($writeRes['snapshot'] ?? null) ? $writeRes['snapshot'] : [],
        is_array($writeRes['referenced_files'] ?? null) ? $writeRes['referenced_files'] : []
    );

    if (empty($validation['ok'])) {
        return [
            'ok' => false,
            'error' => implode(' ', $validation['errors']),
            'errors' => $validation['errors'],
            'warnings' => $validation['warnings'],
            'version' => (int) ($writeRes['version'] ?? 0),
        ];
    }

    $writeRes['warnings'] = $validation['warnings'];
    return $writeRes;
}
