<?php
declare(strict_types=1);

/**
 * N.D. Nakum Campus Admin — Lightweight Server Health Endpoint
 * Used by the Windows Desktop Client to verify connectivity safely.
 * Exposes ZERO sensitive server paths, PHP versions, credentials, or stack traces.
 */

require_once dirname(__DIR__, 2) . '/includes/env.php';
require_once dirname(__DIR__, 2) . '/includes/storage-helper.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method !== 'GET' && $method !== 'HEAD') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'status' => 'method_not_allowed',
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

$storageReady = false;
if (is_dir(ND_STORAGE_DIR)) {
    $probeFile = ND_STORAGE_DIR . DIRECTORY_SEPARATOR . '.health_probe_' . bin2hex(random_bytes(4));
    $written = @file_put_contents($probeFile, 'ok', LOCK_EX);
    if ($written !== false) {
        $storageReady = true;
        @unlink($probeFile);
    }
}
$tz = new DateTimeZone('Asia/Kolkata');
$istTimestamp = (new DateTimeImmutable('now', $tz))->format('c');

$httpCode = $storageReady ? 200 : 503;
http_response_code($httpCode);

if ($method === 'HEAD') {
    exit;
}

echo json_encode([
    'ok' => $storageReady,
    'service' => 'nd-nakum-campus-admin',
    'status' => $storageReady ? 'healthy' : 'degraded',
    'timestamp' => $istTimestamp,
    'timezone' => 'Asia/Kolkata',
], JSON_UNESCAPED_SLASHES);
