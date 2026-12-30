<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Production-Safe Unified Published Content Reader
 * Reads data/manifest.json + data/releases/v<N>/<module>.json with path validation.
 * Falls back cleanly to local storage/*.json when no release snapshot exists yet.
 */

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

function nd_content_read_manifest(): ?array
{
    $p = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'manifest.json';
    if (!@is_file($p)) {
        return null;
    }
    $raw = @file_get_contents($p);
    $dec = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($dec) || (int) ($dec['version'] ?? 0) < 1) {
        return null;
    }
    return $dec;
}

function nd_content_release_version(): int
{
    $m = nd_content_read_manifest();
    return $m ? (int) ($m['version'] ?? 0) : 0;
}

function nd_content_read_module(string $moduleName): ?array
{
    $allowed = ['home', 'bca', 'nursing', 'faculty', 'principal', 'activities', 'notices', 'settings'];
    $cleanMod = strtolower(trim($moduleName));
    if (!in_array($cleanMod, $allowed, true)) {
        return null;
    }
    $manifest = nd_content_read_manifest();
    if ($manifest === null) {
        return null;
    }
    $relFile = (string) ($manifest['modules'][$cleanMod]['file'] ?? '');
    if (!preg_match('#^releases/v[0-9]+/' . preg_quote($cleanMod, '#') . '\.json$#', $relFile)) {
        return null;
    }
    $abs = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relFile);
    if (!@is_file($abs)) {
        return null;
    }
    $raw = @file_get_contents($abs);
    $dec = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($dec) ? $dec : null;
}

function nd_content_has_release_for(string $moduleName): bool
{
    return nd_content_read_module($moduleName) !== null;
}
