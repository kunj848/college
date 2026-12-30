<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Redacted Synchronization Event Logger
 * Stores private sync logs outside the webroot when ../ndnakum-secrets exists,
 * falling back to storage/logs/sync.log (protected by .htaccess).
 */

require_once __DIR__ . '/sync-config.php';

function nd_sync_log_path(): string
{
    $externalDir = dirname(BASE_DIR) . DIRECTORY_SEPARATOR . 'ndnakum-secrets' . DIRECTORY_SEPARATOR . 'logs';
    $externalRoot = dirname(BASE_DIR) . DIRECTORY_SEPARATOR . 'ndnakum-secrets';
    if (@is_dir($externalRoot)) {
        if (!@is_dir($externalDir)) {
            @mkdir($externalDir, 0700, true);
        }
        if (@is_dir($externalDir) && @is_writable($externalDir)) {
            return $externalDir . DIRECTORY_SEPARATOR . 'sync.log';
        }
    }

    $localDir = BASE_DIR . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
    if (!@is_dir($localDir)) {
        @mkdir($localDir, 0750, true);
    }
    return $localDir . DIRECTORY_SEPARATOR . 'sync.log';
}

function nd_sync_log(string $level, string $event, string $message, array $context = []): void
{
    $cleanLevel = strtoupper(preg_replace('/[^A-Z]/i', '', $level) ?: 'INFO');
    $cleanEvent = preg_replace('/[^a-z0-9_.\-]/i', '_', $event) ?: 'event';
    $safeMessage = nd_sync_redact_secrets($message);

    $safeContext = [];
    foreach ($context as $k => $v) {
        $keyStr = strtolower((string) $k);
        if (preg_match('/pass|secret|token|cookie|auth|credential/i', $keyStr)) {
            $safeContext[(string) $k] = '[REDACTED]';
            continue;
        }
        if (is_string($v)) {
            $safeContext[(string) $k] = nd_sync_redact_secrets(mb_substr($v, 0, 300, 'UTF-8'));
        } elseif (is_int($v) || is_float($v) || is_bool($v) || $v === null) {
            $safeContext[(string) $k] = $v;
        } elseif (is_array($v)) {
            $encoded = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $safeContext[(string) $k] = is_string($encoded) ? nd_sync_redact_secrets(mb_substr($encoded, 0, 300, 'UTF-8')) : '[array]';
        }
    }

    $line = json_encode([
        'ts' => gmdate('c'),
        'level' => $cleanLevel,
        'event' => $cleanEvent,
        'msg' => $safeMessage,
        'ctx' => $safeContext,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

    if ($line === false) {
        return;
    }

    $path = nd_sync_log_path();
    // Simple log rotation if exceeding 2 MB
    if (@is_file($path) && (@filesize($path) ?: 0) > (2 * 1024 * 1024)) {
        @rename($path, $path . '.prev');
    }

    @file_put_contents($path, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
}
