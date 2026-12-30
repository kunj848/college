<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Signed Outgoing Webhook Client (HMAC-SHA256 + Timestamp + Event ID)
 * Notifies the external Cloudflare Worker WebSocket hub ONLY after FTPS publication succeeds.
 */

require_once __DIR__ . '/sync-config.php';
require_once __DIR__ . '/sync-logger.php';

function nd_sync_sign_webhook(string $secret, string $timestamp, string $eventId, string $rawBody): string
{
    $signingInput = $timestamp . '.' . $eventId . '.' . $rawBody;
    return hash_hmac('sha256', $signingInput, $secret);
}

function nd_sync_verify_webhook_signature(
    string $secret,
    string $timestamp,
    string $eventId,
    string $rawBody,
    string $providedSig
): bool {
    if ($secret === '' || $providedSig === '') {
        return false;
    }
    $expected = nd_sync_sign_webhook($secret, $timestamp, $eventId, $rawBody);
    return hash_equals(strtolower($expected), strtolower(trim($providedSig)));
}

function nd_sync_send_publish_webhook(array $cfg, int $version, array $modules, string $publishedAt, string $eventUuid, array $testHooks = []): array
{
    $url = trim((string) ($cfg['webhook_url'] ?? ''));
    $secret = (string) ($cfg['webhook_secret'] ?? '');

    if ($url === '' || $secret === '') {
        return [
            'ok' => false,
            'configured' => false,
            'status' => 'UNCONFIGURED',
            'message' => 'Webhook URL or secret is not configured. Browsers will use polling fallback.',
        ];
    }

    if (empty($testHooks['allow_http_webhook']) && stripos($url, 'https://') !== 0) {
        return [
            'ok' => false,
            'configured' => true,
            'status' => 'FAILED',
            'error' => 'Webhook URL must use HTTPS in production.',
            'message' => 'Webhook delivery blocked: HTTPS required.',
        ];
    }

    $cleanModules = array_values(array_unique(array_filter(array_map(
        static fn($m): string => preg_replace('/[^a-z0-9_\-]/i', '', (string) $m) ?: '',
        $modules
    ))));
    if (empty($cleanModules)) {
        $cleanModules = ['home'];
    }

    $payload = [
        'version' => $version,
        'modules' => $cleanModules,
        'publishedAt' => $publishedAt !== '' ? $publishedAt : gmdate('c'),
    ];
    $rawBody = (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $timestamp = (string) time();
    $eventId = $eventUuid !== '' ? $eventUuid : ('evt_' . bin2hex(random_bytes(8)));
    $signature = nd_sync_sign_webhook($secret, $timestamp, $eventId, $rawBody);

    if (isset($testHooks['webhook_handler']) && is_callable($testHooks['webhook_handler'])) {
        return ($testHooks['webhook_handler'])([
            'url' => $url,
            'event_id' => $eventId,
            'timestamp' => $timestamp,
            'signature' => $signature,
            'body' => $rawBody,
            'payload' => $payload,
        ]);
    }

    if (!empty($testHooks['simulate_webhook_failure'])) {
        return [
            'ok' => false,
            'configured' => true,
            'status' => 'NOTIFY_PENDING',
            'http_code' => 503,
            'error' => 'Simulated webhook timeout.',
            'message' => 'Published. Real-time notification pending.',
        ];
    }

    if (!function_exists('curl_init')) {
        return [
            'ok' => false,
            'configured' => true,
            'status' => 'NOTIFY_PENDING',
            'error' => 'PHP cURL extension unavailable for webhook delivery.',
            'message' => 'Published. Real-time notification pending.',
        ];
    }

    $ch = curl_init($url);
    if ($ch === false) {
        return [
            'ok' => false,
            'configured' => true,
            'status' => 'NOTIFY_PENDING',
            'error' => 'Unable to initialize webhook cURL request.',
            'message' => 'Published. Real-time notification pending.',
        ];
    }

    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'X-Event-ID: ' . $eventId,
        'X-Timestamp: ' . $timestamp,
        'X-Signature: ' . $signature,
    ]);

    $resp = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($errno !== 0 || $httpCode < 200 || $httpCode >= 300) {
        $safeErr = nd_sync_redact_secrets($errno !== 0 ? $err : ('HTTP ' . $httpCode . ' ' . mb_substr((string) $resp, 0, 140, 'UTF-8')));
        nd_sync_log('WARN', 'webhook_pending', 'Webhook notification deferred after publication.', [
            'version' => $version,
            'http_code' => $httpCode,
            'error' => $safeErr,
        ]);
        return [
            'ok' => false,
            'configured' => true,
            'status' => 'NOTIFY_PENDING',
            'http_code' => $httpCode,
            'error' => $safeErr,
            'message' => 'Published. Real-time notification pending.',
        ];
    }

    nd_sync_log('INFO', 'webhook_delivered', 'Signed publish webhook delivered.', [
        'version' => $version,
        'event_id' => $eventId,
        'http_code' => $httpCode,
    ]);

    return [
        'ok' => true,
        'configured' => true,
        'status' => 'SUCCESS',
        'http_code' => $httpCode,
        'event_id' => $eventId,
        'message' => 'Real-time notification delivered.',
    ];
}
