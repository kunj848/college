<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Centralized Local-to-InfinityFree Sync Configuration (Multi-Module + Webhook + WebSocket)
 * Reads strictly from environment variables or protected file outside webroot (../ndnakum-secrets/sync.env).
 * Never hardcodes hosting passwords, webhook secrets, or Windows drive paths.
 */

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

function nd_sync_secrets_file_path(): string
{
    $explicit = getenv('NDNAKUM_SYNC_ENV_FILE');
    if (is_string($explicit) && trim($explicit) !== '') {
        return trim($explicit);
    }

    $outsidePath = dirname(BASE_DIR) . DIRECTORY_SEPARATOR . 'ndnakum-secrets' . DIRECTORY_SEPARATOR . 'sync.env';
    if (@is_file($outsidePath)) {
        return $outsidePath;
    }

    $localFallback = BASE_DIR . DIRECTORY_SEPARATOR . '.env.sync';
    if (@is_file($localFallback)) {
        return $localFallback;
    }

    return $outsidePath;
}

function nd_sync_parse_env_file(string $filePath): array
{
    $values = [];
    if ($filePath === '' || !@is_file($filePath)) {
        return $values;
    }
    $lines = @file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return $values;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || $trimmed[0] === '#' || strpos($trimmed, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $trimmed, 2);
        $key = trim($k);
        $val = trim($v);
        if ($val !== '' && strlen($val) >= 2) {
            $first = $val[0];
            $last = $val[strlen($val) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $val = substr($val, 1, -1);
            }
        }
        if ($key !== '') {
            $values[$key] = $val;
        }
    }
    return $values;
}

function nd_sync_to_bool(string $raw, bool $default = false): bool
{
    $low = strtolower(trim($raw));
    if ($low === '') {
        return $default;
    }
    if (in_array($low, ['1', 'true', 'yes', 'on'], true)) {
        return true;
    }
    if (in_array($low, ['0', 'false', 'no', 'off'], true)) {
        return false;
    }
    return $default;
}

function nd_sync_config(bool $refresh = false): array
{
    static $cached = null;
    static $cachedFile = null;

    $envFile = nd_sync_secrets_file_path();
    if ($cached !== null && !$refresh && $cachedFile === $envFile) {
        return $cached;
    }

    $fileVars = nd_sync_parse_env_file($envFile);
    $get = static function (array $keys, string $default = '') use ($fileVars): string {
        foreach ($keys as $key) {
            $ev = getenv($key);
            if (is_string($ev) && $ev !== '') {
                return trim($ev);
            }
            if (isset($fileVars[$key]) && $fileVars[$key] !== '') {
                return trim($fileVars[$key]);
            }
        }
        return $default;
    };

    $mode = strtolower($get(['SYNC_MODE'], 'ftps'));
    if (!in_array($mode, ['ftps', 'local_staging'], true)) {
        // Strictly refuse unencrypted FTP downgrade in production architecture
        $mode = 'ftps';
    }

    $port = (int) $get(['SYNC_FTPS_PORT', 'SYNC_PORT'], '21');
    if ($port <= 0 || $port > 65535) {
        $port = 21;
    }

    $timeout = (int) $get(['SYNC_TIMEOUT'], '30');
    if ($timeout < 5 || $timeout > 180) {
        $timeout = 30;
    }

    $retryLimit = (int) $get(['SYNC_RETRY_LIMIT'], '5');
    if ($retryLimit < 1 || $retryLimit > 10) {
        $retryLimit = 5;
    }

    $workerInterval = (int) $get(['SYNC_WORKER_INTERVAL'], '3');
    if ($workerInterval < 1 || $workerInterval > 60) {
        $workerInterval = 3;
    }

    $retryInterval = (int) $get(['SYNC_RETRY_INTERVAL'], '60');
    if ($retryInterval < 10 || $retryInterval > 600) {
        $retryInterval = 60;
    }

    $fallbackInterval = (int) $get(['SYNC_FALLBACK_INTERVAL', 'SYNC_POLL_INTERVAL'], '30');
    if ($fallbackInterval < 10 || $fallbackInterval > 300) {
        $fallbackInterval = 30;
    }

    $remoteRoot = str_replace('\\', '/', $get(['SYNC_REMOTE_ROOT'], '/ndnakuminstitute.ct.ws/htdocs'));
    if ($remoteRoot === '') {
        $remoteRoot = '/ndnakuminstitute.ct.ws/htdocs';
    }
    if ($remoteRoot[0] !== '/') {
        $remoteRoot = '/' . $remoteRoot;
    }
    $remoteRoot = rtrim($remoteRoot, '/');
    if ($remoteRoot === '') {
        $remoteRoot = '/';
    }

    $publicUrl = rtrim($get(['PUBLIC_BASE_URL', 'SYNC_PUBLIC_URL'], 'https://ndnakuminstitute.ct.ws'), '/');

    $cachedFile = $envFile;
    $cached = [
        'app_env' => strtolower($get(['APP_ENV'], 'local')),
        'local_base_url' => rtrim($get(['LOCAL_BASE_URL'], ''), '/'),
        'enabled' => nd_sync_to_bool($get(['SYNC_ENABLED'], 'false'), false),
        'allow_remote_delete' => nd_sync_to_bool($get(['SYNC_ALLOW_REMOTE_DELETE'], 'false'), false),
        'mode' => $mode,
        'host' => $get(['SYNC_FTPS_HOST', 'SYNC_HOST'], ''),
        'port' => $port,
        'username' => $get(['SYNC_FTPS_USERNAME', 'SYNC_USERNAME'], ''),
        'password' => $get(['SYNC_FTPS_PASSWORD', 'SYNC_PASSWORD'], ''),
        'remote_root' => $remoteRoot,
        'public_url' => $publicUrl,
        'webhook_url' => $get(['SYNC_WEBHOOK_URL'], ''),
        'webhook_secret' => $get(['SYNC_WEBHOOK_SECRET'], ''),
        'websocket_url' => $get(['SYNC_WEBSOCKET_URL'], ''),
        'timeout' => $timeout,
        'retry_limit' => $retryLimit,
        'worker_interval' => $workerInterval,
        'retry_interval' => $retryInterval,
        'poll_interval' => $fallbackInterval,
        'local_staging_dir' => $get(['SYNC_LOCAL_STAGING_DIR'], ''),
        'php_binary' => $get(['SYNC_PHP_BINARY'], ''),
        'secrets_file' => $envFile,
        'secrets_file_exists' => @is_file($envFile),
    ];

    return $cached;
}

