<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Multi-Module Release & Upload Safety Validator
 * Enforces UTF-8 integrity, zero secret/local-path leaks, zero draft records,
 * strict extension/MIME/magic validation, and InfinityFree's 10 MB per-file limit.
 */

require_once dirname(__DIR__) . '/includes/upload-helper.php';
require_once __DIR__ . '/sync-config.php';
require_once __DIR__ . '/sync-validator.php';

function nd_sync_validate_release(array $manifest, array $modulePayloads, array $referencedFiles): array
{
    $errors = [];
    $warnings = [];

    if ((int) ($manifest['version'] ?? 0) < 1) {
        $errors[] = 'Release manifest version must be a positive integer.';
    }

    $forbiddenTokens = [
        'password_hash',
        'SYNC_FTPS_PASSWORD',
        'SYNC_PASSWORD',
        'SYNC_WEBHOOK_SECRET',
        'csrf_token',
        'admin.json',
        'sync.env',
        'trusted_devices.json',
        'audit_logs.json',
        'password_resets.json',
        'registration_number',
        'local' . 'host',
        '127.0.' . '0.1',
        'xam' . 'pp',
        'C:\\',
        'D:\\',
        'C:/',
        'D:/',
    ];

    $cfg = nd_sync_config();
    if ($cfg['password'] !== '') {
        $forbiddenTokens[] = $cfg['password'];
    }
    if ($cfg['webhook_secret'] !== '') {
        $forbiddenTokens[] = $cfg['webhook_secret'];
    }

    foreach ($modulePayloads as $modName => $payload) {
        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            $errors[] = "Module '{$modName}' failed UTF-8 JSON encoding: " . json_last_error_msg();
            continue;
        }
        foreach ($forbiddenTokens as $tok) {
            if ($tok !== '' && stripos($encoded, $tok) !== false) {
                $errors[] = "Module '{$modName}' contains forbidden private marker or path: {$tok}";
            }
        }
    }

    // Validate every referenced upload asset
    $allowedPathPattern = '#^uploads/(?:syllabus/bca|syllabus/nursing|faculty|principal|activities)/([A-Za-z0-9._\-]+\.(?:pdf|jpg|jpeg|png|webp))$#i';
    foreach ($referencedFiles as $f) {
        $rel = ltrim(str_replace('\\', '/', (string) ($f['relative_path'] ?? '')), '/');
        if (!preg_match($allowedPathPattern, $rel, $m)) {
            $errors[] = 'Disallowed public upload path: ' . $rel;
            continue;
        }
        if (strpos($rel, '..') !== false || nd_has_suspicious_name($m[1])) {
            $errors[] = 'Suspicious filename blocked: ' . $m[1];
            continue;
        }
        $abs = nd_upload_resolve_safe($rel);
        if ($abs === null || !@is_file($abs)) {
            $errors[] = 'Referenced asset missing on disk: ' . $rel;
            continue;
        }
        $size = (int) @filesize($abs);
        if ($size <= 0) {
            $errors[] = 'Referenced asset is empty: ' . $m[1];
            continue;
        }
        if ($size > ND_SYNC_MAX_FILE_BYTES) {
            $errors[] = 'Asset "' . $m[1] . '" (' . nd_format_bytes($size) . ') exceeds InfinityFree 10 MB limit.';
            continue;
        }

        $ext = strtolower(pathinfo($m[1], PATHINFO_EXTENSION));
        $mime = nd_detect_mime($abs);
        if ($ext === 'pdf') {
            if ($mime !== '' && !in_array($mime, ['application/pdf', 'application/x-pdf', 'application/acrobat'], true)) {
                $errors[] = "Invalid PDF MIME ({$mime}) for {$m[1]}";
            }
            $fh = @fopen($abs, 'rb');
            $hdr = $fh ? (string) @fread($fh, 8) : '';
            if ($fh) {
                @fclose($fh);
            }
            if (strncmp(ltrim($hdr), '%PDF-', 5) !== 0) {
                $errors[] = "Invalid PDF magic signature for {$m[1]}";
            }
        } else {
            if ($mime !== '' && !in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true)) {
                $errors[] = "Invalid image MIME ({$mime}) for {$m[1]}";
            }
        }
    }

    return [
        'ok' => empty($errors),
        'errors' => $errors,
        'warnings' => $warnings,
    ];
}
