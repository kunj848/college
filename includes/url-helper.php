<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Reusable Environment-Aware URL Helpers
 */

require_once __DIR__ . '/environment.php';

function nd_nav_url(string $relativePath = 'index.php'): string
{
    return page_url(ltrim($relativePath, '/'));
}

function nd_asset_url(string $relativePath): string
{
    return asset(ltrim($relativePath, '/'));
}

function nd_image_url(string $relativePath): string
{
    return asset(ltrim($relativePath, '/'));
}

function nd_document_url(string $relativePath): string
{
    return asset(ltrim($relativePath, '/'));
}

function nd_repository_url(string $relativePath = 'data/bca/manifest.json'): string
{
    return page_url(ltrim($relativePath, '/'));
}

function nd_site_manifest_url(): string
{
    return page_url('data/manifest.json');
}

function nd_canonical_url(string $scriptFile = 'index.php'): string
{
    $base = nd_public_base_url();
    $clean = basename($scriptFile);
    if ($clean === '' || $clean === 'index.php') {
        return $base . '/';
    }
    return $base . '/' . $clean;
}
