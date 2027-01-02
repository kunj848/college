<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Pre-Deployment File Validator (Syntax, JSON, JS, CSS, PDF, Image, Size & Secret Hygiene)
 */

if (PHP_SAPI !== 'cli' && !defined('ND_ALLOW_LOCAL_DEPLOY_LIB')) {
    http_response_code(403);
    exit('Forbidden.');
}

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

require_once __DIR__ . '/deployment-manifest.php';
require_once BASE_DIR . '/sync/sync-config.php';

function nd_deploy_max_file_bytes(): int
{
    return 10 * 1024 * 1024; // InfinityFree 10 MB per-file cap
}

function nd_deploy_validate_file(string $relPath): array
{
    $norm = nd_deploy_normalize_rel($relPath);
    $cls = nd_deploy_classify_path($norm);
    if ($cls === 'blocked') {
        return ['ok' => false, 'path' => $norm, 'error' => "File blocked by deployment security manifest: {$norm}"];
    }

    $abs = BASE_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $norm);
    if (!@is_file($abs)) {
        return ['ok' => false, 'path' => $norm, 'error' => "File does not exist: {$norm}"];
    }
    if (nd_deploy_is_symlink_path($abs)) {
        return ['ok' => false, 'path' => $norm, 'error' => "Symlink or path outside project root rejected: {$norm}"];
    }

    $size = (int) @filesize($abs);
    if ($size <= 0 && !in_array(strtolower(basename($norm)), ['.gitkeep'], true)) {
        return ['ok' => false, 'path' => $norm, 'error' => "Zero-byte file rejected: {$norm}"];
    }
    if ($size > nd_deploy_max_file_bytes()) {
        $mb = round($size / 1048576, 2);
        return ['ok' => false, 'path' => $norm, 'error' => "File exceeds InfinityFree 10 MB limit ({$mb} MB): {$norm}"];
    }

    $ext = strtolower(pathinfo($norm, PATHINFO_EXTENSION));
    $phpBin = nd_sync_resolve_php_binary();

    if ($ext === 'php') {
        $out = [];
        $rc = 0;
        @exec(escapeshellarg($phpBin) . ' -l ' . escapeshellarg($abs) . ' 2>&1', $out, $rc);
        if ($rc !== 0) {
            return ['ok' => false, 'path' => $norm, 'error' => 'PHP syntax error: ' . trim(implode(' ', $out))];
        }
    }

    if ($ext === 'json') {
        $raw = (string) @file_get_contents($abs);
        json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['ok' => false, 'path' => $norm, 'error' => 'Invalid JSON: ' . json_last_error_msg()];
        }
    }

    if ($ext === 'js') {
        // Optional node --check if node exists on local system
        $nodeOut = [];
        $nodeRc = 0;
        @exec('node --check ' . escapeshellarg($abs) . ' 2>&1', $nodeOut, $nodeRc);
        $joined = trim(implode(' ', $nodeOut));
        if ($nodeRc !== 0 && stripos($joined, 'not recognized') === false && stripos($joined, 'not found') === false) {
            return ['ok' => false, 'path' => $norm, 'error' => 'JavaScript syntax error: ' . $joined];
        }
    }

    if ($ext === 'css') {
        $raw = (string) @file_get_contents($abs);
        $stripped = preg_replace('#/\*.*?\*/#s', '', $raw) ?? $raw;
        $opens = substr_count($stripped, '{');
        $closes = substr_count($stripped, '}');
        if ($opens !== $closes) {
            return ['ok' => false, 'path' => $norm, 'error' => "CSS brace mismatch ({$opens} '{' vs {$closes} '}')."];
        }
    }

    if ($ext === 'pdf') {
        $fh = @fopen($abs, 'rb');
        $magic = $fh ? (string) @fread($fh, 5) : '';
        if ($fh) {
            @fclose($fh);
        }
        if ($magic !== '%PDF-') {
            return ['ok' => false, 'path' => $norm, 'error' => 'Invalid PDF header (missing %PDF- signature).'];
        }
    }

    if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
        $info = @getimagesize($abs);
        if ($info === false) {
            return ['ok' => false, 'path' => $norm, 'error' => 'Invalid or corrupted image file.'];
        }
    }

    // Secret & forbidden local URL hygiene check on text-based deployable files
    if (in_array($ext, ['php', 'html', 'js', 'css', 'json', 'xml', 'txt'], true)) {
        $content = (string) @file_get_contents($abs);
        $isSecretTemplate = preg_match('#(^|/)[^/]*(\.example|example\.)[^/]*$#i', $norm) === 1;
        $patterns = [
            '#https?://(?:localhost|127\.0\.0\.1)(?::\d+)?#i' => 'Hardcoded localhost URL',
            '#[CD]:[/\\\\]xampp[/\\\\]htdocs#i' => 'Hardcoded Windows XAMPP path',
            '#ndnakumcollege\.rf\.gd#i' => 'Old rf.gd production domain reference',
        ];
        if (!$isSecretTemplate) {
            $patterns['#SYNC_FTPS_PASSWORD[ \t]*=[ \t]*[^<\s][^\r\n]*#i'] = 'Leaked FTPS password';
            $patterns['#SYNC_WEBHOOK_SECRET[ \t]*=[ \t]*[^<\s][^\r\n]*#i'] = 'Leaked webhook secret';
        }
        foreach ($patterns as $rx => $label) {
            if (preg_match($rx, $content, $m)) {
                return ['ok' => false, 'path' => $norm, 'error' => "{$label} detected ('{$m[0]}') in {$norm}"];
            }
        }
    }

    return [
        'ok' => true,
        'path' => $norm,
        'class' => $cls,
        'size' => $size,
        'sha256' => (string) @hash_file('sha256', $abs),
    ];
}
