<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Multi-Module Versioned Public Release Exporter
 * Writes data/releases/v<N>/<module>.json + data/manifest.json atomically,
 * AND keeps legacy data/bca/manifest.json + repository-v<N>.json synchronized.
 */

require_once dirname(__DIR__) . '/includes/storage-helper.php';
require_once __DIR__ . '/sync-config.php';
require_once __DIR__ . '/validator.php';
require_once __DIR__ . '/modules/home.php';
require_once __DIR__ . '/modules/bca.php';
require_once __DIR__ . '/modules/nursing.php';
require_once __DIR__ . '/modules/faculty.php';
require_once __DIR__ . '/modules/principal.php';
require_once __DIR__ . '/modules/activities.php';
require_once __DIR__ . '/modules/notices.php';
require_once __DIR__ . '/modules/settings.php';

function nd_sync_all_module_names(): array
{
    return ['home', 'bca', 'nursing', 'faculty', 'principal', 'activities', 'notices', 'settings'];
}

function nd_sync_releases_dir(): string
{
    return BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'releases';
}

function nd_sync_next_release_version(): int
{
    $max = 0;
    $siteMan = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'manifest.json';
    if (@is_file($siteMan)) {
        $m = json_decode((string) @file_get_contents($siteMan), true);
        if (is_array($m)) {
            $max = max($max, (int) ($m['version'] ?? 0));
        }
    }
    $bcaMan = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca' . DIRECTORY_SEPARATOR . 'manifest.json';
    if (@is_file($bcaMan)) {
        $m = json_decode((string) @file_get_contents($bcaMan), true);
        if (is_array($m)) {
            $max = max($max, (int) ($m['version'] ?? 0));
        }
    }
    $q = nd_storage_read_json('sync_queue.json');
    $st = nd_storage_read_json('sync_state.json');
    $max = max($max, (int) ($q['latest_version'] ?? 0), (int) ($st['local_version'] ?? 0), (int) ($st['published_version'] ?? 0));
    return $max + 1;
}

