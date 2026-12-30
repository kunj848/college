<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Live Content Section Attribute Helper (preserves existing markup & animations)
 */

require_once __DIR__ . '/content-reader.php';

function nd_live_section_attrs(string $moduleName): string
{
    $cleanMod = preg_replace('/[^a-z0-9_\-]/i', '', strtolower($moduleName)) ?: 'home';
    $ver = nd_content_release_version();
    return 'data-live-module="' . esc($cleanMod) . '" data-live-version="' . $ver . '"';
}