function nd_sync_public_config(): array
{
    $cfg = nd_sync_config();
    $isStaging = ($cfg['mode'] === 'local_staging');
    $credentialsConfigured = $isStaging
        ? ($cfg['local_staging_dir'] !== '')
        : ($cfg['host'] !== '' && $cfg['username'] !== '' && $cfg['password'] !== '');

    return [
        'enabled' => (bool) $cfg['enabled'],
        'allow_remote_delete' => (bool) $cfg['allow_remote_delete'],
        'mode' => (string) $cfg['mode'],
        'host' => (string) $cfg['host'],
        'port' => (int) $cfg['port'],
        'username_configured' => ($cfg['username'] !== ''),
        'password_configured' => ($cfg['password'] !== ''),
        'credentials_configured' => $credentialsConfigured,
        'remote_root' => (string) $cfg['remote_root'],
        'public_url' => (string) $cfg['public_url'],
        'public_bca_url' => rtrim((string) $cfg['public_url'], '/') . '/bca.php',
        'webhook_configured' => ($cfg['webhook_url'] !== '' && $cfg['webhook_secret'] !== ''),
        'webhook_url_set' => ($cfg['webhook_url'] !== ''),
        'websocket_configured' => ($cfg['websocket_url'] !== ''),
        'websocket_url' => (string) $cfg['websocket_url'],
        'timeout' => (int) $cfg['timeout'],
        'retry_limit' => (int) $cfg['retry_limit'],
        'worker_interval' => (int) $cfg['worker_interval'],
        'retry_interval' => (int) $cfg['retry_interval'],
        'poll_interval' => (int) $cfg['poll_interval'],
        'local_staging_configured' => ($cfg['local_staging_dir'] !== ''),
        'secrets_file_exists' => (bool) $cfg['secrets_file_exists'],
        'secrets_location' => $cfg['secrets_file_exists'] ? basename(dirname((string) $cfg['secrets_file'])) . '/' . basename((string) $cfg['secrets_file']) : 'ndnakum-secrets/sync.env',
    ];
}

function nd_sync_redact_secrets(string $text): string
{
    if ($text === '') {
        return '';
    }
    $out = $text;
    $cfg = nd_sync_config();
    $secrets = [];

    foreach (['password', 'webhook_secret'] as $sk) {
        if (!empty($cfg[$sk])) {
            $secrets[] = (string) $cfg[$sk];
            $secrets[] = rawurlencode((string) $cfg[$sk]);
        }
    }
    if ($cfg['username'] !== '' && strlen($cfg['username']) >= 4) {
        $secrets[] = $cfg['username'];
        $secrets[] = rawurlencode($cfg['username']);
    }

    foreach ($secrets as $sec) {
        if ($sec !== '') {
            $out = str_replace($sec, '[REDACTED]', $out);
        }
    }

    $out = preg_replace('#([a-zA-Z][a-zA-Z0-9+.\-]*://)[^/@\s]+:[^/@\s]+@#', '$1[REDACTED]@', $out) ?? $out;
    $out = preg_replace('/\b(PASS|SYNC_PASSWORD|SYNC_FTPS_PASSWORD|SYNC_WEBHOOK_SECRET|X-Signature)\s*[:=]\s*\S+/i', '$1=[REDACTED]', $out) ?? $out;

    return $out;
}

function nd_sync_resolve_php_binary(): string
{
    $cfg = nd_sync_config();
    $candidates = [];

    if ($cfg['php_binary'] !== '') {
        $candidates[] = $cfg['php_binary'];
    }
    if (PHP_SAPI === 'cli' && defined('PHP_BINARY') && PHP_BINARY !== '') {
        $candidates[] = PHP_BINARY;
    }
    if (defined('PHP_BINDIR') && PHP_BINDIR !== '') {
        $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php.exe';
        $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php';
    }
    $extDir = (string) ini_get('extension_dir');
    if ($extDir !== '') {
        $phpDir = dirname($extDir);
        $candidates[] = $phpDir . DIRECTORY_SEPARATOR . 'php.exe';
        $candidates[] = $phpDir . DIRECTORY_SEPARATOR . 'php';
    }

    foreach ($candidates as $cand) {
        if ($cand !== '' && @is_file($cand)) {
            return $cand;
        }
    }
    return 'php';
}