function nd_sync_export_release(?int $forcedVersion = null, array $changedModules = []): array
{
    $cfg = nd_sync_config();
    $version = ($forcedVersion !== null && $forcedVersion > 0) ? $forcedVersion : nd_sync_next_release_version();
    $now = gmdate('c');

    $relDir = nd_sync_releases_dir() . DIRECTORY_SEPARATOR . 'v' . $version;
    if (!@is_dir($relDir)) {
        @mkdir($relDir, 0755, true);
    }

    $exporters = [
        'home' => static fn(): array => nd_sync_export_module_home(),
        'bca' => static fn(): array => nd_sync_export_module_bca($version),
        'nursing' => static fn(): array => nd_sync_export_module_nursing(),
        'faculty' => static fn(): array => nd_sync_export_module_faculty(),
        'principal' => static fn(): array => nd_sync_export_module_principal(),
        'activities' => static fn(): array => nd_sync_export_module_activities(),
        'notices' => static fn(): array => nd_sync_export_module_notices(),
        'settings' => static fn(): array => nd_sync_export_module_settings(),
    ];

    $modulePayloads = [];
    $moduleHashes = [];
    $moduleFiles = [];
    $allFilesByRel = [];

    foreach ($exporters as $modName => $fn) {
        $res = $fn();
        $data = is_array($res['data'] ?? null) ? $res['data'] : [];
        $files = is_array($res['files'] ?? null) ? $res['files'] : [];
        $modulePayloads[$modName] = $data;
        $hash = substr(hash('sha256', (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)), 0, 16);
        $moduleHashes[$modName] = $hash;
        $moduleFiles[$modName] = 'data/releases/v' . $version . '/' . $modName . '.json';
        foreach ($files as $f) {
            if (is_array($f) && !empty($f['relative_path'])) {
                $allFilesByRel[(string) $f['relative_path']] = $f;
            }
        }
    }

    // Determine changed modules vs previous data/manifest.json
    $prevManifestPath = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'manifest.json';
    $prevModules = [];
    if (@is_file($prevManifestPath)) {
        $pm = json_decode((string) @file_get_contents($prevManifestPath), true);
        if (is_array($pm) && is_array($pm['modules'] ?? null)) {
            $prevModules = $pm['modules'];
        }
    }

    $detectedChanged = [];
    foreach ($moduleHashes as $modName => $hash) {
        $prevHash = (string) ($prevModules[$modName]['hash'] ?? '');
        if ($prevHash !== $hash) {
            $detectedChanged[] = $modName;
        }
    }
    if (empty($detectedChanged) && !empty($changedModules)) {
        $detectedChanged = array_values(array_unique(array_intersect($changedModules, nd_sync_all_module_names())));
    }
    if (empty($detectedChanged) && empty($prevModules)) {
        $detectedChanged = nd_sync_all_module_names();
    }

    $modulesMeta = [];
    foreach ($moduleHashes as $modName => $hash) {
        $prevVer = (int) ($prevModules[$modName]['version'] ?? 0);
        $modulesMeta[$modName] = [
            'version' => in_array($modName, $detectedChanged, true) ? $version : ($prevVer > 0 ? $prevVer : $version),
            'hash' => $hash,
            'file' => 'releases/v' . $version . '/' . $modName . '.json',
        ];
    }

    $overallHash = substr(hash('sha256', (string) json_encode($moduleHashes)), 0, 16);
    $fileRefsOut = [];
    foreach ($allFilesByRel as $rel => $f) {
        $fileRefsOut[] = [
            'path' => $rel,
            'sha256' => (string) ($f['sha256'] ?? ''),
            'size' => (int) ($f['size'] ?? 0),
        ];
    }

    $manifest = [
        'version' => $version,
        'published_at' => $now,
        'release_dir' => 'releases/v' . $version,
        'content_hash' => $overallHash,
        'changed_modules' => $detectedChanged,
        'modules' => $modulesMeta,
        'files_count' => count($fileRefsOut),
        'websocket_url' => (string) ($cfg['websocket_url'] ?? ''),
        'poll_interval' => max(10, min(300, (int) ($cfg['poll_interval'] ?? 30))),
    ];

    // Validate BEFORE writing manifest
    $validation = nd_sync_validate_release($manifest, $modulePayloads, array_values($allFilesByRel));
    if (empty($validation['ok'])) {
        return [
            'ok' => false,
            'error' => implode(' ', $validation['errors']),
            'errors' => $validation['errors'],
            'warnings' => $validation['warnings'],
            'version' => $version,
        ];
    }

    // Write each versioned module snapshot atomically
    $writtenJsonFiles = [];
    foreach ($modulePayloads as $modName => $payload) {
        $target = $relDir . DIRECTORY_SEPARATOR . $modName . '.json';
        if (!nd_storage_write_atomic($target, $payload)) {
            return ['ok' => false, 'error' => "Failed to write module snapshot: {$modName}.json"];
        }
        $writtenJsonFiles[] = [
            'relative_path' => 'data/releases/v' . $version . '/' . $modName . '.json',
            'local_path' => $target,
            'size' => (int) @filesize($target),
            'sha256' => (string) @hash_file('sha256', $target),
        ];
    }

    // Write site-wide data/manifest.json atomically
    if (!nd_storage_write_atomic($prevManifestPath, $manifest)) {
        return ['ok' => false, 'error' => 'Failed to write site-wide data/manifest.json.'];
    }

    // Keep backwards-compatible data/bca/manifest.json + repository-v<N>.json synced
    $bcaRes = nd_bca_write_local_snapshot($version, (int) $manifest['poll_interval']);

    // Keep newest 5 release directories under data/releases/
    $allRelDirs = glob(nd_sync_releases_dir() . DIRECTORY_SEPARATOR . 'v*', GLOB_ONLYDIR) ?: [];
    if (count($allRelDirs) > 5) {
        usort($allRelDirs, static function (string $a, string $b): int {
            $va = (int) ltrim(basename($a), 'v');
            $vb = (int) ltrim(basename($b), 'v');
            return $vb <=> $va;
        });
        foreach (array_slice($allRelDirs, 5) as $staleDir) {
            if (basename($staleDir) === 'v' . $version) {
                continue;
            }
            foreach (glob($staleDir . DIRECTORY_SEPARATOR . '*') ?: [] as $sf) {
                @unlink($sf);
            }
            @rmdir($staleDir);
        }
    }

    return [
        'ok' => true,
        'version' => $version,
        'manifest' => $manifest,
        'manifest_path' => $prevManifestPath,
        'release_json_files' => $writtenJsonFiles,
        'referenced_files' => array_values($allFilesByRel),
        'changed_modules' => $detectedChanged,
        'bca_legacy_export' => !empty($bcaRes['ok']) ? $bcaRes : null,
        'warnings' => $validation['warnings'],
    ];
}
