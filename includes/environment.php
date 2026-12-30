<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Trusted Environment Configuration Helpers
 * Relies on explicit configuration and trusted domain allowlists (never arbitrary Host headers).
 */

require_once __DIR__ . '/env.php';

if (!defined('ND_TRUSTED_PRODUCTION_ORIGIN')) {
    define('ND_TRUSTED_PRODUCTION_ORIGIN', 'https://ndnakuminstitute.ct.ws');
}

function nd_env_mode(): string
{
    $explicit = strtolower(nd_env('APP_ENV', ''));
    if (in_array($explicit, ['production', 'prod'], true)) {
        return 'production';
    }
    if (in_array($explicit, ['local', 'development', 'dev'], true)) {
        return 'local';
    }
    return nd_is_production_host() ? 'production' : 'local';
}

function nd_is_local_env(): bool
{
    return nd_env_mode() !== 'production';
}

function nd_public_base_url(): string
{
    $cfg = nd_env('PUBLIC_BASE_URL', '');
    if ($cfg !== '' && preg_match('#^https://[a-zA-Z0-9.\-]+(:\d+)?(/.*)?$#', $cfg)) {
        return rtrim($cfg, '/');
    }
    $app = nd_app_url();
    if ($app !== '' && stripos($app, 'https://') === 0) {
        return rtrim($app, '/');
    }
    return ND_TRUSTED_PRODUCTION_ORIGIN;
}

function nd_local_base_url(): string
{
    $cfg = nd_env('LOCAL_BASE_URL', '');
    if ($cfg !== '' && preg_match('#^https?://[a-zA-Z0-9.\-]+(:\d+)?(/.*)?$#', $cfg)) {
        return rtrim($cfg, '/');
    }
    return '';
}

function nd_websocket_url(): string
{
    $cfg = nd_env('SYNC_WEBSOCKET_URL', '');
    if ($cfg !== '' && preg_match('#^wss?://[a-zA-Z0-9.\-]+(:\d+)?(/.*)?$#', $cfg)) {
        return $cfg;
    }
    // Also read from published data/manifest.json on production so no secrets file is needed on hosting
    $manifestPath = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'manifest.json';
    if (@is_file($manifestPath)) {
        $raw = @file_get_contents($manifestPath);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $ws = trim((string) ($decoded['websocket_url'] ?? ''));
            if ($ws !== '' && preg_match('#^wss://[a-zA-Z0-9.\-]+(:\d+)?(/.*)?$#', $ws)) {
                return $ws;
            }
        }
    }
    return '';
}

function nd_live_poll_interval_ms(): int
{
    $sec = (int) nd_env('SYNC_FALLBACK_INTERVAL', '30');
    $manifestPath = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'manifest.json';
    if (@is_file($manifestPath)) {
        $raw = @file_get_contents($manifestPath);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded) && isset($decoded['poll_interval'])) {
            $sec = (int) $decoded['poll_interval'];
        }
    }
    return max(10, min(300, $sec)) * 1000;
}
