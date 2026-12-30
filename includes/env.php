<?php
declare(strict_types=1);

/**
 * N.D. Nakum Nursing & B.C.A. College
 * Centralized Development / Production Environment Loader & Runtime Policy
 * Supports external secrets outside webroot, HTTPS proxy detection & safe error logging.
 */

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

function nd_load_env_file(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $candidates = [];
    $explicit = getenv('NDNAKUM_ENV_FILE');
    if (is_string($explicit) && $explicit !== '') {
        $candidates[] = $explicit;
    }
    // Preferred production location: outside public webroot
    $candidates[] = dirname(BASE_DIR) . DIRECTORY_SEPARATOR . 'ndnakum-secrets' . DIRECTORY_SEPARATOR . '.env';
    // Local XAMPP development fallback (protected by .htaccess and .gitignore)
    $candidates[] = BASE_DIR . DIRECTORY_SEPARATOR . '.env';

    foreach ($candidates as $file) {
        if (!is_string($file) || $file === '' || !@is_file($file)) {
            continue;
        }
        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            continue;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#' || strpos($trimmed, '=') === false) {
                continue;
            }
            [$k, $v] = explode('=', $trimmed, 2);
            $key = trim($k);
            $val = trim($v);
            if ($val !== '' && (($val[0] === '"' && substr($val, -1) === '"') || ($val[0] === "'" && substr($val, -1) === "'"))) {
                $val = substr($val, 1, -1);
            }
            if ($key !== '' && getenv($key) === false && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
            }
        }
        break;
    }
}

function nd_env(string $key, string $default = ''): string
{
    nd_load_env_file();
    $v = getenv($key);
    if (is_string($v) && $v !== '') {
        return trim($v);
    }
    if (isset($_ENV[$key]) && is_string($_ENV[$key]) && $_ENV[$key] !== '') {
        return trim($_ENV[$key]);
    }
    return $default;
}

function nd_env_bool(string $key, bool $default = false): bool
{
    $raw = strtolower(nd_env($key, ''));
    if ($raw === '') {
        return $default;
    }
    if (in_array($raw, ['1', 'true', 'yes', 'on'], true)) {
        return true;
    }
    if (in_array($raw, ['0', 'false', 'no', 'off'], true)) {
        return false;
    }
    return $default;
}

function nd_is_production_host(): bool
{
    $rawHost = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
    // Strip optional port suffix without trusting arbitrary hosts
    $host = preg_replace('/:\d+$/', '', $rawHost) ?? $rawHost;
    return in_array($host, ['ndnakuminstitute.ct.ws', 'www.ndnakuminstitute.ct.ws'], true);
}

function nd_app_env(): string
{
    if (nd_is_production_host()) {
        return 'production';
    }
    $env = strtolower(nd_env('APP_ENV', 'development'));
    return $env === 'production' ? 'production' : 'development';
}

function nd_is_production(): bool
{
    return nd_app_env() === 'production';
}

function nd_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }
    $xfp = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($xfp === 'https') {
        return true;
    }
    $cfVisitor = (string) ($_SERVER['HTTP_CF_VISITOR'] ?? '');
    if ($cfVisitor !== '' && stripos($cfVisitor, '"https"') !== false) {
        return true;
    }
    return false;
}

function nd_app_url(): string
{
    $configured = rtrim(nd_env('APP_URL', ''), '/');
    if ($configured !== '' && preg_match('#^https?://[a-zA-Z0-9.\-]+(:\d+)?(/.*)?$#', $configured)) {
        return $configured;
    }
    if (nd_is_production_host()) {
        return 'https://ndnakuminstitute.ct.ws';
    }
    return '';
}

function nd_configure_runtime(): void
{
    static $configured = false;
    if ($configured) {
        return;
    }
    $configured = true;

    $tz = nd_env('APP_TIMEZONE', 'Asia/Kolkata');
    @date_default_timezone_set($tz !== '' ? $tz : 'Asia/Kolkata');

    $isProd = nd_is_production();
    $debug = nd_env_bool('APP_DEBUG', !$isProd);

    if ($isProd || !$debug) {
        @ini_set('display_errors', '0');
        @ini_set('display_startup_errors', '0');
        @error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    } else {
        @ini_set('display_errors', '1');
        @error_reporting(E_ALL);
    }

    $logDir = BASE_DIR . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }
    if (is_dir($logDir)) {
        @ini_set('log_errors', '1');
        @ini_set('error_log', $logDir . DIRECTORY_SEPARATOR . 'php-error.log');
    }
}

nd_configure_runtime();
